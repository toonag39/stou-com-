<?php

namespace App\Services;

use App\Enums\ExamQuestionStatus;
use App\Models\ExamQuestion;
use App\Models\User;
use App\Models\ViewerSession;
use Illuminate\Http\Request;

class ExamQuestionService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(ViewerSession $viewerSession, array $data, Request $request): ExamQuestion
    {
        $question = ExamQuestion::query()->create([
            'exam_session_id' => $viewerSession->exam_session_id,
            'viewer_session_id' => $viewerSession->id,
            'workstation_name' => $viewerSession->workstation_name,
            'subject_code' => $data['subject_code'] ?? null,
            'question_type' => $data['question_type'] ?? 'general',
            'question_text' => $data['question_text'],
            'status' => ExamQuestionStatus::NEW,
            'asked_at' => now(),
        ]);

        $this->auditLogService->record(
            action: 'exam_question.create',
            module: 'exam_questions',
            target: $question,
            newValues: $this->auditPayload($question),
            request: $request,
        );

        return $question;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function answer(ExamQuestion $question, array $data, User $actor, Request $request): ExamQuestion
    {
        $oldValues = $this->auditPayload($question);

        $question->forceFill([
            'status' => ExamQuestionStatus::ANSWERED,
            'answered_by' => $actor->id,
            'answer_text' => $data['answer_text'],
            'answered_at' => now(),
        ])->save();

        $this->auditLogService->record(
            action: 'exam_question.answer',
            module: 'exam_questions',
            target: $question,
            oldValues: $oldValues,
            newValues: $this->auditPayload($question->refresh()),
            request: $request,
        );

        return $question;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(ExamQuestion $question): array
    {
        return [
            'id' => $question->id,
            'exam_session_id' => $question->exam_session_id,
            'viewer_session_id' => $question->viewer_session_id,
            'workstation_name' => $question->workstation_name,
            'subject_code' => $question->subject_code,
            'question_type' => $question->question_type,
            'status' => $question->status?->value,
            'answered_by' => $question->answered_by,
            'asked_at' => $question->asked_at?->toIso8601String(),
            'answered_at' => $question->answered_at?->toIso8601String(),
        ];
    }
}
