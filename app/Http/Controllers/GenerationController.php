<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateContentRequest;
use App\Models\Campaign;
use App\Models\CatalogItem;
use App\Models\CommunicationChannel;
use App\Models\ContentRequest;
use App\Models\ContentType;
use App\Models\TargetAudience;
use App\Services\Ai\GenerationInput;
use App\Services\ContentGenerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GenerationController extends Controller
{
    public function create(Request $request): View
    {
        $company = $this->company()->load('brandIdentity');

        return view('generate.create', [
            'company' => $company,
            'missing' => $company->missingForGeneration(),
            'items' => $company->catalogItems()->where('is_active', true)->orderBy('name')->get(),
            'audiences' => $company->targetAudiences()->orderBy('segment_name')->get(),
            'campaigns' => $company->campaigns()->whereIn('status', ['draft', 'active'])->orderBy('name')->get(),
            'types' => ContentType::orderBy('id')->get(),
            'channels' => CommunicationChannel::orderBy('id')->get(),
            'selectedItem' => $request->integer('producto') ?: null,
        ]);
    }

    public function store(GenerateContentRequest $request, ContentGenerationService $service): RedirectResponse
    {
        $company = $this->company()->load('brandIdentity');
        $data = $request->validated();

        $input = new GenerationInput(
            company: $company,
            contentType: ContentType::findOrFail($data['content_type_id']),
            catalogItem: $company->catalogItems()->findOrFail($data['catalog_item_id']),
            audience: $company->targetAudiences()->findOrFail($data['target_audience_id']),
            channel: isset($data['communication_channel_id']) ? CommunicationChannel::find($data['communication_channel_id']) : null,
            campaign: isset($data['campaign_id']) ? $company->campaigns()->find($data['campaign_id']) : null,
            instruction: $data['user_instruction'],
        );

        if ($request->boolean('experiment')) {
            // Modo experimento: el mismo caso se genera con las tres estrategias para compararlas.
            $code = $data['experiment_case_code'] ?? ('CASO-'.$company->id.'-'.now()->format('ymd-His').'-'.Str::upper(Str::random(3)));
            $results = collect(array_keys(ContentRequest::STRATEGIES))
                ->map(fn ($strategy) => $service->generate($request->user(), $input, $strategy, $code));
            $failed = $results->where('status', 'failed')->count();

            return redirect()->route('contents.index', ['caso' => $code])
                ->with($failed ? 'warning' : 'success', $failed
                    ? "Se generó el caso {$code}, pero {$failed} de 3 solicitudes fallaron. Revisa el detalle de cada una."
                    : "Caso {$code} generado con las tres estrategias.");
        }

        $result = $service->generate($request->user(), $input, $data['prompt_strategy'], $data['experiment_case_code'] ?? null);

        return redirect()->route('contents.show', $result)->with(
            $result->status === 'completed' ? 'success' : 'error',
            $result->status === 'completed' ? 'Contenido generado y guardado en tu historial.' : 'No se pudo generar el contenido. La solicitud quedó registrada como fallida.'
        );
    }

    /** Repite una solicitud con los mismos parámetros (crea una solicitud nueva; no se sobrescribe la anterior). */
    public function regenerate(ContentRequest $contentRequest, ContentGenerationService $service): RedirectResponse
    {
        $this->ensureOwned($contentRequest);
        $company = $this->company()->load('brandIdentity');

        $item = $contentRequest->catalog_item_id ? CatalogItem::where('company_id', $company->id)->find($contentRequest->catalog_item_id) : null;
        if (! $item) {
            return back()->with('error', 'El producto o servicio de esta solicitud ya no existe; genera una solicitud nueva.');
        }

        $input = new GenerationInput(
            company: $company,
            contentType: $contentRequest->contentType,
            catalogItem: $item,
            audience: $contentRequest->target_audience_id ? TargetAudience::where('company_id', $company->id)->find($contentRequest->target_audience_id) : null,
            channel: $contentRequest->communicationChannel,
            campaign: $contentRequest->campaign_id ? Campaign::where('company_id', $company->id)->find($contentRequest->campaign_id) : null,
            instruction: $contentRequest->user_instruction,
        );

        $result = $service->generate(auth()->user(), $input, $contentRequest->prompt_strategy);

        return redirect()->route('contents.show', $result)->with(
            $result->status === 'completed' ? 'success' : 'error',
            $result->status === 'completed' ? 'Se generó una nueva solicitud con los mismos datos.' : 'La nueva generación falló. Revisa el detalle del error.'
        );
    }
}
