<?php

namespace App\Services\Ai;

use RuntimeException;

/** Fallo del proveedor de IA. El mensaje es seguro para mostrarse y guardarse (no contiene claves). */
class LlmException extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $responseTimeMs = null)
    {
        parent::__construct($message);
    }
}
