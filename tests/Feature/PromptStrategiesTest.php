<?php

namespace Tests\Feature;

use App\Models\ContentType;
use App\Services\Ai\GenerationInput;
use App\Services\Ai\PromptBuilder;
use Tests\TestCase;

class PromptStrategiesTest extends TestCase
{
    public function test_las_tres_estrategias_difieren_en_el_contexto_enviado(): void
    {
        [, $company, $audience, $item] = $this->managerWithCompany();
        $in = new GenerationInput($company->load('brandIdentity'), ContentType::first(), $item, $audience, null, null, 'Conseguir consultas');
        $b = new PromptBuilder();

        $base = $b->build('baseline_generic', $in);
        $struct = $b->build('structured_template', $in);
        $ctx = $b->build('contextualized_pyme', $in);

        $this->assertStringContainsString('Mantenimiento preventivo', $base->prompt);
        $this->assertStringNotContainsString('Estructura esperada', $base->prompt);

        $this->assertStringContainsString('Estructura esperada', $struct->prompt);
        $this->assertStringNotContainsString('TecnoBarrio', $struct->prompt);

        $this->assertStringContainsString('TecnoBarrio', $ctx->prompt);
        $this->assertStringContainsString('Pequeños negocios', $ctx->prompt);
        $this->assertStringContainsString('No prometer que nunca fallará', $ctx->prompt);
        $this->assertStringContainsString('No inventes precios', $ctx->systemInstruction);

        foreach ([$base, $struct, $ctx] as $p) {
            $this->assertStringContainsString('"titulo"', $p->systemInstruction);
        }
    }
}
