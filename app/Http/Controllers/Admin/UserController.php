<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::with(['role', 'ownedCompany', 'memberCompany'])->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', $this->formData(new User(['is_active' => true])));
    }

    public function store(UserRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = User::create($this->payload($request));
        $audit->record('CREATE_USER', $user, details: ['role_id' => $user->role_id]);

        return redirect()->route('admin.users.index')->with('success', 'Usuario creado.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', $this->formData($user));
    }

    public function update(UserRequest $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $data = $this->payload($request);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        $user->update($data);
        $audit->record('UPDATE_USER', $user, details: ['role_id' => $user->role_id]);

        return redirect()->route('admin.users.index')->with('success', 'Usuario actualizado.');
    }

    public function toggle(User $user, AuditLogger $audit): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }
        $user->update(['is_active' => ! $user->is_active]);
        $audit->record($user->is_active ? 'ACTIVATE_USER' : 'DEACTIVATE_USER', $user);

        return back()->with('success', $user->is_active ? 'Cuenta activada.' : 'Cuenta desactivada.');
    }

    private function payload(UserRequest $request): array
    {
        $data = $request->validated();
        $role = Role::find($data['role_id']);
        // Solo el creador de contenido se vincula a una empresa mediante users.company_id.
        $data['company_id'] = $role?->slug === User::CREATOR ? ($data['company_id'] ?? null) : null;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function formData(User $user): array
    {
        return [
            'user' => $user,
            'roles' => Role::orderBy('id')->get(),
            'companies' => Company::orderBy('business_name')->get(),
        ];
    }
}
