<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportRequest;
use App\Http\Requests\UpdateReportRequest;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ReportResource::collection(Report::query()->latest()->paginate(15)),
            'message' => 'Success',
        ]);
    }

    public function store(StoreReportRequest $request): JsonResponse
    {
        $report = Report::create($request->validated());

        return response()->json([
            'success' => true,
            'data' => new ReportResource($report),
            'message' => 'Data berhasil dibuat.',
        ], 201);
    }

    public function show(Report $report): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new ReportResource($report),
            'message' => 'Success',
        ]);
    }

    public function update(UpdateReportRequest $request, Report $report): JsonResponse
    {
        $report->update($request->validated());

        return response()->json([
            'success' => true,
            'data' => new ReportResource($report->refresh()),
            'message' => 'Data berhasil diperbarui.',
        ]);
    }

    public function destroy(Report $report): JsonResponse
    {
        $report->delete();

        return response()->json([
            'success' => true,
            'data' => [],
            'message' => 'Data berhasil dihapus.',
        ]);
    }
}