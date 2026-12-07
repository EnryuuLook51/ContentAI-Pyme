<?php

namespace App\Http\Controllers;

use App\Http\Requests\CampaignRequest;
use App\Models\Campaign;
use App\Models\CommunicationChannel;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function index(): View
    {
        return view('campaigns.index', [
            'campaigns' => $this->company()->campaigns()->with(['targetAudience', 'communicationChannel'])->latest()->get(),
        ]);
    }

    public function create(): View
    {
        return view('campaigns.form', $this->formData(new Campaign(['status' => 'draft'])));
    }

    public function store(CampaignRequest $request, AuditLogger $audit): RedirectResponse
    {
        $campaign = $this->company()->campaigns()->create($request->validated());
        $audit->record('CREATE_CAMPAIGN', $campaign);

        return redirect()->route('campaigns.index')->with('success', 'Campaña registrada.');
    }

    public function edit(Campaign $campaign): View
    {
        $this->ensureOwned($campaign);

        return view('campaigns.form', $this->formData($campaign));
    }

    public function update(CampaignRequest $request, Campaign $campaign, AuditLogger $audit): RedirectResponse
    {
        $this->ensureOwned($campaign);
        $campaign->update($request->validated());
        $audit->record('UPDATE_CAMPAIGN', $campaign);

        return redirect()->route('campaigns.index')->with('success', 'Campaña actualizada.');
    }

    public function destroy(Campaign $campaign, AuditLogger $audit): RedirectResponse
    {
        $this->ensureOwned($campaign);
        $audit->record('DELETE_CAMPAIGN', $campaign, details: ['name' => $campaign->name]);
        $campaign->delete();

        return redirect()->route('campaigns.index')->with('success', 'Campaña eliminada.');
    }

    private function formData(Campaign $campaign): array
    {
        return [
            'campaign' => $campaign,
            'audiences' => $this->company()->targetAudiences()->orderBy('segment_name')->get(),
            'channels' => CommunicationChannel::orderBy('id')->get(),
        ];
    }
}
