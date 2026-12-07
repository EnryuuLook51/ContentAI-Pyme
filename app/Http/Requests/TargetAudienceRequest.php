<?php

namespace App\Http\Requests;

use App\Models\TargetAudience;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TargetAudienceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-profile');
    }

    public function rules(): array
    {
        return [
            'segment_name' => ['required', 'string', 'max:150'],
            'customer_type' => ['required', Rule::in(array_keys(TargetAudience::CUSTOMER_TYPES))],
            'demographic_profile' => ['required', 'string', 'max:2000'],
            'needs_and_pain_points' => ['required', 'string', 'max:2000'],
            'buying_motivations' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'segment_name' => 'nombre del segmento',
            'customer_type' => 'tipo de cliente',
            'demographic_profile' => 'perfil del público',
            'needs_and_pain_points' => 'necesidades y problemas',
            'buying_motivations' => 'motivaciones de compra',
        ];
    }
}
