<?php

namespace App\Services\Ai;

interface LanguageModelClient
{
    /** Nombre del proveedor que se guarda en content_requests.llm_provider. */
    public function provider(): string;

    /** Modelo configurado que se guarda en content_requests.llm_model. */
    public function model(): string;

    /**
     * Envía el prompt al modelo y devuelve el texto generado.
     *
     * @param  array<string, mixed>|null  $jsonSchema  esquema JSON que debe respetar la respuesta
     *
     * @throws LlmException
     */
    public function generate(?string $systemInstruction, string $prompt, float $temperature, ?array $jsonSchema = null): LlmResponse;
}
