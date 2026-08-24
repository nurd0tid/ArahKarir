<?php

namespace App\Http\Controllers\Api\V1\Exam;

use App\Actions\Exam\CreateQuestionReport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\CreateQuestionReportRequest;
use App\Http\Responses\ApiResponse;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Support\Http\RequestContext;
use Illuminate\Http\JsonResponse;

final class QuestionReportController extends Controller
{
    public function store(CreateQuestionReportRequest $request, ExamAttempt $attempt, CreateQuestionReport $create, ApiResponse $api, RequestContext $context): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $report = $create->execute($user, $attempt, (string) $request->validated('question_token'), (string) $request->validated('reason'), $context->requestId($request));

        return $api->success($request, 'QUESTION_REPORT_CREATED', 'Laporan soal berhasil dikirim.', ['report_id' => $report->public_id, 'status' => $report->status->value], 201);
    }
}
