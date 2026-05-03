<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSchoolClassRequest;
use App\Http\Requests\UpdateSchoolClassRequest;
use App\Http\Resources\SchoolClassResource;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;

class SchoolClassController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => SchoolClassResource::collection(SchoolClass::query()->latest()->paginate(15)),
            'message' => 'Success',
        ]);
    }

    public function store(StoreSchoolClassRequest $request): JsonResponse
    {
        $schoolClass = SchoolClass::create($request->validated());

        return response()->json([
            'success' => true,
            'data' => new SchoolClassResource($schoolClass),
            'message' => 'Data berhasil dibuat.',
        ], 201);
    }

    public function show(SchoolClass $schoolClass): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new SchoolClassResource($schoolClass),
            'message' => 'Success',
        ]);
    }

    public function update(UpdateSchoolClassRequest $request, SchoolClass $schoolClass): JsonResponse
    {
        $schoolClass->update($request->validated());

        return response()->json([
            'success' => true,
            'data' => new SchoolClassResource($schoolClass->refresh()),
            'message' => 'Data berhasil diperbarui.',
        ]);
    }

    public function destroy(SchoolClass $schoolClass): JsonResponse
    {
        $schoolClass->delete();

        return response()->json([
            'success' => true,
            'data' => [],
            'message' => 'Data berhasil dihapus.',
        ]);
    }
}