<?php

namespace App\Services;

use App\Models\Question;
use App\Models\Region;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;

class QuestionExcelImporter
{
    public function import(UploadedFile $file, User $actor): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getSheetByName('Question Bank') ?? $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        // Sample workbook: row 5 = headers, row 6 = machine keys, data from row 7
        $machineKeys = [];
        $headerRowIndex = null;

        foreach ($rows as $index => $row) {
            $normalized = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $row);
            if (in_array('question_id', $normalized, true)) {
                $machineKeys = $normalized;
                $headerRowIndex = $index;
                break;
            }
        }

        if ($headerRowIndex === null) {
            // Fallback: treat first row as keys
            $machineKeys = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $rows[0] ?? []);
            $headerRowIndex = 0;
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        for ($i = $headerRowIndex + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $data = [];

            foreach ($machineKeys as $col => $key) {
                if (! is_string($key) || $key === '') {
                    continue;
                }
                $data[$key] = $row[$col] ?? null;
            }

            $questionId = trim((string) ($data['question_id'] ?? ''));
            if ($questionId === '' || strtolower($questionId) === 'question_id') {
                $skipped++;
                continue;
            }

            $payload = $this->mapPayload($data, $actor);
            $existing = Question::query()->where('question_id', $questionId)->first();

            if ($existing) {
                if ($this->contentChanged($existing, $payload)) {
                    $payload['version'] = $existing->version + 1;
                } else {
                    $payload['version'] = $existing->version;
                }
                $existing->update($payload);
                $updated++;
            } else {
                $payload['question_id'] = $questionId;
                $payload['created_by'] = $actor->id;
                Question::query()->create($payload);
                $created++;
            }

            $this->ensureTopicAndRegion($payload);
        }

        return compact('created', 'updated', 'skipped');
    }

    protected function mapPayload(array $data, User $actor): array
    {
        $bool = fn ($v, $default = false) => match (true) {
            is_bool($v) => $v,
            is_null($v), $v === '' => $default,
            default => in_array(strtolower((string) $v), ['1', 'yes', 'true', 'y'], true),
        };

        return [
            'topic_id' => $data['topic_id'] ?? null,
            'an_topic' => $data['an_topic'] ?? null,
            'region_id' => $data['region_id'] ?? null,
            'region_display' => $data['region_display'] ?? null,
            'region_asset' => $data['region_asset'] ?? null,
            'cbme_order' => is_numeric($data['cbme_order'] ?? null) ? (int) $data['cbme_order'] : null,
            'region_order' => is_numeric($data['region_order'] ?? null) ? (int) $data['region_order'] : null,
            'category' => $data['category'] ?? null,
            'question_type' => $data['question_type'] ?? null,
            'difficulty' => $data['difficulty'] ?? null,
            'cognitive_level' => $data['cognitive_level'] ?? null,
            'platform' => $data['platform'] ?? 'VR + Mobile',
            'language' => $data['language'] ?? 'English',
            'stem' => (string) ($data['stem'] ?? ''),
            'stem_vr' => $data['stem_vr'] ?? null,
            'stem_mobile' => $data['stem_mobile'] ?? null,
            'option_a' => (string) ($data['option_a'] ?? ''),
            'option_b' => (string) ($data['option_b'] ?? ''),
            'option_c' => (string) ($data['option_c'] ?? ''),
            'option_d' => (string) ($data['option_d'] ?? ''),
            'shuffle_options' => $bool($data['shuffle_options'] ?? 'Yes', true),
            'correct_option' => strtoupper((string) ($data['correct_option'] ?? 'A')),
            'rationale_a' => $data['rationale_a'] ?? null,
            'rationale_b' => $data['rationale_b'] ?? null,
            'rationale_c' => $data['rationale_c'] ?? null,
            'rationale_d' => $data['rationale_d'] ?? null,
            'key_point' => $data['key_point'] ?? null,
            'target_zid' => $data['target_zid'] ?? null,
            'visible_zids' => $data['visible_zids'] ?? null,
            'hide_all_other_structures' => $bool($data['hide_all_other_structures'] ?? 'Yes', true),
            'highlight_style' => $data['highlight_style'] ?? 'DEFAULT',
            'camera_view' => $data['camera_view'] ?? null,
            'model_orientation' => $data['model_orientation'] ?? 'ANATOMICAL',
            'allow_rotate' => $bool($data['allow_rotate'] ?? 'Yes', true),
            'viva_followup' => $data['viva_followup'] ?? null,
            'viva_answer' => $data['viva_answer'] ?? null,
            'related_zids' => $data['related_zids'] ?? null,
            'sources' => $data['sources'] ?? null,
            'tracks' => $data['tracks'] ?? null,
            'competency' => $data['competency'] ?? null,
            'sub_competency' => $data['sub_competency'] ?? null,
            'review_status' => $data['review_status'] ?? 'Pending',
            'reviewer_comments' => $data['reviewer_comments'] ?? null,
            'updated_by' => $actor->id,
            'version' => is_numeric($data['version'] ?? null) ? (int) $data['version'] : 1,
        ];
    }

    protected function contentChanged(Question $existing, array $payload): bool
    {
        $watch = ['stem', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'key_point', 'target_zid', 'visible_zids'];

        foreach ($watch as $field) {
            if ((string) $existing->{$field} !== (string) ($payload[$field] ?? '')) {
                return true;
            }
        }

        return false;
    }

    protected function ensureTopicAndRegion(array $payload): void
    {
        if (! empty($payload['region_id'])) {
            Region::query()->firstOrCreate(
                ['region_id' => $payload['region_id']],
                [
                    'name' => $payload['region_display'] ?: $payload['region_id'],
                    'sort_order' => 0,
                    'is_active' => true,
                ]
            );
        }

        if (! empty($payload['topic_id'])) {
            $regionPk = null;
            if (! empty($payload['region_id'])) {
                $regionPk = Region::query()->where('region_id', $payload['region_id'])->value('id');
            }

            Topic::query()->firstOrCreate(
                ['topic_id' => $payload['topic_id']],
                [
                    'name' => $payload['an_topic'] ?: $payload['topic_id'],
                    'region_id' => $regionPk,
                    'sort_order' => 0,
                    'is_active' => true,
                ]
            );
        }
    }
}
