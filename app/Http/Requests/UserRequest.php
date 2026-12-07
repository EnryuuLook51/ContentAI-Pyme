<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('administer');
    }

    public function rules(): array
    {
        $editing = $this->route('user');
        $creatorRoleId = Role::where('slug', User::CREATOR)->value('id');

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($editing?->id)],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id', Rule::requiredIf(fn () => (int) $this->input('role_id') === (int) $creatorRoleId)],
            'password' => [$editing ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'email' => 'correo', 'role_id' => 'rol', 'company_id' => 'empresa', 'password' => 'contraseña'];
    }

    public function messages(): array
    {
        return ['company_id.required' => 'El creador de contenido debe estar asociado a una empresa.'];
    }
}
