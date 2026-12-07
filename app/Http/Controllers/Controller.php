<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Database\Eloquent\Model;

abstract class Controller
{
    /** Empresa del usuario autenticado; nunca se toma un company_id enviado por el cliente. */
    protected function company(): Company
    {
        $company = auth()->user()->currentCompany();
        abort_if($company === null, 403, 'Tu cuenta no está asociada a ninguna empresa.');

        return $company;
    }

    /** Evita el acceso a registros de otra empresa (respuesta 404 para no revelar que existen). */
    protected function ensureOwned(Model $model): void
    {
        abort_unless((int) $model->getAttribute('company_id') === $this->company()->id, 404);
    }
}
