<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Company extends Model
{
    protected $fillable = [
        'user_id', 'business_name', 'tax_id', 'economic_sector', 'business_description',
        'value_proposition', 'location', 'website_url', 'is_synthetic', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_synthetic' => 'boolean', 'is_active' => 'boolean'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(User::class, 'company_id');
    }

    public function brandIdentity(): HasOne
    {
        return $this->hasOne(BrandIdentity::class);
    }

    public function targetAudiences(): HasMany
    {
        return $this->hasMany(TargetAudience::class);
    }

    public function catalogItems(): HasMany
    {
        return $this->hasMany(CatalogItem::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function contentRequests(): HasMany
    {
        return $this->hasMany(ContentRequest::class);
    }

    /**
     * Datos que faltan para poder generar contenido contextualizado.
     *
     * @return list<string>
     */
    public function missingForGeneration(): array
    {
        $missing = [];
        if (! $this->brandIdentity) {
            $missing[] = 'identidad de marca';
        }
        if (! $this->targetAudiences()->exists()) {
            $missing[] = 'al menos un público objetivo';
        }
        if (! $this->catalogItems()->where('is_active', true)->exists()) {
            $missing[] = 'al menos un producto o servicio activo';
        }

        return $missing;
    }
}
