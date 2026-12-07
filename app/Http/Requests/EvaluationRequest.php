<?php

namespace App\Http\Requests;

use App\Models\ContentEvaluation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('evaluate-content');
    }

    public function rules(): array
    {
        $likert = ['required', 'integer', 'between:1,5'];

        return [
            'brand_alignment_score' => $likert,
            'audience_relevance_score' => $likert,
            'commercial_clarity_score' => $likert,
            'cta_effectiveness_score' => $likert,
            'requires_manual_correction' => ['nullable', 'boolean'],
            'perceived_utility' => ['required', Rule::in(array_keys(ContentEvaluation::UTILITY))],
            'qualitative_feedback' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'brand_alignment_score' => 'alineación con la marca',
            'audience_relevance_score' => 'relevancia para el público',
            'commercial_clarity_score' => 'claridad comercial',
            'cta_effectiveness_score' => 'efectividad del llamado a la acción',
            'perceived_utility' => 'utilidad percibida',
            'qualitative_feedback' => 'comentarios',
        ];
    }
}
