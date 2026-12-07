<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Registro de interacciones con la IA de toda la plataforma (supervisión del administrador). */
class InteractionLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = ContentRequest::with(['company', 'user', 'contentType'])->latest();
        if (in_array($request->query('estado'), ['pending', 'completed', 'failed'], true)) {
            $query->where('status', $request->query('estado'));
        }

        return view('admin.interactions.index', ['requests' => $query->paginate(25)->withQueryString()]);
    }

    public function show(ContentRequest $contentRequest): View
    {
        $contentRequest->load(['company', 'user', 'contentType', 'catalogItem', 'versions']);

        return view('admin.interactions.show', ['req' => $contentRequest]);
    }
}
