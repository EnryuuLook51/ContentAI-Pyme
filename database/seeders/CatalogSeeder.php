<?php

namespace Database\Seeders;

use App\Models\CommunicationChannel;
use App\Models\ContentType;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Datos maestros: mismos valores que los INSERT de BaseDatos/contenAI_bd.sql. */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['admin', 'Administrador', 'Gestión global de usuarios, roles, catálogos maestros, parámetros de IA y auditoría.'],
            ['pyme_manager', 'Gestor PYME', 'Administración del perfil digital de la empresa, productos, servicios, campañas y aprobación de contenido.'],
            ['content_creator', 'Creador de Contenido', 'Generación asistida por IA, edición y versionamiento de piezas comerciales.'],
            ['evaluator', 'Evaluador / Investigador', 'Evaluación comparativa entre prompts genéricos y contextualizados para el componente de investigación.'],
        ] as [$slug, $name, $description]) {
            Role::updateOrCreate(['slug' => $slug], compact('name', 'description'));
        }

        foreach ([
            ['instagram', 'Instagram (Feed / Reels Copy)', 2200, 'Gancho inicial en primera línea, beneficios en viñetas breves, llamado a la acción y 5 a 8 hashtags relevantes.'],
            ['facebook', 'Facebook Comercial', 1500, 'Tono conversacional y cercano, enfoque en beneficios prácticos, enlace o contacto directo por mensaje.'],
            ['linkedin', 'LinkedIn Corporativo / B2B', 3000, 'Tono profesional y consultivo, énfasis en propuesta de valor, eficiencia y resultados empresariales.'],
            ['whatsapp_business', 'WhatsApp Business / Difusión', 600, 'Mensaje breve, directo, personalizado, con oferta clara y respuesta rápida.'],
            ['email_marketing', 'Correo Comercial (Email)', 4000, 'Línea de asunto atractiva, saludo personalizado, problema, solución, propuesta de valor y CTA único.'],
            ['web_landing', 'Página Web / Landing Page', 5000, 'Estructura jerárquica con H1 persuasivo, subtítulo de propuesta de valor, bloques de beneficios, prueba social y CTA.'],
        ] as [$code, $name, $max, $rules]) {
            CommunicationChannel::updateOrCreate(['code' => $code], ['name' => $name, 'max_length_chars' => $max, 'formatting_guidelines' => $rules]);
        }

        foreach ([
            ['social_media_post', 'Publicaciones para redes sociales', 'Piezas dinámicas para redes sociales adaptadas al canal y público objetivo.', 'Título/Gancho + Cuerpo persuasivo + Llamado a la acción + Hashtags'],
            ['product_description', 'Descripciones de productos', 'Fichas comerciales orientadas a destacar características técnicas y beneficios del producto.', 'Nombre comercial + Resumen atractivo + Características + Beneficios clave + CTA'],
            ['service_description', 'Descripciones de servicios', 'Presentación detallada de servicios profesionales o técnicos ofrecidos por la PYME.', 'Título del servicio + Problema que resuelve + Alcance/Metodología + Beneficios + CTA'],
            ['ad_copy', 'Anuncios publicitarios', 'Textos cortos de alta conversión para pauta digital en buscadores o redes sociales.', 'Titular principal + Texto primario + Descripción corta + Botón CTA'],
            ['commercial_email', 'Correos comerciales', 'Secuencias o correos de prospección, promoción y fidelización de clientes.', 'Asunto + Preheader + Saludo + Cuerpo comercial + Cierre con CTA'],
            ['blog_article', 'Artículos', 'Contenido informativo o educativo de valor vinculado al giro de negocio de la PYME.', 'Título SEO + Introducción + Subtemas desarrollados + Conclusión + CTA comercial'],
            ['promotional_message', 'Mensajes promocionales', 'Textos breves para ofertas de temporada, descuentos o lanzamientos.', 'Encabezado de oferta + Beneficio/Descuento + Vigencia + Llamada a la acción'],
            ['website_copy', 'Textos para páginas web', 'Secciones institucionales (Quiénes somos, Propuesta de valor, Servicios) para el sitio web.', 'Encabezado de sección + Párrafo de propuesta de valor + Bloques secundarios'],
            ['landing_page', 'Landing pages', 'Estructura completa de página de aterrizaje enfocada en conversión de leads o ventas.', 'Hero Title + Subtítulo + Problema + Solución/Beneficios + Garantía + Formulario/CTA'],
            ['call_to_action', 'Llamados a la acción', 'Variaciones de cierres persuasivos (CTA) según etapa de compra y canal.', 'Lista de llamadas a la acción directas orientadas a clic, contacto o compra'],
            ['campaign_ideas', 'Ideas para campañas', 'Propuestas estratégicas de campañas comerciales alineadas a los productos/servicios de la PYME.', 'Concepto creativo + Objetivo + Público meta + Canales sugeridos + Piezas clave'],
        ] as [$slug, $name, $description, $structure]) {
            ContentType::updateOrCreate(['slug' => $slug], ['name' => $name, 'description' => $description, 'expected_structure' => $structure]);
        }
    }
}
