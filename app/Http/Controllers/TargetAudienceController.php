<?php

namespace App\Http\Controllers;

use App\Http\Requests\TargetAudienceRequest;
use App\Models\TargetAudience;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TargetAudienceController extends Controller
{
    public function index(): View
    {
        return view('audiences.index', [
            'audiences' => $this->company()->targetAudiences()->withCount('catalogItems')->orderBy('segment_name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('audiences.form', ['audience' => new TargetAudience(['customer_type' => 'B2C'])]);
    }

    public function store(TargetAudienceRequest $request, AuditLogger $audit): RedirectResponse
    {
        $audience = $this->company()->targetAudiences()->create($request->validated());
        $audit->record('CREATE_AUDIENCE', $audience);

        return redirect()->route('audiences.index')->with('success', 'Público objetivo registrado.');
    }

    public function edit(TargetAudience $audience): View
    {
        $this->ensureOwned($audience);

        return view('audiences.form', compact('audience'));
    }

    public function update(TargetAudienceRequest $request, TargetAudience $audience, AuditLogger $audit): RedirectResponse
    {
        $this->ensureOwned($audience);
        $audience->update($request->validated());
        $audit->record('UPDATE_AUDIENCE', $audience);

        return redirect()->route('audiences.index')->with('success', 'Público objetivo actualizado.');
    }

    public function destroy(TargetAudience $audience, AuditLogger $audit): RedirectResponse
    {
        $this->ensureOwned($audience);
        // Las referencias en productos, campañas y solicitudes quedan en NULL (ON DELETE SET NULL);
        // las solicitudes conservan el público usado en su snapshot de contexto.
        $audit->record('DELETE_AUDIENCE', $audience, details: ['segment_name' => $audience->segment_name]);
        $audience->delete();

        return redirect()->route('audiences.index')->with('success', 'Público objetivo eliminado.');
    }
}
