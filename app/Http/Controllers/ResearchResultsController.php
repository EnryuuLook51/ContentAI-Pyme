<?php

namespace App\Http\Controllers;

use App\Models\ContentEvaluation;
use App\Models\ContentRequest;
use App\Models\ContentVersion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Resultados preliminares por estrategia de prompt (RF-09 / RF-11).
 * El gestor PYME ve solo su empresa; el evaluador y el administrador ven el conjunto completo.
 */
class ResearchResultsController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $companyId = $user->hasRole(User::MANAGER) ? $this->company()->id : null;
        $scope = fn ($q) => $companyId ? $q->where('company_id', $companyId) : $q;

        $rows = [];
        foreach (ContentRequest::STRATEGIES as $key => $label) {
            $reqs = $scope(ContentRequest::query())->where('prompt_strategy', $key);
            $completed = (clone $reqs)->where('status', 'completed');
            $evals = ContentEvaluation::whereHas('contentVersion.contentRequest', fn ($q) => $scope($q)->where('prompt_strategy', $key));
            $edited = ContentVersion::where('origin', 'user_edited')
                ->whereHas('contentRequest', fn ($q) => $scope($q)->where('prompt_strategy', $key));
            $firstVersions = ContentVersion::where('version_number', 1)
                ->whereHas('contentRequest', fn ($q) => $scope($q)->where('prompt_strategy', $key));
            $nEvals = (clone $evals)->count();

            $rows[$key] = [
                'label' => $label,
                'requests' => (clone $reqs)->count(),
                'completed' => (clone $completed)->count(),
                'failed' => (clone $reqs)->where('status', 'failed')->count(),
                'avg_ms' => (clone $completed)->avg('response_time_ms'),
                'avg_prompt_tokens' => (clone $completed)->avg('prompt_tokens'),
                'avg_completion_tokens' => (clone $completed)->avg('completion_tokens'),
                'evaluations' => $nEvals,
                'brand' => (clone $evals)->avg('brand_alignment_score'),
                'audience' => (clone $evals)->avg('audience_relevance_score'),
                'clarity' => (clone $evals)->avg('commercial_clarity_score'),
                'cta' => (clone $evals)->avg('cta_effectiveness_score'),
                'overall' => (clone $evals)->avg('overall_score'),
                'needs_correction' => $nEvals ? (clone $evals)->where('requires_manual_correction', true)->count() / $nEvals : null,
                'useful' => $nEvals ? (clone $evals)->where('perceived_utility', 'useful')->count() / $nEvals : null,
                'avg_edit_ratio' => (clone $edited)->avg('edit_distance_ratio'),
                'approved' => (clone $firstVersions)->whereHas('contentRequest.versions', fn ($q) => $q->where('review_status', 'approved'))->count(),
            ];
        }

        $cases = $scope(ContentRequest::query())->whereNotNull('experiment_case_code')->distinct()->count('experiment_case_code');

        return view('research.results', ['rows' => $rows, 'cases' => $cases, 'scoped' => (bool) $companyId]);
    }
}
