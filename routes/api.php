<?php

use App\Http\Controllers\Auth\Login;
use App\Http\Controllers\Auth\Logout;
use App\Http\Controllers\Auth\Register;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\SetController;
use App\Http\Controllers\UserProgressController;
use Illuminate\Support\Facades\Route;

Route::post('/register', Register::class);
Route::post('/login', Login::class);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', Logout::class);

    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/{slug}', [CourseController::class, 'show']);
    Route::post('/courses/{slug}/register', [CourseController::class, 'register']);

    Route::get('/users/progress', [UserProgressController::class, 'progress']);

    Route::middleware('admin')->group(function () {
        Route::post('/courses', [CourseController::class, 'store']);
        Route::put('/courses/{slug}', [CourseController::class, 'update']);
        Route::delete('/courses/{slug}', [CourseController::class, 'destroy']);

        Route::post('/courses/{course}/sets', [SetController::class, 'store']);
        Route::delete('/courses/{course}/sets/{set}', [SetController::class, 'destroy']);

        Route::post('/lessons', [LessonController::class, 'store']);
        Route::delete('/lessons/{lesson}', [LessonController::class, 'destroy']);
    });

    Route::post('/lessons/{lesson}/contents/{content}/check', [LessonController::class, 'checkAnswer']);
    Route::put('/lessons/{lesson}/complete', [LessonController::class, 'complete']);
});
