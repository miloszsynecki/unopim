{{-- The install's logo (Marka / Appearance), else the neutral default. The dark one shows in the dark theme; without it the light one stays. --}}
@props(['class' => 'h-10 w-auto'])

@php
    $logo = core()->getConfigData('general.design.admin_logo.logo_image');
    $dark = core()->getConfigData('general.design.admin_logo.dark_logo_image');
    $light = $logo ? Storage::url($logo) : unopim_asset('images/logo.svg');
    $dark = $dark ? Storage::url($dark) : ($logo ? null : unopim_asset('images/dark_logo.svg'));
@endphp

<img
    src="{{ $light }}"
    class="{{ $class }} {{ $dark ? 'dark:hidden' : '' }}"
    alt="{{ config('app.name') }}"
/>

@if ($dark)
    <img
        src="{{ $dark }}"
        class="{{ $class }} hidden dark:block"
        alt="{{ config('app.name') }}"
    />
@endif
