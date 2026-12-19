<?php

namespace App\Console\Commands;

use App\Models\MinistryCurriculum;
use App\Services\V1\Admin\PlatformSettingsService;
use App\Support\MinistryCurriculumCatalog;
use Illuminate\Console\Command;

class SyncMinistryCatalogCommand extends Command
{
    protected $signature = 'ministry:sync-catalog
        {--code= : Optional specific curriculum code to upsert (e.g. moe-prep3-t2-ar)}
        {--all : Upsert every curriculum in MinistryCurriculumCatalog (including existing rows)}';

    protected $description = 'Idempotently sync official Ministry of Education curricula from MinistryCurriculumCatalog into the ministry_curricula table.';

    public function handle(PlatformSettingsService $settingsService): int
    {
        $requestedCode = trim((string) ($this->option('code') ?? ''));
        $syncAll = (bool) $this->option('all');

        $catalog = MinistryCurriculumCatalog::curricula();
        if ($requestedCode !== '') {
            $catalog = array_values(array_filter(
                $catalog,
                fn (array $item) => ($item['code'] ?? '') === $requestedCode
            ));

            if (empty($catalog)) {
                $this->error("Curriculum code '{$requestedCode}' was not found in MinistryCurriculumCatalog.");

                return self::FAILURE;
            }
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($catalog as $index => $item) {
            $code = (string) $item['code'];
            $existing = MinistryCurriculum::withTrashed()->where('code', $code)->first();

            if ($existing && ! $syncAll && $requestedCode === '') {
                $skipped++;

                continue;
            }

            $attributes = [
                'title_ar' => (string) $item['titleAr'],
                'title_en' => $item['titleEn'] ?? null,
                'subject_ar' => (string) $item['subjectAr'],
                'subject_en' => $item['subjectEn'] ?? null,
                'grade_ar' => (string) $item['gradeAr'],
                'grade_subtitle_ar' => $item['gradeSubtitleAr'] ?? null,
                'grade_subtitle_en' => $item['gradeSubtitleEn'] ?? null,
                'stage' => (string) ($item['stage'] ?? MinistryCurriculumCatalog::stageForGrade((string) $item['gradeAr'])),
                'term' => (string) ($item['term'] ?? 'full_year'),
                'tracks' => $item['tracks'] ?? ['عام'],
                'description_ar' => $item['descriptionAr'] ?? null,
                'description_en' => $item['descriptionEn'] ?? null,
                'textbook_url' => MinistryCurriculumCatalog::sanitizeTextbookUrl(
                    $item['textbookUrl'] ?? null,
                    (string) ($item['stage'] ?? MinistryCurriculumCatalog::stageForGrade((string) $item['gradeAr']))
                ),
                'exam_code' => $item['examCode'] ?? null,
                'units' => $item['units'] ?? [],
                'is_published' => true,
                'sort_order' => (int) ($item['sortOrder'] ?? (($index + 1) * 10)),
            ];

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $existing->fill($attributes)->save();
                $updated++;
                $this->info("Updated: {$code} ({$attributes['title_ar']})");
            } else {
                MinistryCurriculum::create(array_merge(['code' => $code], $attributes));
                $created++;
                $this->info("Created: {$code} ({$attributes['title_ar']})");
            }
        }

        $settingsService->bumpCacheEpoch();
        $this->line("Done. Created: {$created}, Updated: {$updated}, Skipped: {$skipped}.");

        return self::SUCCESS;
    }
}
