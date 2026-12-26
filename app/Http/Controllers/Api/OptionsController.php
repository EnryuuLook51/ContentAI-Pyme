<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CommunicationChannel;
use App\Models\ContentRequest;
use App\Models\ContentType;
use Illuminate\Http\JsonResponse;

/** Identificadores que se necesitan para pedir un contenido. */
class OptionsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $company = $this->company();

        return response()->json(['data' => [
            'catalog_items' => $company->catalogItems()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'item_type']),
            'target_audiences' => $company->targetAudiences()->orderBy('segment_name')->get(['id', 'segment_name']),
            'campaigns' => $company->campaigns()->whereIn('status', ['draft', 'active'])->orderBy('name')->get(['id', 'name']),
            'content_types' => ContentType::orderBy('id')->get(['id', 'slug', 'name']),
            'communication_channels' => CommunicationChannel::orderBy('id')->get(['id', 'code', 'name']),
            'prompt_strategies' => ContentRequest::STRATEGIES,
        ]]);
    }
}
