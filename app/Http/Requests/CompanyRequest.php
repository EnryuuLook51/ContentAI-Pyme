<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-profile');
    }

    public function rules(): array
    {
        return [
            'company.business_name' => ['required', 'string', 'max:180'],
            'company.tax_id' => ['nullable', 'digits:11'],
            'company.economic_sector' => ['required', 'string', 'max:120'],
            'company.business_description' => ['required', 'string', 'max:2000'],
            'company.value_proposition' => ['required', 'string', 'max:2000'],
            'company.location' => ['nullable', 'string', 'max:150'],
            'company.website_url' => ['nullable', 'url:http,https', 'max:255'],
            'brand.communication_tone' => ['required', 'string', 'max:120'],
            'brand.writing_style' => ['required', 'string', 'max:150'],
            'brand.brand_values' => ['required', 'string', 'max:1000'],
            'brand.key_terms' => ['nullable', 'string', 'max:1000'],
            'brand.restricted_terms' => ['nullable', 'string', 'max:1000'],
            'brand.default_cta_style' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return [
            'company.business_name' => 'nombre comercial',
            'company.tax_id' => 'RUC',
            'company.economic_sector' => 'actividad económica',
            'company.business_description' => 'descripción del negocio',
            'company.value_proposition' => 'propuesta de valor',
            'company.location' => 'ubicación',
            'company.website_url' => 'sitio web',
            'brand.communication_tone' => 'tono de comunicación',
            'brand.writing_style' => 'estilo de redacción',
            'brand.brand_values' => 'valores de marca',
            'brand.key_terms' => 'términos clave',
            'brand.restricted_terms' => 'términos prohibidos',
            'brand.default_cta_style' => 'estilo de llamado a la acción',
        ];
    }
}
