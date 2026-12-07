<?php

namespace App\Services\Ai;

use App\Models\Campaign;
use App\Models\CatalogItem;
use App\Models\CommunicationChannel;
use App\Models\Company;
use App\Models\ContentType;
use App\Models\TargetAudience;

/** Datos ya autorizados (todos pertenecen a la empresa del usuario) para construir un prompt. */
final class GenerationInput
{
    public function __construct(
        public readonly Company $company,
        public readonly ContentType $contentType,
        public readonly CatalogItem $catalogItem,
        public readonly ?TargetAudience $audience,
        public readonly ?CommunicationChannel $channel,
        public readonly ?Campaign $campaign,
        public readonly string $instruction,
    ) {}
}
