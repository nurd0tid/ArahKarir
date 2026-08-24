<?php

namespace App\Actions\Exam;

use App\Enums\QuestionImportBatchStatus;
use App\Enums\QuestionStatus;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\QuestionImportBatch;
use Illuminate\Support\Facades\DB;
use LogicException;

final readonly class CommitQuestionImport
{
    public function __construct(private CreateQuestionVersion $createVersion) {}

    public function execute(QuestionImportBatch $batch, ?string $requestId = null): QuestionImportBatch
    {
        return DB::transaction(function () use ($batch, $requestId): QuestionImportBatch {
            $locked = QuestionImportBatch::query()->whereKey($batch->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status !== QuestionImportBatchStatus::Validated || $locked->invalid_rows !== 0) {
                throw new LogicException('Only a fully validated question import can be committed.');
            }

            foreach ($locked->rows()->get() as $row) {
                $source = $row->getAttribute('source_data');
                if (! is_array($source)) {
                    throw new LogicException('Staged import row is malformed.');
                }

                $category = QuestionCategory::query()
                    ->where('code', $source['category_code'])
                    ->whereHas('season', fn ($query) => $query->where('code', $source['season_code']))
                    ->firstOrFail();
                $question = Question::query()->create([
                    'category_id' => $category->getKey(),
                    'question_type' => $source['question_type'],
                    'status' => QuestionStatus::Draft,
                    'difficulty' => $source['difficulty'] ?? null,
                    'created_by' => $locked->created_by,
                ]);
                $this->createVersion->execute($question, $source, $locked->created_by, $requestId);
                $row->forceFill(['question_id' => $question->getKey()])->save();
            }

            $locked->forceFill([
                'status' => QuestionImportBatchStatus::Committed,
                'committed_at' => now(),
            ])->save();

            return $locked->fresh();
        });
    }
}
