<?php

namespace Tests\Unit;

use App\Services\ContentGenerationService;
use App\Services\TextDiff;
use PHPUnit\Framework\TestCase;

class PromptBuilderTest extends TestCase
{
    public function test_proporcion_de_edicion(): void
    {
        $this->assertSame(0.0, TextDiff::editRatio('Hola mundo', 'hola   mundo'));
        $this->assertSame(0.5, TextDiff::editRatio('uno dos', 'uno tres'));
        $this->assertSame(1.0, TextDiff::editRatio('a b', 'c d'));
    }

    public function test_lectura_de_la_salida_json_del_modelo(): void
    {
        $out = ContentGenerationService::parseOutput("```json\n{\"titulo\":\"T\",\"cuerpo\":\"C\",\"llamado_accion\":\"\",\"hashtags\":\"#a\"}\n```");
        $this->assertSame(['title' => 'T', 'body' => 'C', 'cta' => null, 'hashtags' => '#a'], $out);

        $raw = ContentGenerationService::parseOutput('texto plano');
        $this->assertSame('texto plano', $raw['body']);
        $this->assertNull($raw['title']);
    }
}
