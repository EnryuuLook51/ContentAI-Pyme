<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('generate-content');
    }

    public function rules(): array
    {
        return [
            'generated_title' => ['nullable', 'string', 'max:255'],
            'content_body' => ['required', 'string', 'max:10000'],
            'call_to_action' => ['nullable', 'string', 'max:255'],
            'hashtags_or_keywords' => ['nullable', 'string', 'max:255'],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'generated_title' => 'título',
            'content_body' => 'cuerpo del contenido',
            'call_to_action' => 'llamado a la acción',
            'hashtags_or_keywords' => 'hashtags o palabras clave',
            'review_notes' => 'observaciones',
        ];
    }
}
