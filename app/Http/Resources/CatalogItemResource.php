<?php

namespace App\Http\Resources;

use App\Models\CatalogItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CatalogItem */
class CatalogItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only([
            'id', 'item_type', 'name', 'category', 'description', 'features', 'benefits',
            'restricted_terms', 'price_reference', 'target_audience_id', 'is_active',
        ]);
    }
}
