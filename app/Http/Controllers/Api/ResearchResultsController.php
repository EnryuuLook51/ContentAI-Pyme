<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StudyResults;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Los mismos resultados del estudio que muestra el panel web. */
class ResearchResultsController extends Controller
{
    public function __invoke(Request $request, StudyResults $results): JsonResponse
    {
        $summary = $results->summary($request->user()->hasRole(User::MANAGER) ? $this->company()->id : null);

        return response()->json(['data' => ['cases' => $summary['cases'], 'strategies' => $summary['rows']]]);
    }
}
