<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CatalogItemRequest;
use App\Http\Resources\CatalogItemResource;
use App\Models\CatalogItem;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Productos y servicios de la empresa del usuario. Usa las mismas reglas que el módulo web. */
class CatalogItemController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CatalogItemResource::collection($this->company()->catalogItems()->orderBy('name')->paginate(15));
    }

    public function show(CatalogItem $item): CatalogItemResource
    {
        $this->ensureOwned($item);

        return new CatalogItemResource($item);
    }

    public function store(CatalogItemRequest $request, AuditLogger $audit): JsonResponse
    {
        $item = $this->company()->catalogItems()->create($request->validated());
        $audit->record('CREATE_CATALOG_ITEM', $item);

        return (new CatalogItemResource($item))->response()->setStatusCode(201)
            ->header('Location', route('api.catalog.show', $item));
    }

    public function update(CatalogItemRequest $request, CatalogItem $item, AuditLogger $audit): CatalogItemResource
    {
        $this->ensureOwned($item);
        $item->update($request->validated());
        $audit->record('UPDATE_CATALOG_ITEM', $item);

        return new CatalogItemResource($item);
    }

    /** 204 si se eliminó; 200 con el registro desactivado si ya tenía contenidos generados. */
    public function destroy(CatalogItem $item, AuditLogger $audit): Response|JsonResponse
    {
        $this->ensureOwned($item);

        if ($item->deleteOrDeactivate($audit)) {
            return response()->noContent();
        }

        return (new CatalogItemResource($item))
            ->additional(['message' => 'Tiene contenidos generados, así que se desactivó en lugar de eliminarse.'])->response();
    }
}
