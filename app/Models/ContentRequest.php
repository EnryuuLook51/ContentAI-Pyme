<?php

namespace App\Models;

use App\Services\Ai\PromptBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ContentRequest extends Model
{
    public const STRATEGIES = [
        'baseline_generic' => 'Genérica (línea base)',
        'structured_template' => 'Plantilla estructurada',
        'contextualized_pyme' => 'Contextualizada con perfil PYME',
    ];

    public const STATUSES = [
        'pending' => 'Pendiente',
        'completed' => 'Completada',
        'failed' => 'Fallida',
    ];

    protected $fillable = [
        'company_id', 'user_id', 'content_type_id', 'catalog_item_id', 'campaign_id',
        'target_audience_id', 'communication_channel_id', 'experiment_case_code', 'prompt_strategy',
        'user_instruction', 'compiled_context_json', 'final_prompt_sent', 'llm_provider', 'llm_model',
        'temperature', 'response_time_ms', 'prompt_tokens', 'completion_tokens', 'status', 'error_message',
    ];

    protected function casts(): array
    {
        return ['compiled_context_json' => 'array', 'temperature' => 'decimal:2'];
    }

    /** Códigos de los casos del estudio (database/experimento/casos.json). */
    public static function studyCaseCodes(): array
    {
        return array_column(json_decode(file_get_contents(database_path('experimento/casos.json')), true)['casos'], 'codigo');
    }

    /** Solo el estudio: sus casos, generados con la versión actual del prompt. */
    public function scopeStudy(Builder $query): void
    {
        $query->whereIn('experiment_case_code', self::studyCaseCodes())
            ->where('compiled_context_json->prompt_version', PromptBuilder::VERSION);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contentType(): BelongsTo
    {
        return $this->belongsTo(ContentType::class);
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function targetAudience(): BelongsTo
    {
        return $this->belongsTo(TargetAudience::class);
    }

    public function communicationChannel(): BelongsTo
    {
        return $this->belongsTo(CommunicationChannel::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ContentVersion::class)->orderBy('version_number');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(ContentVersion::class)->latestOfMany('version_number');
    }

    public function strategyLabel(): string
    {
        return self::STRATEGIES[$this->prompt_strategy] ?? $this->prompt_strategy;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
