<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review-content');
    }

    public function rules(): array
    {
        return ['review_notes' => ['nullable', 'string', 'max:1000']];
    }

    public function attributes(): array
    {
        return ['review_notes' => 'observaciones'];
    }
}
