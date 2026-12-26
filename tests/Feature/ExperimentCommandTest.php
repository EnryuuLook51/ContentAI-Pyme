<?php

namespace Tests\Feature;

use App\Models\ContentRequest;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExperimentCommandTest extends TestCase
{
    public function test_el_comando_genera_un_caso_con_las_tres_estrategias_y_exporta(): void
    {
        $this->seed(DemoSeeder::class);
        $this->fakeGemini();

        $this->artisan('contentai:experimento', ['caso' => 'CASO-01', '--pausa' => 0])->assertExitCode(0);
        $this->assertSame(3, ContentRequest::where('experiment_case_code', 'CASO-01')->where('status', 'completed')->count());
        Http::assertSentCount(3);

        // Repetirlo no vuelve a llamar a la API
        $this->artisan('contentai:experimento', ['caso' => 'CASO-01', '--pausa' => 0])->assertExitCode(0);
        Http::assertSentCount(3);

        // Todos los casos del archivo existen en los datos de demostración
        $this->artisan('contentai:experimento', ['--pausa' => 0])->assertExitCode(0);
        $this->assertSame(36, ContentRequest::where('status', 'completed')->count());

        $this->artisan('contentai:exportar')->assertExitCode(0);
        $this->assertFileExists(storage_path('app/experimento/generaciones.csv'));
    }

    public function test_las_salidas_de_un_prompt_anterior_se_regeneran_y_no_se_exportan(): void
    {
        $this->seed(DemoSeeder::class);
        $this->fakeGemini();

        $this->artisan('contentai:experimento', ['caso' => 'CASO-01', '--pausa' => 0])->assertExitCode(0);
        ContentRequest::all()->each(fn ($r) => $r->update(['compiled_context_json' => [...$r->compiled_context_json, 'prompt_version' => 'prompts-v1']]));

        $this->artisan('contentai:experimento', ['caso' => 'CASO-01', '--pausa' => 0])->assertExitCode(0);
        Http::assertSentCount(6);

        $this->artisan('contentai:exportar')->expectsOutputToContain('Exportadas 3 generaciones')->assertExitCode(0);
        $this->artisan('contentai:exportar', ['--todas' => true])->expectsOutputToContain('Exportadas 6 generaciones')->assertExitCode(0);
    }
}
