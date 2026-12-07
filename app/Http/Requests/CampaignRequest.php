<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-profile');
    }

    public function rules(): array
    {
        $companyId = $this->user()->currentCompany()->id;

        return [
            'name' => ['required', 'string', 'max:180'],
            'objective' => ['required', 'string', 'max:255'],
            'key_message' => ['required', 'string', 'max:2000'],
            'target_audience_id' => ['nullable', 'integer', Rule::exists('target_audiences', 'id')->where('company_id', $companyId)],
            'communication_channel_id' => ['nullable', 'integer', 'exists:communication_channels,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(array_keys(Campaign::STATUSES))],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'objective' => 'objetivo',
            'key_message' => 'mensaje clave',
            'target_audience_id' => 'público objetivo',
            'communication_channel_id' => 'canal',
            'start_date' => 'fecha de inicio',
            'end_date' => 'fecha de fin',
            'status' => 'estado',
        ];
    }
}
