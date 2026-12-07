<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandIdentity extends Model
{
    protected $fillable = [
        'company_id', 'communication_tone', 'writing_style', 'brand_values',
        'key_terms', 'restricted_terms', 'default_cta_style',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
