<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Campaign extends Model
{
    public const STATUSES = [
        'draft' => 'Borrador',
        'active' => 'Activa',
        'completed' => 'Finalizada',
        'archived' => 'Archivada',
    ];

    protected $fillable = [
        'company_id', 'target_audience_id', 'communication_channel_id', 'name', 'objective',
        'key_message', 'start_date', 'end_date', 'status',
    ];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function targetAudience(): BelongsTo
    {
        return $this->belongsTo(TargetAudience::class);
    }

    public function communicationChannel(): BelongsTo
    {
        return $this->belongsTo(CommunicationChannel::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
