<?php

namespace App\Http\Resources;

use App\Models\ContentRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ContentRequest */
class ContentRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'error_message' => $this->error_message,
            'prompt_strategy' => $this->prompt_strategy,
            'user_instruction' => $this->user_instruction,
            'experiment_case_code' => $this->experiment_case_code,
            'catalog_item' => $this->catalogItem?->only(['id', 'name']),
            'content_type' => $this->contentType->only(['id', 'name']),
            'communication_channel' => $this->communicationChannel?->only(['id', 'name']),
            'llm_model' => $this->llm_model,
            'response_time_ms' => $this->response_time_ms,
            'prompt_tokens' => $this->prompt_tokens,
            'completion_tokens' => $this->completion_tokens,
            'created_at' => $this->created_at->toIso8601String(),
            'versions' => $this->versions->map(fn ($v) => [
                'id' => $v->id,
                'version_number' => $v->version_number,
                'origin' => $v->origin,
                'review_status' => $v->review_status,
                'title' => $v->generated_title,
                'body' => $v->content_body,
                'call_to_action' => $v->call_to_action,
                'hashtags' => $v->hashtags_or_keywords,
            ]),
        ];
    }
}
