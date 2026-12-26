<?php

namespace App\Models;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogItem extends Model
{
    public const TYPES = ['product' => 'Producto', 'service' => 'Servicio'];

    protected $fillable = [
        'company_id', 'target_audience_id', 'item_type', 'name', 'category', 'description',
        'features', 'benefits', 'restricted_terms', 'price_reference', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function targetAudience(): BelongsTo
    {
        return $this->belongsTo(TargetAudience::class);
    }

    public function contentRequests(): HasMany
    {
        return $this->hasMany(ContentRequest::class);
    }

    /**
     * Regla de negocio: si el registro ya se usó para generar contenido, no se elimina
     * (se perdería la trazabilidad del experimento); se desactiva. Devuelve true si se eliminó.
     */
    public function deleteOrDeactivate(AuditLogger $audit): bool
    {
        if ($this->contentRequests()->exists()) {
            $this->update(['is_active' => false]);
            $audit->record('DEACTIVATE_CATALOG_ITEM', $this);

            return false;
        }

        $audit->record('DELETE_CATALOG_ITEM', $this, details: ['name' => $this->name]);
        $this->delete();

        return true;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->item_type] ?? $this->item_type;
    }
}
