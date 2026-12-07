<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunicationChannel extends Model
{
    protected $fillable = ['code', 'name', 'max_length_chars', 'formatting_guidelines'];

    /** Tipo de vista previa en la interfaz (solo presentación): facebook, instagram, whatsapp, linkedin, email o web. */
    public static function kindOf(?string $name): string
    {
        $n = mb_strtolower((string) $name);
        foreach (['instagram', 'facebook', 'whatsapp', 'linkedin'] as $k) {
            if (str_contains($n, $k)) {
                return $k;
            }
        }
        if (str_contains($n, 'correo') || str_contains($n, 'email')) {
            return 'email';
        }

        return $n === '' ? 'none' : 'web';
    }

    public function kind(): string
    {
        return self::kindOf($this->name);
    }

    /** Nombre corto del canal para etiquetas. */
    public function shortName(): string
    {
        return [
            'facebook' => 'Facebook', 'instagram' => 'Instagram', 'whatsapp' => 'WhatsApp',
            'linkedin' => 'LinkedIn', 'email' => 'Correo', 'web' => 'Página web',
        ][$this->kind()] ?? $this->name;
    }
}
