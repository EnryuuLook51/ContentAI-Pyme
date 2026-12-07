{{-- Etiqueta de canal con su ícono. Recibe $channel (CommunicationChannel o null). --}}
@php($k = $channel?->kind() ?? 'none')
@php($ini = ['facebook' => 'f', 'instagram' => 'IG', 'whatsapp' => 'W', 'linkedin' => 'in', 'email' => '@', 'web' => 'www', 'none' => '·'][$k])
<span class="chan" title="{{ $channel?->name ?? 'Sin canal específico' }}"><span class="chan-ico ch-{{ $k }}">{{ $ini }}</span>{{ $channel?->shortName() ?? 'Sin canal' }}</span>
