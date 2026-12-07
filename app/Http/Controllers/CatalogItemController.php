<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogItemRequest;
use App\Models\CatalogItem;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogItemController extends Controller
{
    public function index(Request $request): View
    {
        $query = $this->company()->catalogItems()->with('targetAudience')->withCount('contentRequests')->orderBy('name');
        if (in_array($request->query('tipo'), ['product', 'service'], true)) {
            $query->where('item_type', $request->query('tipo'));
        }

        return view('catalog.index', ['items' => $query->get(), 'type' => $request->query('tipo')]);
    }

    public function create(): View
    {
        return view('catalog.form', [
            'item' => new CatalogItem(['item_type' => 'service', 'is_active' => true]),
            'audiences' => $this->company()->targetAudiences()->orderBy('segment_name')->get(),
        ]);
    }

    public function store(CatalogItemRequest $request, AuditLogger $audit): RedirectResponse
    {
        $item = $this->company()->catalogItems()->create($request->validated());
        $audit->record('CREATE_CATALOG_ITEM', $item);

        if ($request->input('next') === 'generate') {
            return redirect()->route('generate.create', ['producto' => $item->id])->with('success', 'Producto o servicio guardado.');
        }

        return redirect()->route('catalog.index')->with('success', 'Producto o servicio guardado.');
    }

    public function edit(CatalogItem $item): View
    {
        $this->ensureOwned($item);

        return view('catalog.form', [
            'item' => $item,
            'audiences' => $this->company()->targetAudiences()->orderBy('segment_name')->get(),
        ]);
    }

    public function update(CatalogItemRequest $request, CatalogItem $item, AuditLogger $audit): RedirectResponse
    {
        $this->ensureOwned($item);
        $item->update($request->validated());
        $audit->record('UPDATE_CATALOG_ITEM', $item);

        return redirect()->route('catalog.index')->with('success', 'Producto o servicio actualizado.');
    }

    public function destroy(CatalogItem $item, AuditLogger $audit): RedirectResponse
    {
        $this->ensureOwned($item);

        // Regla de negocio: si el registro ya se usó para generar contenido, no se elimina
        // (se perdería la trazabilidad del experimento); se desactiva.
        if ($item->contentRequests()->exists()) {
            $item->update(['is_active' => false]);
            $audit->record('DEACTIVATE_CATALOG_ITEM', $item);

            return redirect()->route('catalog.index')
                ->with('warning', 'Este registro tiene contenidos generados, así que se desactivó en lugar de eliminarse.');
        }

        $audit->record('DELETE_CATALOG_ITEM', $item, details: ['name' => $item->name]);
        $item->delete();

        return redirect()->route('catalog.index')->with('success', 'Producto o servicio eliminado.');
    }
}
