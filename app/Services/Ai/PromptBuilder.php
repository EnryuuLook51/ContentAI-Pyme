<?php

namespace App\Services\Ai;

use InvalidArgumentException;

/**
 * Construye el prompt según la estrategia del estudio:
 *  - baseline_generic:     pedido mínimo, sin datos de la empresa (línea base).
 *  - structured_template:  plantilla con rol, reglas, estructura esperada y canal, sin perfil de la empresa.
 *  - contextualized_pyme:  plantilla estructurada + perfil de la PYME (empresa, marca, público, producto y campaña).
 * Las tres estrategias piden la misma salida JSON para poder comparar y guardar los resultados.
 *
 * v2: el tono y el estilo van en una sección de indicaciones que no debe copiarse en el texto,
 * y se fija el formato de los hashtags (la v1 filtraba frases del prompt y devolvía etiquetas sin «#»).
 */
class PromptBuilder
{
    public const VERSION = 'prompts-v2';

    private const OUTPUT_RULE = 'Devuelve únicamente un objeto JSON con los campos "titulo", "cuerpo", "llamado_accion" y "hashtags". En "hashtags" cada etiqueta empieza con «#», une sus palabras sin espacios ni guiones bajos (por ejemplo, #NegocioLocal) y se separa de la siguiente con un espacio; usa una cadena vacía si no corresponden.';

    private const WRITING_SECTION = 'Indicaciones de redacción (aplícalas, no las menciones)';

    /** Esquema JSON de la respuesta (generationConfig.responseJsonSchema). */
    public static function responseSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'titulo' => ['type' => 'string', 'description' => 'Título, gancho o asunto del contenido'],
                'cuerpo' => ['type' => 'string', 'description' => 'Texto principal del contenido'],
                'llamado_accion' => ['type' => 'string', 'description' => 'Llamado a la acción final'],
                'hashtags' => ['type' => 'string', 'description' => 'Etiquetas que empiezan con #, sin guiones bajos y separadas por espacios; cadena vacía si no corresponden'],
            ],
            'required' => ['titulo', 'cuerpo', 'llamado_accion', 'hashtags'],
        ];
    }

    public function build(string $strategy, GenerationInput $in): BuiltPrompt
    {
        return match ($strategy) {
            'baseline_generic' => $this->baseline($in),
            'structured_template' => $this->structured($in),
            'contextualized_pyme' => $this->contextualized($in),
            default => throw new InvalidArgumentException("Estrategia desconocida: {$strategy}"),
        };
    }

    private function baseline(GenerationInput $in): BuiltPrompt
    {
        $type = mb_strtolower($in->contentType->name);
        $prompt = "Escribe {$type} para promocionar «{$in->catalogItem->name}». {$this->sentence($in->instruction)}";

        return new BuiltPrompt('baseline_generic', 'Responde en español. '.self::OUTPUT_RULE, $prompt, [
            'prompt_version' => self::VERSION,
            'content_type' => $in->contentType->name,
            'catalog_item' => ['name' => $in->catalogItem->name],
            'instruction' => $in->instruction,
        ]);
    }

    private function structured(GenerationInput $in): BuiltPrompt
    {
        $sections = $this->taskSections($in);
        $sections[] = $this->section('Producto o servicio', ['Nombre' => $in->catalogItem->name]);
        $sections[] = $this->section(self::WRITING_SECTION, ['Tono' => 'Profesional y cercano']);

        return new BuiltPrompt('structured_template', $this->systemRules(false), implode("\n\n", $sections), [
            'prompt_version' => self::VERSION,
            'content_type' => ['name' => $in->contentType->name, 'expected_structure' => $in->contentType->expected_structure],
            'channel' => $this->channelData($in),
            'catalog_item' => ['name' => $in->catalogItem->name],
            'tone' => 'Profesional y cercano',
            'instruction' => $in->instruction,
        ]);
    }

    private function contextualized(GenerationInput $in): BuiltPrompt
    {
        $c = $in->company;
        $b = $c->brandIdentity;
        $p = $in->catalogItem;
        $a = $in->audience;
        $k = $in->campaign;

        $company = [
            'Nombre' => $c->business_name,
            'Actividad económica' => $c->economic_sector,
            'Descripción del negocio' => $c->business_description,
            'Propuesta de valor' => $c->value_proposition,
            'Ubicación' => $c->location,
            'Sitio web' => $c->website_url,
        ];
        $writing = $b ? [
            'Tono de comunicación' => $b->communication_tone,
            'Estilo de redacción' => $b->writing_style,
            'Términos o promesas prohibidas' => $b->restricted_terms,
        ] : [];
        $brand = $b ? [
            'Valores de marca' => $b->brand_values,
            'Términos clave a priorizar' => $b->key_terms,
            'Estilo habitual de llamado a la acción' => $b->default_cta_style,
        ] : [];
        $audience = $a ? [
            'Segmento' => $a->segment_name,
            'Tipo de cliente' => $a->customer_type,
            'Perfil' => $a->demographic_profile,
            'Necesidades y problemas' => $a->needs_and_pain_points,
            'Motivaciones de compra' => $a->buying_motivations,
        ] : [];
        $product = [
            'Tipo' => $p->typeLabel(),
            'Nombre' => $p->name,
            'Categoría' => $p->category,
            'Descripción' => $p->description,
            'Características o alcance' => $p->features,
            'Beneficios' => $p->benefits,
            'Afirmaciones que deben evitarse' => $p->restricted_terms,
            'Precio referencial' => $p->price_reference,
        ];
        $campaign = $k ? [
            'Campaña' => $k->name,
            'Objetivo de la campaña' => $k->objective,
            'Mensaje clave' => $k->key_message,
            'Vigencia' => trim(($k->start_date?->format('d/m/Y') ?? '').' – '.($k->end_date?->format('d/m/Y') ?? ''), ' –'),
        ] : [];

        $sections = $this->taskSections($in);
        $sections[] = $this->section('Empresa', $company);
        if ($brand) {
            $sections[] = $this->section('Identidad de marca', $brand);
        }
        if ($audience) {
            $sections[] = $this->section('Público objetivo', $audience);
        }
        $sections[] = $this->section('Producto o servicio', $product);
        if ($campaign) {
            $sections[] = $this->section('Campaña asociada', $campaign);
        }
        if ($writing) {
            $sections[] = $this->section(self::WRITING_SECTION, $writing);
        }

        return new BuiltPrompt('contextualized_pyme', $this->systemRules(true), implode("\n\n", $sections), [
            'prompt_version' => self::VERSION,
            'content_type' => ['name' => $in->contentType->name, 'expected_structure' => $in->contentType->expected_structure],
            'channel' => $this->channelData($in),
            'company' => array_filter($company, fn ($v) => filled($v)),
            'brand' => array_filter([...$writing, ...$brand], fn ($v) => filled($v)),
            'audience' => array_filter($audience, fn ($v) => filled($v)),
            'catalog_item' => array_filter($product, fn ($v) => filled($v)),
            'campaign' => array_filter($campaign, fn ($v) => filled($v)),
            'instruction' => $in->instruction,
        ]);
    }

    private function systemRules(bool $withContext): string
    {
        $rules = [
            'Eres un redactor publicitario que escribe contenido comercial para pequeñas y medianas empresas peruanas.',
            'Escribe en español claro y natural.',
            'Sigue la estructura esperada del tipo de contenido y las reglas del canal indicado.',
            'Las indicaciones de redacción, la estructura esperada y las reglas del canal son instrucciones para ti: aplícalas sin copiarlas, nombrarlas ni describirlas en el contenido.',
            'No inventes precios, descuentos, promociones, garantías, cifras ni testimonios.',
        ];
        if ($withContext) {
            $rules[] = 'Usa únicamente los datos del contexto proporcionado; si un dato no figura, no lo supongas.';
            $rules[] = 'Respeta el tono y el estilo de la marca, y nunca uses los términos o promesas prohibidas.';
            $rules[] = 'Menciona el precio solo si aparece como «Precio referencial».';
        }
        $rules[] = self::OUTPUT_RULE;

        return implode("\n", array_map(fn ($r) => '- '.$r, $rules));
    }

    /** @return list<string> */
    private function taskSections(GenerationInput $in): array
    {
        $sections = [
            $this->section('Tarea', [
                'Tipo de contenido' => $in->contentType->name,
                'Descripción' => $in->contentType->description,
                'Estructura esperada' => $in->contentType->expected_structure,
                'Objetivo o instrucción del usuario' => $in->instruction,
            ]),
        ];
        if ($in->channel) {
            $sections[] = $this->section('Canal de publicación', [
                'Canal' => $in->channel->name,
                'Longitud máxima sugerida' => $in->channel->max_length_chars ? $in->channel->max_length_chars.' caracteres' : null,
                'Reglas de formato' => $in->channel->formatting_guidelines,
            ]);
        }

        return $sections;
    }

    private function channelData(GenerationInput $in): ?array
    {
        return $in->channel ? [
            'name' => $in->channel->name,
            'max_length_chars' => $in->channel->max_length_chars,
            'formatting_guidelines' => $in->channel->formatting_guidelines,
        ] : null;
    }

    /** @param array<string, string|null> $fields */
    private function section(string $title, array $fields): string
    {
        $lines = ['## '.$title];
        foreach ($fields as $label => $value) {
            if (filled($value)) {
                $lines[] = "- {$label}: ".trim((string) $value);
            }
        }

        return implode("\n", $lines);
    }

    private function sentence(string $text): string
    {
        $text = trim($text);

        return $text === '' || preg_match('/[.!?]$/u', $text) ? $text : $text.'.';
    }
}
