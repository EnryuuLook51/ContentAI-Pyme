<?php

namespace Database\Seeders;

use App\Models\CommunicationChannel;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Cuentas y empresas de demostración. Todas las empresas son CASOS SINTÉTICOS (is_synthetic = 1):
 * datos ficticios para pruebas, que no deben presentarse como observaciones reales.
 *
 * Contraseña: DEMO_PASSWORD si está definida; en local, Demo2026!. El seeder se ejecuta en cada despliegue,
 * así que nunca repone la contraseña, el rol ni el estado de una cuenta que ya existe. La única excepción:
 * en un despliegue público con DEMO_PASSWORD, reemplaza la contraseña pública si alguna cuenta aún la conserva.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo2026!';

    public function run(): void
    {
        $role = fn (string $slug) => Role::where('slug', $slug)->value('id');
        $user = fn (string $email, string $name, string $slug, ?int $companyId = null) => $this->account(
            $email,
            ['name' => $name, 'role_id' => $role($slug), 'company_id' => $companyId, 'is_active' => true],
        );

        $user('admin@contentai-pyme.local', 'Administrador ContentAI', User::ADMIN);
        $tecnoOwner = $user('demo@contentai-pyme.local', 'Gestor TecnoBarrio', User::MANAGER);
        $agroOwner = $user('agro@contentai-pyme.local', 'Gestora AgroVerde', User::MANAGER);
        $user('evaluador@contentai-pyme.local', 'Evaluador del estudio', User::EVALUATOR);

        // --- Caso sintético 1: servicios de TI ---
        $tecno = Company::updateOrCreate(['user_id' => $tecnoOwner->id], [
            'business_name' => 'TecnoBarrio',
            'economic_sector' => 'Mantenimiento de computadoras',
            'business_description' => 'Negocio de soporte técnico que ofrece mantenimiento preventivo y correctivo de computadoras a pequeños comercios y hogares de la zona.',
            'value_proposition' => 'Atención en el mismo día, visita al local del cliente y explicación clara del trabajo realizado.',
            'location' => 'Chimbote, Áncash',
            'is_synthetic' => true,
        ]);
        $tecno->brandIdentity()->updateOrCreate(['company_id' => $tecno->id], [
            'communication_tone' => 'Cercano y profesional',
            'writing_style' => 'Claro y educativo, orientado a beneficios',
            'brand_values' => 'Confianza, puntualidad y transparencia',
            'key_terms' => 'mantenimiento preventivo, tu equipo al día',
            'restricted_terms' => 'No prometer que el equipo nunca fallará; no ofrecer garantías ni descuentos',
            'default_cta_style' => 'Escríbenos por WhatsApp',
        ]);
        $negocios = $tecno->targetAudiences()->updateOrCreate(['segment_name' => 'Pequeños negocios de la zona'], [
            'customer_type' => 'B2B',
            'demographic_profile' => 'Bodegas, librerías y cabinas de Chimbote con 1 a 5 computadoras',
            'needs_and_pain_points' => 'Fallas por acumulación de polvo, equipos lentos y ventas perdidas cuando la computadora se detiene',
            'buying_motivations' => 'Rapidez de atención y precio accesible',
        ]);
        $hogares = $tecno->targetAudiences()->updateOrCreate(['segment_name' => 'Hogares con estudiantes'], [
            'customer_type' => 'B2C',
            'demographic_profile' => 'Familias con hijos en colegio o universidad',
            'needs_and_pain_points' => 'Computadoras lentas para tareas y clases virtuales',
            'buying_motivations' => 'Confianza y explicación clara del servicio',
        ]);
        $tecno->catalogItems()->updateOrCreate(['name' => 'Mantenimiento preventivo de computadoras'], [
            'target_audience_id' => $negocios->id, 'item_type' => 'service', 'category' => 'Mantenimiento',
            'description' => 'Limpieza interna y revisión básica del equipo en el local del cliente.',
            'features' => 'Limpieza de polvo, cambio de pasta térmica, revisión de ventiladores y del disco.',
            'benefits' => 'Ayuda a prevenir fallas por acumulación de polvo.',
            'restricted_terms' => 'No garantizar que el equipo no volverá a fallar',
            'price_reference' => null,
        ]);
        $tecno->catalogItems()->updateOrCreate(['name' => 'Formateo e instalación de programas'], [
            'target_audience_id' => $hogares->id, 'item_type' => 'service', 'category' => 'Software',
            'description' => 'Reinstalación del sistema operativo y de los programas de uso diario.',
            'features' => 'Respaldo de archivos, instalación del sistema, ofimática y antivirus.',
            'benefits' => 'Equipo más rápido para estudiar y trabajar.',
            'price_reference' => 'Desde S/ 50 (referencial)',
        ]);
        $tecno->campaigns()->updateOrCreate(['name' => 'Equipos al día - Diciembre'], [
            'target_audience_id' => $negocios->id, 'communication_channel_id' => CommunicationChannel::where('code', 'facebook')->value('id'),
            'objective' => 'Conseguir consultas sobre el servicio de mantenimiento',
            'key_message' => 'Un mantenimiento a tiempo evita perder ventas por una computadora detenida.',
            'start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'status' => 'active',
        ]);
        $user('creador@contentai-pyme.local', 'Creadora de contenido TecnoBarrio', User::CREATOR, $tecno->id);

        // --- Caso sintético 2: agroindustria ---
        $agro = Company::updateOrCreate(['user_id' => $agroOwner->id], [
            'business_name' => 'AgroVerde Santa',
            'economic_sector' => 'Agroindustria - insumos agrícolas',
            'business_description' => 'Distribuidora de fertilizantes orgánicos y asesoría técnica para pequeños productores del valle del Santa.',
            'value_proposition' => 'Insumos orgánicos con asesoría de campo incluida y entrega en chacra.',
            'location' => 'Valle del Santa, Áncash',
            'is_synthetic' => true,
        ]);
        $agro->brandIdentity()->updateOrCreate(['company_id' => $agro->id], [
            'communication_tone' => 'Técnico y confiable',
            'writing_style' => 'Directo, con datos prácticos para el agricultor',
            'brand_values' => 'Sostenibilidad, cercanía con el productor y resultados en campo',
            'key_terms' => 'abono orgánico, suelo sano, asesoría en chacra',
            'restricted_terms' => 'No prometer porcentajes de aumento de cosecha; no afirmar que reemplaza todo fertilizante químico',
            'default_cta_style' => 'Llama o escribe para agendar una visita técnica',
        ]);
        $productores = $agro->targetAudiences()->updateOrCreate(['segment_name' => 'Pequeños productores agrícolas'], [
            'customer_type' => 'B2C',
            'demographic_profile' => 'Agricultores de 1 a 10 hectáreas en el valle del Santa (espárrago, maíz, palta)',
            'needs_and_pain_points' => 'Suelos desgastados, costo alto de fertilizantes y poca asistencia técnica',
            'buying_motivations' => 'Resultados visibles en campo, precio y acompañamiento técnico',
        ]);
        $agro->catalogItems()->updateOrCreate(['name' => 'Fertilizante orgánico foliar'], [
            'target_audience_id' => $productores->id, 'item_type' => 'product', 'category' => 'Fertilizantes',
            'description' => 'Fertilizante líquido de origen orgánico para aplicación foliar.',
            'features' => 'Presentación de 1 L y 20 L; a base de extractos vegetales y aminoácidos.',
            'benefits' => 'Complementa la nutrición del cultivo y favorece un suelo más sano.',
            'restricted_terms' => 'No indicar dosis sin asesoría técnica',
            'price_reference' => null,
        ]);
        $agro->catalogItems()->updateOrCreate(['name' => 'Asesoría técnica en chacra'], [
            'target_audience_id' => $productores->id, 'item_type' => 'service', 'category' => 'Asesoría',
            'description' => 'Visita de un técnico agrónomo para evaluar el suelo y el plan de fertilización.',
            'features' => 'Diagnóstico visual del cultivo, toma de muestra de suelo y recomendaciones escritas.',
            'benefits' => 'Decisiones de fertilización mejor informadas.',
        ]);
    }

    private function account(string $email, array $attributes): User
    {
        $public = (bool) config('app.public_deployment');
        $configured = config('app.demo_password');
        if ($public && $configured === self::PASSWORD) {
            $configured = null; // la contraseña publicada en el README no sirve en un despliegue público
        }

        $user = User::where('email', $email)->first();
        if ($user === null) {
            if ($public && blank($configured)) {
                $this->command?->warn("{$email}: creada con una contraseña aleatoria. Define DEMO_PASSWORD antes del primer despliegue para conocerla.");
            }

            return User::create(['email' => $email, ...$attributes, 'password' => $configured ?: ($public ? Str::random(40) : self::PASSWORD)]);
        }

        if ($public && Hash::check(self::PASSWORD, $user->password)) {
            if (filled($configured)) {
                $user->update(['password' => $configured]);
            } else {
                $this->command?->warn("{$email}: todavía usa la contraseña pública del README. Define DEMO_PASSWORD y vuelve a desplegar.");
            }
        }

        return $user;
    }
}
