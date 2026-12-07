<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TargetAudience extends Model
{
    public const CUSTOMER_TYPES = [
        'B2C' => 'B2C (consumidor final)',
        'B2B' => 'B2B (otras empresas)',
        'B2G' => 'B2G (sector público)',
        'MIXED' => 'Mixto',
    ];

    protected $fillable = [
        'company_id', 'segment_name', 'customer_type', 'demographic_profile',
        'needs_and_pain_points', 'buying_motivations',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function catalogItems(): HasMany
    {
        return $this->hasMany(CatalogItem::class);
    }
}
