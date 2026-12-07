<?php

namespace App\Http\Requests;

use App\Models\ContentRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('generate-content');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['experiment_case_code' => $this->filled('experiment_case_code') ? strtoupper(trim($this->input('experiment_case_code'))) : null]);
    }

    public function rules(): array
    {
        $companyId = $this->user()->currentCompany()->id;
        $own = fn (string $table) => Rule::exists($table, 'id')->where('company_id', $companyId);

        return [
            'catalog_item_id' => ['required', 'integer', $own('catalog_items')->where('is_active', true)],
            'target_audience_id' => ['required', 'integer', $own('target_audiences')],
            'content_type_id' => ['required', 'integer', 'exists:content_types,id'],
            'communication_channel_id' => ['nullable', 'integer', 'exists:communication_channels,id'],
            'campaign_id' => ['nullable', 'integer', $own('campaigns')],
            'user_instruction' => ['required', 'string', 'min:10', 'max:1000'],
            'prompt_strategy' => ['required', Rule::in(array_keys(ContentRequest::STRATEGIES))],
            'experiment' => ['nullable', 'boolean'],
            'experiment_case_code' => ['nullable', 'string', 'max:50', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/'],
        ];
    }

    public function attributes(): array
    {
        return [
            'catalog_item_id' => 'producto o servicio',
            'target_audience_id' => 'público objetivo',
            'content_type_id' => 'tipo de contenido',
            'communication_channel_id' => 'canal',
            'campaign_id' => 'campaña',
            'user_instruction' => 'objetivo o instrucción',
            'prompt_strategy' => 'estrategia de prompt',
            'experiment_case_code' => 'código de caso',
        ];
    }

    public function messages(): array
    {
        return ['experiment_case_code.regex' => 'El código de caso solo admite letras, números, guiones y guiones bajos.'];
    }
}
