<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserProgressController extends Controller
{
    public function progress(Request $request): JsonResponse
    {
        $user = $request->user();

        $courses = $user->courses()->get();

        $progress = $courses->map(function ($course) use ($user) {
            $completedLessons = $user->completedLessons()
                ->whereHas('set', function ($q) use ($course) {
                    $q->where('course_id', $course->id);
                })
                ->get(['lessons.id', 'lessons.name', 'lessons.order']);

            return [
                'course' => $course,
                'completed_lessons' => $completedLessons,
            ];
        });

        return response()->json([
            'status' => 'success',
            'message' => 'User progress retrieved successfully',
            'data' => [
                'progress' => $progress,
            ],
        ], 201);
    }
}
