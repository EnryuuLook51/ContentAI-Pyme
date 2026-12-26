<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CatalogSeeder::class,   // roles, canales y tipos de contenido (datos maestros)
            DemoSeeder::class,      // cuentas y empresas de demostración (datos sintéticos)
            PublicAccountSeeder::class, // cuenta de prueba pública, sin permisos de administrador
            StudySeeder::class,     // salidas reales de Gemini del estudio (database/experimento/generaciones.json)
        ]);
    }
}
