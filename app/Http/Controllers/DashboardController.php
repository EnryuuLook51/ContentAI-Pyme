<?php

namespace App\Http\Controllers;

use App\Models\ContentEvaluation;
use App\Models\ContentRequest;
use App\Models\ContentVersion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $company = $user->currentCompany();
        $data = ['user' => $user, 'company' => $company];

        if ($company) {
            $requests = ContentRequest::where('company_id', $company->id);
            $data['stats'] = [
                'generated' => (clone $requests)->where('status', 'completed')->count(),
                'failed' => (clone $requests)->where('status', 'failed')->count(),
                'pending_review' => ContentVersion::whereIn('content_request_id', (clone $requests)->select('id'))
                    ->whereIn('review_status', ['generated', 'under_review', 'modified'])->count(),
                'active_campaigns' => $company->campaigns()->where('status', 'active')->count(),
                'catalog' => $company->catalogItems()->where('is_active', true)->count(),
            ];
            $data['missing'] = $company->missingForGeneration();
            $data['recent'] = ContentRequest::with(['catalogItem', 'contentType', 'latestVersion'])
                ->where('company_id', $company->id)->latest()->limit(5)->get();
        }

        if ($user->hasRole(User::EVALUATOR)) {
            $data['pendingEvaluations'] = EvaluationController::pendingQuery($user)->count();
            $data['myEvaluations'] = ContentEvaluation::where('evaluator_user_id', $user->id)->count();
        }

        if ($user->isAdmin()) {
            $data['adminStats'] = [
                'users' => User::count(),
                'requests' => ContentRequest::count(),
                'failed' => ContentRequest::where('status', 'failed')->count(),
                'avg_ms' => (int) ContentRequest::where('status', 'completed')->avg('response_time_ms'),
            ];
        }

        return view('dashboard', $data);
    }
}
