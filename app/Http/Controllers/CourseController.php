<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CourseController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:courses,slug',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid field(s) in request',
                'errors' => $validator->errors(),
            ], 400);
        }

        $course = Course::create([
            'name' => $request->name,
            'slug' => $request->slug,
            'description' => $request->description,
            'is_published' => false,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Course successfully added',
            'data' => $course,
        ], 201);
    }

    public function update(Request $request, string $slug): JsonResponse
    {
        $course = Course::where('slug', $slug)->first();

        if (!$course) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_published' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid field(s) in request',
                'errors' => $validator->errors(),
            ], 400);
        }

        $course->update([
            'name' => $request->name,
            'description' => $request->description,
            'is_published' => $request->boolean('is_published', $course->is_published),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Course successfully updated',
            'data' => $course,
        ]);
    }

    public function destroy(string $slug): JsonResponse
    {
        $course = Course::where('slug', $slug)->first();

        if (!$course) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        $course->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Course successfully deleted',
        ]);
    }

    public function index(): JsonResponse
    {
        $courses = Course::where('is_published', true)->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Courses retrieved successfully',
            'data' => [
                'courses' => $courses,
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $course = Course::where('slug', $slug)
            ->with(['sets.lessons.contents.options'])
            ->first();

        if (!$course) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Course details retrieved successfully',
            'data' => $course,
        ]);
    }

    public function register(Request $request, string $slug): JsonResponse
    {
        $course = Course::where('slug', $slug)->first();

        if (!$course) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        if ($course->users()->where('user_id', $request->user()->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'The user is already registered for this course',
            ], 400);
        }

        $course->users()->attach($request->user()->id);

        return response()->json([
            'status' => 'success',
            'message' => 'User registered successful',
        ], 201);
    }
}
