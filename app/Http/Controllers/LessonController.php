<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Lesson;
use App\Models\Option;
use App\Models\Set;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LessonController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'set_id' => 'required|integer|exists:sets,id',
            'contents' => 'nullable|array',
            'contents.*.type' => 'required|in:learn,quiz',
            'contents.*.content' => 'required|string',
            'contents.*.options' => 'nullable|array',
            'contents.*.options.*.option_text' => 'required_with:contents.*.options|string',
            'contents.*.options.*.is_correct' => 'required_with:contents.*.options|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid field(s) in request',
                'errors' => $validator->errors(),
            ], 400);
        }

        $maxOrder = Lesson::where('set_id', $request->set_id)->max('order') ?? -1;

        $lesson = Lesson::create([
            'set_id' => $request->set_id,
            'name' => $request->name,
            'order' => $maxOrder + 1,
        ]);

        if ($request->has('contents')) {
            foreach ($request->contents as $i => $contentData) {
                $content = Content::create([
                    'lesson_id' => $lesson->id,
                    'type' => $contentData['type'],
                    'content' => $contentData['content'],
                    'order' => $i,
                ]);

                if ($contentData['type'] === 'quiz' && isset($contentData['options'])) {
                    foreach ($contentData['options'] as $optionData) {
                        Option::create([
                            'content_id' => $content->id,
                            'option_text' => $optionData['option_text'],
                            'is_correct' => $optionData['is_correct'],
                        ]);
                    }
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Lesson successfully added',
            'data' => [
                'id' => $lesson->id,
                'name' => $lesson->name,
                'order' => $lesson->order,
            ],
        ], 201);
    }

    public function destroy(int $id): JsonResponse
    {
        $lesson = Lesson::find($id);

        if (!$lesson) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        $lesson->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Lesson successfully deleted',
        ]);
    }

    public function checkAnswer(Request $request, int $lessonId, int $contentId): JsonResponse
    {
        $content = Content::where('lesson_id', $lessonId)->find($contentId);

        if (!$content) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        if ($content->type !== 'quiz') {
            return response()->json([
                'status' => 'error',
                'message' => 'Only for quiz content',
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'option_id' => 'required|integer|exists:options,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid field(s) in request',
                'errors' => $validator->errors(),
            ], 400);
        }

        $option = Option::where('content_id', $contentId)->findOrFail($request->option_id);

        return response()->json([
            'status' => 'success',
            'message' => 'Check answer success',
            'data' => [
                'question' => $content->content,
                'user_answer' => $option->option_text,
                'is_correct' => $option->is_correct,
            ],
        ]);
    }

    public function complete(int $id): JsonResponse
    {
        $lesson = Lesson::find($id);

        if (!$lesson) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        $lesson->completedBy()->syncWithoutDetaching([request()->user()->id]);

        return response()->json([
            'status' => 'success',
            'message' => 'Lesson successfully completed',
        ]);
    }
}
