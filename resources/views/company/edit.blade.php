@extends('layouts.app')
@section('title', 'Empresa y marca')
@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">@include('partials.icon', ['name' => 'store']) Mi negocio</span>
        <h1>Empresa y marca</h1>
        <p class="muted">Lo que escribas aquí es lo que la IA sabrá de tu negocio al crear publicaciones con la estrategia contextualizada.</p>
    </div>
</div>
<form method="POST" action="{{ route('company.update') }}" novalidate>
    @csrf @method('PUT')
    <div class="card form-section">
        <div class="section-title"><span class="section-ico">@include('partials.icon', ['name' => 'store'])</span><h2>Datos de la empresa</h2></div>
        <p class="section-desc">Quién eres, a qué te dedicas y qué te diferencia.</p>
        @if($company->is_synthetic)<div class="alert alert-info">Esta empresa está registrada como <strong>caso sintético</strong> (datos ficticios para pruebas).</div>@endif
        <div class="grid grid-2">
            @include('partials.field', ['name' => 'company.business_name', 'label' => 'Nombre comercial', 'value' => $company->business_name, 'required' => true])
            @include('partials.field', ['name' => 'company.economic_sector', 'label' => 'Actividad económica', 'value' => $company->economic_sector, 'required' => true, 'placeholder' => 'Ej. Mantenimiento de computadoras'])
        </div>
        @include('partials.field', ['name' => 'company.business_description', 'label' => 'Descripción del negocio', 'type' => 'textarea', 'value' => $company->business_description, 'required' => true])
        @include('partials.field', ['name' => 'company.value_proposition', 'label' => 'Propuesta de valor', 'type' => 'textarea', 'value' => $company->value_proposition, 'required' => true, 'hint' => 'Qué te diferencia de la competencia.'])
        <div class="grid grid-3">
            @include('partials.field', ['name' => 'company.location', 'label' => 'Ubicación', 'value' => $company->location, 'placeholder' => 'Chimbote, Áncash'])
            @include('partials.field', ['name' => 'company.tax_id', 'label' => 'RUC (opcional)', 'value' => $company->tax_id, 'max' => 11])
            @include('partials.field', ['name' => 'company.website_url', 'label' => 'Sitio web (opcional)', 'type' => 'url', 'value' => $company->website_url, 'placeholder' => 'https://'])
        </div>
    </div>
    <div class="card form-section">
        <div class="section-title"><span class="section-ico">@include('partials.icon', ['name' => 'megaphone'])</span><h2>Identidad de marca</h2></div>
        <p class="section-desc">Cómo suena tu marca y qué nunca debe decir. La IA respeta estas reglas en cada publicación.</p>
        <div class="grid grid-2">
            @include('partials.field', ['name' => 'brand.communication_tone', 'label' => 'Tono de comunicación', 'value' => $brand?->communication_tone, 'required' => true, 'placeholder' => 'Cercano y profesional'])
            @include('partials.field', ['name' => 'brand.writing_style', 'label' => 'Estilo de redacción', 'value' => $brand?->writing_style, 'required' => true, 'placeholder' => 'Claro, orientado a beneficios'])
        </div>
        @include('partials.field', ['name' => 'brand.brand_values', 'label' => 'Valores de marca', 'type' => 'textarea', 'rows' => 2, 'value' => $brand?->brand_values, 'required' => true])
        <div class="grid grid-2">
            @include('partials.field', ['name' => 'brand.key_terms', 'label' => 'Términos clave a priorizar', 'type' => 'textarea', 'rows' => 2, 'value' => $brand?->key_terms])
            @include('partials.field', ['name' => 'brand.restricted_terms', 'label' => 'Términos o promesas prohibidas', 'type' => 'textarea', 'rows' => 2, 'value' => $brand?->restricted_terms, 'hint' => 'La IA tiene instrucciones de no usarlos.'])
        </div>
        @include('partials.field', ['name' => 'brand.default_cta_style', 'label' => 'Estilo habitual de llamado a la acción', 'value' => $brand?->default_cta_style, 'placeholder' => 'Escríbenos por WhatsApp'])
    </div>
    <div class="actions save-bar">
        <span class="muted save-bar-note">Los cambios se aplican a las próximas publicaciones.</span>
        <button type="submit" class="btn" data-loading="Guardando…">Guardar cambios</button>
        <button type="submit" name="next" value="audiences" class="btn btn-outline">Guardar y continuar con públicos</button>
    </div>
</form>
@endsection
