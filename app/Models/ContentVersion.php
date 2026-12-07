<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentVersion extends Model
{
    public const REVIEW_STATUSES = [
        'generated' => 'Generado',
        'under_review' => 'En revisión',
        'modified' => 'Modificado',
        'approved' => 'Aprobado',
        'discarded' => 'Descartado',
    ];

    public const ORIGINS = [
        'ai_generated' => 'Generada por IA',
        'user_edited' => 'Editada por el usuario',
        'simulated' => 'Simulada',
    ];

    protected $fillable = [
        'content_request_id', 'version_number', 'origin', 'generated_title', 'content_body',
        'call_to_action', 'hashtags_or_keywords', 'review_status', 'edit_distance_ratio',
        'reviewed_by', 'review_notes', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime', 'edit_distance_ratio' => 'decimal:4'];
    }

    public function contentRequest(): BelongsTo
    {
        return $this->belongsTo(ContentRequest::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(ContentEvaluation::class);
    }

    public function reviewLabel(): string
    {
        return self::REVIEW_STATUSES[$this->review_status] ?? $this->review_status;
    }

    public function originLabel(): string
    {
        return self::ORIGINS[$this->origin] ?? $this->origin;
    }

    /** Texto completo listo para copiar: título, cuerpo, CTA y etiquetas. */
    public function fullText(): string
    {
        return trim(implode("\n\n", array_filter([
            $this->generated_title,
            $this->content_body,
            $this->call_to_action,
            $this->hashtags_or_keywords,
        ])));
    }
}
