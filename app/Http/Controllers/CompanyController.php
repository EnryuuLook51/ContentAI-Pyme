<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompanyRequest;
use App\Models\Company;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Perfil de la empresa e identidad de marca (una sola pantalla). */
class CompanyController extends Controller
{
    public function edit(): View
    {
        $company = auth()->user()->ownedCompany;

        return view('company.edit', [
            'company' => $company ?? new Company(),
            'brand' => $company?->brandIdentity,
        ]);
    }

    public function update(CompanyRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $company = DB::transaction(function () use ($user, $data) {
            $company = Company::updateOrCreate(['user_id' => $user->id], $data['company']);
            $company->brandIdentity()->updateOrCreate(['company_id' => $company->id], $data['brand']);

            return $company;
        });

        $audit->record($company->wasRecentlyCreated ? 'CREATE_COMPANY' : 'UPDATE_COMPANY', $company);

        $next = $request->input('next') === 'audiences' ? route('audiences.index') : route('company.edit');

        return redirect($next)->with('success', 'Datos del negocio guardados.');
    }
}
