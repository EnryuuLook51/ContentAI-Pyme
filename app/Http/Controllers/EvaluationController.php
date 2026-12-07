<?php

namespace App\Http\Controllers;

use App\Http\Requests\EvaluationRequest;
use App\Models\ContentEvaluation;
use App\Models\ContentVersion;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Evaluación ciega: el evaluador califica la primera versión generada por la IA sin ver
 * qué estrategia de prompt la produjo. Ve el perfil de la empresa como referencia.
 */
class EvaluationController extends Controller
{
    /** Versiones originales de la IA (v1) de solicitudes completadas que el evaluador aún no calificó. */
    public static function pendingQuery(User $evaluator): Builder
    {
        return ContentVersion::query()
            ->where('version_number', 1)
            ->where('origin', 'ai_generated')
            ->whereHas('contentRequest', fn ($q) => $q->where('status', 'completed'))
            ->whereDoesntHave('evaluations', fn ($q) => $q->where('evaluator_user_id', $evaluator->id));
    }

    public function index(): View
    {
        $user = auth()->user();
        // Orden mezclado pero estable (por hash del id) para que las salidas de un mismo caso no aparezcan agrupadas por estrategia.
        $pending = self::pendingQuery($user)->with('contentRequest.company', 'contentRequest.contentType', 'contentRequest.catalogItem', 'contentRequest.communicationChannel')
            ->get()->sortBy(fn ($v) => crc32('cai'.$v->id))->values();

        $done = ContentEvaluation::with('contentVersion.contentRequest.contentType')
            ->where('evaluator_user_id', $user->id)->latest()->limit(20)->get();
        $doneTotal = ContentEvaluation::where('evaluator_user_id', $user->id)->count();

        return view('evaluations.index', compact('pending', 'done', 'doneTotal'));
    }

    public function create(ContentVersion $version): View|RedirectResponse
    {
        $this->ensureEvaluable($version);
        if ($version->evaluations()->where('evaluator_user_id', auth()->id())->exists()) {
            return redirect()->route('evaluations.index')->with('warning', 'Ya evaluaste esta salida.');
        }
        $version->load('contentRequest.company.brandIdentity', 'contentRequest.targetAudience', 'contentRequest.catalogItem',
            'contentRequest.contentType', 'contentRequest.communicationChannel');

        return view('evaluations.create', ['version' => $version, 'req' => $version->contentRequest]);
    }

    public function store(EvaluationRequest $request, ContentVersion $version, AuditLogger $audit): RedirectResponse
    {
        $this->ensureEvaluable($version);
        $data = $request->validated();
        $scores = [$data['brand_alignment_score'], $data['audience_relevance_score'], $data['commercial_clarity_score'], $data['cta_effectiveness_score']];

        $evaluation = ContentEvaluation::firstOrCreate(
            ['content_version_id' => $version->id, 'evaluator_user_id' => $request->user()->id],
            [...$data, 'overall_score' => round(array_sum($scores) / count($scores), 2), 'requires_manual_correction' => $request->boolean('requires_manual_correction')],
        );
        $audit->record('EVALUATE_VERSION', $evaluation, details: ['overall_score' => $evaluation->overall_score]);

        $next = self::pendingQuery($request->user())->get()->sortBy(fn ($v) => crc32('cai'.$v->id))->first();

        return $next
            ? redirect()->route('evaluations.create', $next)->with('success', 'Evaluación guardada. Continúa con la siguiente salida.')
            : redirect()->route('evaluations.index')->with('success', 'Evaluación guardada. No quedan salidas pendientes.');
    }

    private function ensureEvaluable(ContentVersion $version): void
    {
        abort_unless($version->version_number === 1 && $version->origin === 'ai_generated'
            && $version->contentRequest?->status === 'completed', 404);
    }
}
