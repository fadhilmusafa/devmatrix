<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GradeController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SchoolClassController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\TeacherController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', [AuthController::class, 'user']);
    Route::apiResource('students', StudentController::class)->middleware('role:admin,guru,wali_kelas,siswa');
    Route::apiResource('teachers', TeacherController::class)->middleware('role:admin,guru,wali_kelas,siswa');
    Route::apiResource('classes', SchoolClassController::class)->middleware('role:admin,guru,wali_kelas,siswa');
    Route::apiResource('subjects', SubjectController::class)->middleware('role:admin,guru,wali_kelas,siswa');
    Route::apiResource('grades', GradeController::class)->middleware('role:admin,guru,wali_kelas,siswa');
    Route::apiResource('reports', ReportController::class)->middleware('role:admin,guru,wali_kelas,siswa');
});
