<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ADMIN = 'admin';
    public const MANAGER = 'pyme_manager';
    public const CREATOR = 'content_creator';
    public const EVALUATOR = 'evaluator';

    protected $fillable = ['role_id', 'company_id', 'name', 'email', 'password', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** Empresa que el usuario administra como gestor PYME (companies.user_id). */
    public function ownedCompany(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    /** Empresa a la que pertenece como colaborador (users.company_id). */
    public function memberCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function contentRequests(): HasMany
    {
        return $this->hasMany(ContentRequest::class);
    }

    public function hasRole(string ...$slugs): bool
    {
        return in_array($this->role?->slug, $slugs, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ADMIN);
    }

    /**
     * Empresa en la que trabaja el usuario autenticado. Todas las consultas del
     * negocio se filtran por esta empresa; nunca por un id enviado desde el cliente.
     */
    public function currentCompany(): ?Company
    {
        return match ($this->role?->slug) {
            self::MANAGER => $this->ownedCompany,
            self::CREATOR => $this->memberCompany,
            default => null,
        };
    }
}
