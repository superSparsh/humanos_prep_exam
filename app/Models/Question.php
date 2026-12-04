<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'question_id', 'version', 'topic_id', 'an_topic', 'region_id', 'region_display', 'region_asset',
    'cbme_order', 'region_order', 'category', 'question_type', 'difficulty', 'cognitive_level',
    'platform', 'language', 'stem', 'stem_vr', 'stem_mobile', 'option_a', 'option_b', 'option_c',
    'option_d', 'shuffle_options', 'correct_option', 'rationale_a', 'rationale_b', 'rationale_c',
    'rationale_d', 'key_point', 'target_zid', 'visible_zids', 'hide_all_other_structures',
    'highlight_style', 'camera_view', 'model_orientation', 'allow_rotate', 'viva_followup',
    'viva_answer', 'related_zids', 'sources', 'tracks', 'competency', 'sub_competency',
    'review_status', 'reviewer_comments', 'created_by', 'updated_by',
])]
class Question extends Model
{
    protected function casts(): array
    {
        return [
            'shuffle_options' => 'boolean',
            'hide_all_other_structures' => 'boolean',
            'allow_rotate' => 'boolean',
            'version' => 'integer',
            'cbme_order' => 'integer',
            'region_order' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function quizzes(): BelongsToMany
    {
        return $this->belongsToMany(Quiz::class, 'quiz_question')->withPivot('sort_order');
    }

    public function visibleZidList(): array
    {
        if (! $this->visible_zids) {
            return $this->target_zid ? [$this->target_zid] : [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[;,]/', $this->visible_zids) ?: [])));
    }

    public function optionsMap(): array
    {
        return [
            'A' => $this->option_a,
            'B' => $this->option_b,
            'C' => $this->option_c,
            'D' => $this->option_d,
        ];
    }

    public function rationaleFor(string $letter): ?string
    {
        return match (strtoupper($letter)) {
            'A' => $this->rationale_a,
            'B' => $this->rationale_b,
            'C' => $this->rationale_c,
            'D' => $this->rationale_d,
            default => null,
        };
    }
}
