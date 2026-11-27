<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SaveAnswersRequest;
use App\Http\Requests\Student\SubmitExamRequest;
use App\Services\ExamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pengerjaan ujian. Identitas student selalu dari sesi login; aturan waktu dan status
 * divalidasi di ExamService (bukan dari frontend).
 */
class ExamController extends Controller
{
    public function __construct(private readonly ExamService $exams)
    {
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => $this->exams->load($request->user(), $id)]);
    }

    public function saveAnswers(SaveAnswersRequest $request, int $id): JsonResponse
    {
        return response()->json([
            'data' => $this->exams->saveAnswers($request->user(), $id, $request->validated('answers')),
        ]);
    }

    public function submit(SubmitExamRequest $request, int $id): JsonResponse
    {
        $result = $this->exams->submit($request->user(), $id, $request->validated('answers') ?? []);

        return response()->json([
            'message' => 'Ujian berhasil dikumpulkan.',
            'data' => $result,
        ]);
    }
}
