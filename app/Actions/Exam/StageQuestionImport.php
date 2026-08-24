<?php

namespace App\Actions\Exam;

use App\Enums\QuestionImportBatchStatus;
use App\Enums\QuestionType;
use App\Models\QuestionCategory;
use App\Models\QuestionImportBatch;
use App\Models\User;
use App\Services\Exam\QuestionTypeRegistry;
use Illuminate\Support\Facades\DB;

final readonly class StageQuestionImport
{
    public function __construct(private QuestionTypeRegistry $types) {}

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function execute(User $actor, array $rows): QuestionImportBatch
    {
        return DB::transaction(function () use ($actor, $rows): QuestionImportBatch {
            $categories = QuestionCategory::query()
                ->with('season')
                ->whereIn('code', collect($rows)->pluck('category_code')->filter(fn (mixed $value): bool => is_string($value))->all())
                ->get()
                ->keyBy(fn (QuestionCategory $category): string => $category->season->code.'|'.$category->code);
            $batch = QuestionImportBatch::query()->create([
                'created_by' => $actor->getKey(),
                'status' => QuestionImportBatchStatus::Staged,
                'total_rows' => count($rows),
                'valid_rows' => 0,
                'invalid_rows' => 0,
            ]);
            $valid = 0;

            foreach ($rows as $index => $source) {
                $errors = [];
                $seasonCode = $source['season_code'] ?? null;
                $categoryCode = $source['category_code'] ?? null;
                $typeValue = $source['question_type'] ?? null;

                if (! is_string($seasonCode) || ! is_string($categoryCode) || ! $categories->has($seasonCode.'|'.$categoryCode)) {
                    $errors[] = 'Kombinasi season_code dan category_code tidak ditemukan.';
                }

                $type = is_string($typeValue) ? QuestionType::tryFrom($typeValue) : null;
                if ($type === null) {
                    $errors[] = 'question_type tidak didukung.';
                }

                if (! is_string($source['stem_html'] ?? null) || trim((string) $source['stem_html']) === '') {
                    $errors[] = 'stem_html wajib diisi.';
                }

                if ($type !== null) {
                    $errors = [...$errors, ...$this->types->for($type)->validateDefinition($source)];
                }

                $batch->rows()->create([
                    'row_number' => $index + 1,
                    'source_data' => $source,
                    'validation_errors' => $errors === [] ? null : $errors,
                ]);
                $valid += $errors === [] ? 1 : 0;
            }

            $batch->forceFill([
                'status' => $rows !== [] && $valid === count($rows) ? QuestionImportBatchStatus::Validated : QuestionImportBatchStatus::Failed,
                'valid_rows' => $valid,
                'invalid_rows' => count($rows) - $valid,
            ])->save();

            return $batch->fresh();
        });
    }
}
