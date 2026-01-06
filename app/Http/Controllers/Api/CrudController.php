<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Http\JsonResponse;

class CrudController extends Controller
{
    protected $service;

    public function index(Request $request): JsonResponse
    {
        $result = $this->service->index($request->all());
        return response()->json(['success' => true, 'data' => $result]);
    }

    public function show($id): JsonResponse
    {
        $result = $this->service->show($id);
        return response()->json(['success' => true, 'data' => $result]);
    }

    public function store(Request $request): JsonResponse
    {
        $result = $this->service->store($request->all());
        return response()->json(['success' => true, 'data' => $result], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $result = $this->service->update($id, $request->all());
        return response()->json(['success' => true, 'data' => $result]);
    }

    public function destroy($id): JsonResponse
    {
        $this->service->delete($id);
        return response()->json(['success' => true]);
    }
}
