<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateContentRequest;
use App\Http\Resources\ContentRequestResource;
use App\Models\ContentRequest;
use App\Services\ContentGenerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ContentController extends Controller
{
    private const RELATIONS = ['catalogItem', 'contentType', 'communicationChannel', 'versions'];

    public function index(): AnonymousResourceCollection
    {
        return ContentRequestResource::collection(
            $this->company()->contentRequests()->with(self::RELATIONS)->latest()->latest('id')->paginate(15)
        );
    }

    public function show(ContentRequest $contentRequest): ContentRequestResource
    {
        $this->ensureOwned($contentRequest);

        return new ContentRequestResource($contentRequest->load(self::RELATIONS));
    }

    /** Llama a la IA real y guarda el resultado. Si el proveedor falla, responde 502 y la solicitud queda registrada. */
    public function store(GenerateContentRequest $request, ContentGenerationService $service): JsonResponse
    {
        $data = $request->validated();
        $result = $service->generate($request->user(), $request->toGenerationInput(), $data['prompt_strategy'], $data['experiment_case_code'] ?? null);
        $resource = new ContentRequestResource($result->load(self::RELATIONS));

        if ($result->status !== 'completed') {
            return $resource->additional(['message' => 'El servicio de IA no pudo generar el contenido.'])->response()->setStatusCode(502);
        }

        return $resource->response()->setStatusCode(201)->header('Location', route('api.contents.show', $result));
    }
}
