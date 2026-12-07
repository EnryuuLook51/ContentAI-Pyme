<?php

namespace App\Services\Ai;

final class BuiltPrompt
{
    /**
     * @param  array<string, mixed>  $context  snapshot del contexto inyectado (compiled_context_json)
     */
    public function __construct(
        public readonly string $strategy,
        public readonly ?string $systemInstruction,
        public readonly string $prompt,
        public readonly array $context,
    ) {}

    /** Texto completo que se guarda en content_requests.final_prompt_sent. */
    public function asStoredText(): string
    {
        return "[INSTRUCCIÓN DE SISTEMA]\n".($this->systemInstruction ?? '(ninguna)')."\n\n[MENSAJE]\n".$this->prompt;
    }
}
