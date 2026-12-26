<?php

namespace App\Http\Requests;

use App\Models\CatalogItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-profile');
    }

    protected function prepareForValidation(): void
    {
        // En el formulario web, una casilla sin marcar no se envía. En la API, omitir el campo no lo cambia.
        $default = $this->is('api/*') ? ($this->route('item')?->is_active ?? true) : false;
        $this->merge(['is_active' => $this->boolean('is_active', $default)]);
    }

    public function rules(): array
    {
        $companyId = $this->user()->currentCompany()->id;

        return [
            'item_type' => ['required', Rule::in(array_keys(CatalogItem::TYPES))],
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:2000'],
            'features' => ['required', 'string', 'max:2000'],
            'benefits' => ['required', 'string', 'max:2000'],
            'restricted_terms' => ['nullable', 'string', 'max:1000'],
            'price_reference' => ['nullable', 'string', 'max:100'],
            // El público debe pertenecer a la misma empresa (evita referencias cruzadas).
            'target_audience_id' => ['nullable', 'integer', Rule::exists('target_audiences', 'id')->where('company_id', $companyId)],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'item_type' => 'tipo',
            'name' => 'nombre',
            'category' => 'categoría',
            'description' => 'descripción',
            'features' => 'características',
            'benefits' => 'beneficios',
            'restricted_terms' => 'afirmaciones a evitar',
            'price_reference' => 'precio referencial',
            'target_audience_id' => 'público principal',
        ];
    }
}
