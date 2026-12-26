<?php

namespace App\Http\Controllers;

use App\Models\ContentRequest;
use App\Models\User;
use App\Services\StudyResults;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Resultados del estudio por estrategia de prompt (RF-09 / RF-11).
 * El gestor PYME ve solo su empresa; el evaluador y el administrador ven el conjunto completo.
 */
class ResearchResultsController extends Controller
{
    public function __invoke(Request $request, StudyResults $results): View
    {
        $companyId = $request->user()->hasRole(User::MANAGER) ? $this->company()->id : null;

        return view('research.results', [
            ...$results->summary($companyId),
            'totalCases' => count(ContentRequest::studyCaseCodes()),
            'scoped' => (bool) $companyId,
        ]);
    }
}
