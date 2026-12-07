<?php

namespace App\Services\Ai;

/** Respuesta normalizada de un proveedor de modelo de lenguaje. */
final class LlmResponse
{
    public function __construct(
        public readonly string $text,
        public readonly string $model,
        public readonly int $responseTimeMs,
        public readonly ?int $promptTokens,
        public readonly ?int $completionTokens,
        public readonly ?string $finishReason,
    ) {}
}
