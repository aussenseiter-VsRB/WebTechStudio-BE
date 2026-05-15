<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Set;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SetController extends Controller
{
    public function store(Request $request, string $courseSlug): JsonResponse
    {
        $course = Course::where('slug', $courseSlug)->first();

        if (!$course) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid field(s) in request',
                'errors' => $validator->errors(),
            ], 400);
        }

        $maxOrder = Set::where('course_id', $course->id)->max('order') ?? -1;

        $set = Set::create([
            'course_id' => $course->id,
            'name' => $request->name,
            'order' => $maxOrder + 1,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Set successfully added',
            'data' => $set,
        ], 201);
    }

    public function destroy(Request $request, string $courseSlug, int $setId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid field(s) in request',
                'errors' => $validator->errors(),
            ], 400);
        }

        $set = Set::whereHas('course', function ($q) use ($courseSlug) {
            $q->where('slug', $courseSlug);
        })->find($setId);

        if (!$set) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        $set->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Set successfully deleted',
        ]);
    }
}
