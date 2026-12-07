{{-- Logo del primer avance (prototipo-avance-1/frontend/src/assets/logo.svg). --}}
<svg class="{{ $class ?? 'brand-logo' }}" viewBox="0 0 120 116" fill="none" aria-hidden="true">
    <g fill="{{ $color ?? '#1D4ED8' }}">
        <rect x="21" y="40" width="4" height="70" transform="rotate(25 23 75)"/>
        <rect x="58" y="8" width="4" height="108" transform="rotate(25 60 62)"/>
        <rect x="58" y="8" width="4" height="108" transform="rotate(-25 60 62)"/>
        <rect x="95" y="40" width="4" height="70" transform="rotate(-25 97 75)"/>
    </g>
    <rect x="50" y="83" width="20" height="20" fill="{{ $accent ?? '#1E40AF' }}" transform="rotate(45 60 93)"/>
</svg>
