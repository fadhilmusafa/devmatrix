<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGradeRequest;
use App\Http\Requests\UpdateGradeRequest;
use App\Http\Resources\GradeResource;
use App\Models\Grade;
use Illuminate\Http\JsonResponse;

class GradeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => GradeResource::collection(Grade::query()->latest()->paginate(15)),
            'message' => 'Success',
        ]);
    }

    public function store(StoreGradeRequest $request): JsonResponse
    {
        $grade = Grade::create($request->validated());

        return response()->json([
            'success' => true,
            'data' => new GradeResource($grade),
            'message' => 'Data berhasil dibuat.',
        ], 201);
    }

    public function show(Grade $grade): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new GradeResource($grade),
            'message' => 'Success',
        ]);
    }

    public function update(UpdateGradeRequest $request, Grade $grade): JsonResponse
    {
        $grade->update($request->validated());

        return response()->json([
            'success' => true,
            'data' => new GradeResource($grade->refresh()),
            'message' => 'Data berhasil diperbarui.',
        ]);
    }

    public function destroy(Grade $grade): JsonResponse
    {
        $grade->delete();

        return response()->json([
            'success' => true,
            'data' => [],
            'message' => 'Data berhasil dihapus.',
        ]);
    }
}