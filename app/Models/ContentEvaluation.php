<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentEvaluation extends Model
{
    public const UTILITY = [
        'useful' => 'Útil',
        'partially_useful' => 'Parcialmente útil',
        'not_useful' => 'No útil',
    ];

    protected $fillable = [
        'content_version_id', 'evaluator_user_id', 'brand_alignment_score', 'audience_relevance_score',
        'commercial_clarity_score', 'cta_effectiveness_score', 'overall_score',
        'requires_manual_correction', 'perceived_utility', 'qualitative_feedback',
    ];

    protected function casts(): array
    {
        return ['requires_manual_correction' => 'boolean', 'overall_score' => 'decimal:2'];
    }

    public function contentVersion(): BelongsTo
    {
        return $this->belongsTo(ContentVersion::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_user_id');
    }
}
