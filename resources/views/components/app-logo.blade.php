@props([
    'sidebar' => false,
])

{{-- Os ecrãs do starter kit usam os mesmos ficheiros oficiais, escolhendo a versão pelo tema. --}}
<a {{ $attributes->class(['flex items-center py-2', 'px-2' => $sidebar]) }} aria-label="Coolsis">
    <img src="{{ asset('images/brand/coolsis-logo.png') }}" alt="Coolsis" width="262" height="62" class="h-8 w-auto dark:hidden">
    <img src="{{ asset('images/brand/coolsis-logo-white.png') }}" alt="Coolsis" width="364" height="92" class="hidden h-8 w-auto dark:block">
</a>
