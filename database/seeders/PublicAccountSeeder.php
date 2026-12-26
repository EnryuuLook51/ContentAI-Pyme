<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Cuenta de prueba cuya contraseña SÍ es pública (aparece en el artículo). Es gestora de una empresa sintética
 * propia: no administra la plataforma ni puede ver o modificar los datos del estudio.
 * Su uso de la IA tiene un límite diario (config/app.php, public_account_daily_generations).
 */
class PublicAccountSeeder extends Seeder
{
    public const PASSWORD = 'Prueba2026!';

    public function run(): void
    {
        $user = User::firstOrCreate(['email' => User::PUBLIC_ACCOUNT_EMAIL], [
            'name' => 'Cuenta de prueba',
            'role_id' => Role::where('slug', User::MANAGER)->value('id'),
            'password' => self::PASSWORD,
            'is_active' => true,
        ]);

        // Cada despliegue restaura los datos de ejemplo que los visitantes hayan cambiado.
        $company = Company::updateOrCreate(['user_id' => $user->id], [
            'business_name' => 'Librería El Lápiz',
            'economic_sector' => 'Librería y útiles escolares',
            'business_description' => 'Librería de barrio que vende útiles escolares y ofrece impresiones a estudiantes y familias.',
            'value_proposition' => 'Atención cercana y listas escolares preparadas en el día.',
            'location' => 'Nuevo Chimbote, Áncash',
            'is_synthetic' => true,
        ]);
        $company->brandIdentity()->updateOrCreate(['company_id' => $company->id], [
            'communication_tone' => 'Amable y cercano',
            'writing_style' => 'Sencillo y directo',
            'brand_values' => 'Cercanía, orden y puntualidad',
            'key_terms' => 'tu lista lista',
            'restricted_terms' => 'No ofrecer descuentos ni prometer los precios más bajos',
            'default_cta_style' => 'Escríbenos por WhatsApp',
        ]);
        $families = $company->targetAudiences()->updateOrCreate(['segment_name' => 'Familias con escolares'], [
            'customer_type' => 'B2C',
            'demographic_profile' => 'Madres y padres con hijos en primaria o secundaria',
            'needs_and_pain_points' => 'Poco tiempo para reunir todos los útiles de la lista escolar',
            'buying_motivations' => 'Comodidad y rapidez',
        ]);
        $company->catalogItems()->updateOrCreate(['name' => 'Preparación de listas escolares'], [
            'target_audience_id' => $families->id, 'item_type' => 'service', 'category' => 'Campaña escolar',
            'description' => 'Reunimos los útiles de la lista del colegio para que la familia solo pase a recogerlos.',
            'features' => 'Recepción de la lista por WhatsApp, revisión de útiles y entrega en bolsa rotulada.',
            'benefits' => 'Ahorra tiempo y evita olvidar útiles.',
            'is_active' => true,
        ]);
    }
}
