<?php

namespace App\Services;

use App\Models\ContentEvaluation;
use App\Models\ContentRequest;
use App\Models\ContentVersion;

/**
 * Resultados del estudio por estrategia de prompt. Solo cuenta los casos del estudio con la versión
 * actual del prompt: el uso normal de la aplicación y las pruebas anteriores no entran en los promedios.
 */
class StudyResults
{
    /** @return array{cases: int, rows: array<string, array<string, mixed>>} */
    public function summary(?int $companyId = null): array
    {
        $scope = fn ($q) => $q->study()->when($companyId, fn ($r) => $r->where('company_id', $companyId));

        // MySQL devuelve los promedios como texto; se convierten a número.
        $avg = fn ($q, string $column) => ($v = (clone $q)->avg($column)) === null ? null : round((float) $v, 4);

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
                'avg_ms' => $avg($completed, 'response_time_ms'),
                'avg_prompt_tokens' => $avg($completed, 'prompt_tokens'),
                'avg_completion_tokens' => $avg($completed, 'completion_tokens'),
                'evaluations' => $nEvals,
                'brand' => $avg($evals, 'brand_alignment_score'),
                'audience' => $avg($evals, 'audience_relevance_score'),
                'clarity' => $avg($evals, 'commercial_clarity_score'),
                'cta' => $avg($evals, 'cta_effectiveness_score'),
                'overall' => $avg($evals, 'overall_score'),
                'needs_correction' => $nEvals ? (clone $evals)->where('requires_manual_correction', true)->count() / $nEvals : null,
                'useful' => $nEvals ? (clone $evals)->where('perceived_utility', 'useful')->count() / $nEvals : null,
                'avg_edit_ratio' => $avg($edited, 'edit_distance_ratio'),
                'approved' => (clone $firstVersions)->whereHas('contentRequest.versions', fn ($q) => $q->where('review_status', 'approved'))->count(),
            ];
        }

        return ['cases' => $scope(ContentRequest::query())->distinct()->count('experiment_case_code'), 'rows' => $rows];
    }
}
