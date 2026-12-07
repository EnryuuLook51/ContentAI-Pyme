<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewRequest;
use App\Http\Requests\VersionRequest;
use App\Models\ContentRequest;
use App\Models\ContentType;
use App\Models\ContentVersion;
use App\Services\AuditLogger;
use App\Services\TextDiff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Historial, detalle, edición (nueva versión), aprobación y descarte de contenidos. */
class ContentController extends Controller
{
    public function index(Request $request): View
    {
        $query = ContentRequest::with(['catalogItem', 'contentType', 'latestVersion', 'user'])
            ->where('company_id', $this->company()->id)
            ->latest();

        $filters = $request->only(['estrategia', 'estado', 'tipo', 'caso']);
        if (isset(ContentRequest::STRATEGIES[$filters['estrategia'] ?? ''])) {
            $query->where('prompt_strategy', $filters['estrategia']);
        }
        if (isset(ContentVersion::REVIEW_STATUSES[$filters['estado'] ?? ''])) {
            $query->whereHas('latestVersion', fn ($q) => $q->where('review_status', $filters['estado']));
        } elseif (($filters['estado'] ?? '') === 'failed') {
            $query->where('status', 'failed');
        }
        if (! empty($filters['tipo'])) {
            $query->where('content_type_id', (int) $filters['tipo']);
        }
        if (! empty($filters['caso'])) {
            $query->where('experiment_case_code', $filters['caso']);
        }

        return view('contents.index', [
            'requests' => $query->paginate(15)->withQueryString(),
            'types' => ContentType::orderBy('id')->get(),
            'filters' => $filters,
        ]);
    }

    public function show(ContentRequest $contentRequest): View
    {
        $this->ensureOwned($contentRequest);
        $contentRequest->load(['versions.reviewer', 'catalogItem', 'contentType', 'targetAudience', 'communicationChannel', 'campaign', 'user']);

        $siblings = $contentRequest->experiment_case_code
            ? ContentRequest::where('company_id', $contentRequest->company_id)
                ->where('experiment_case_code', $contentRequest->experiment_case_code)
                ->whereKeyNot($contentRequest->id)->get()
            : collect();

        return view('contents.show', ['req' => $contentRequest, 'siblings' => $siblings]);
    }

    public function storeVersion(VersionRequest $request, ContentRequest $contentRequest, AuditLogger $audit): RedirectResponse
    {
        $this->ensureOwned($contentRequest);
        abort_unless($contentRequest->status === 'completed', 422, 'Solo se pueden editar contenidos generados correctamente.');

        $version = DB::transaction(function () use ($request, $contentRequest) {
            $original = $contentRequest->versions()->where('version_number', 1)->firstOrFail();
            $next = (int) $contentRequest->versions()->lockForUpdate()->max('version_number') + 1;

            $new = new ContentVersion($request->validated());
            $new->fill([
                'content_request_id' => $contentRequest->id,
                'version_number' => $next,
                'origin' => 'user_edited',
                'review_status' => 'modified',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
            $new->edit_distance_ratio = TextDiff::editRatio($original->fullText(), $new->fullText());
            $new->save();

            return $new;
        });

        $audit->record('EDIT_VERSION', $version, details: ['version' => $version->version_number, 'edit_distance_ratio' => $version->edit_distance_ratio]);

        return redirect()->route('contents.show', $contentRequest)->with('success', "Versión {$version->version_number} guardada. La versión original de la IA se conserva.");
    }

    public function approve(ReviewRequest $request, ContentVersion $version, AuditLogger $audit): RedirectResponse
    {
        return $this->review($request, $version, 'approved', 'APPROVE_VERSION', 'Versión aprobada.', $audit);
    }

    public function discard(ReviewRequest $request, ContentVersion $version, AuditLogger $audit): RedirectResponse
    {
        return $this->review($request, $version, 'discarded', 'DISCARD_VERSION', 'Versión descartada. Se conserva en el historial.', $audit);
    }

    private function review(ReviewRequest $request, ContentVersion $version, string $status, string $action, string $message, AuditLogger $audit): RedirectResponse
    {
        $this->ensureOwned($version->contentRequest);
        $version->update([
            'review_status' => $status,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_notes' => $request->validated('review_notes'),
        ]);
        $audit->record($action, $version, details: ['version' => $version->version_number]);

        return redirect()->route('contents.show', $version->content_request_id)->with('success', $message);
    }
}
