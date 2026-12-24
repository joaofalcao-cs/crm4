@props(['name'])
{{-- Ícones vetoriais locais: não dependem de pedidos externos nem de bibliotecas adicionais. --}}
<svg {{ $attributes->merge(['class' => 'management-icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('layers')
            <path d="m12 3 10 5-10 5L2 8l10-5Zm-10 9 10 5 10-5M2 16l10 5 10-5" />
            @break
        @case('users')
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.87M15 3.13a4 4 0 0 1 0 7.75" /><circle cx="9" cy="7" r="4" />
            @break
        @case('grid')
            <rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" /><rect x="3" y="14" width="7" height="7" rx="1" /><rect x="14" y="14" width="7" height="7" rx="1" />
            @break
        @case('server')
            <rect x="3" y="3" width="18" height="7" rx="2" /><rect x="3" y="14" width="18" height="7" rx="2" /><path d="M7 6.5h.01M7 17.5h.01" />
            @break
        @case('document')
            <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 4h6m-6 4h6m-6 4h4" />
            @break
        @case('wallet')
            <path d="M20 7H4V4h14v3m2 0v13H4V7m16 4h-6v5h6m-3-2.5h.01" />
            @break
        @case('bank')
            <path d="m3 8 9-5 9 5H3Zm0 13h18M5 11v7m5-7v7m4-7v7m5-7v7" />
            @break
        @case('settings')
            <circle cx="12" cy="12" r="3" /><path d="M9 3h6l1 3 3 1 2 5-2 5-3 1-1 3H9l-1-3-3-1-2-5 2-5 3-1 1-3Z" />
            @break
        @case('menu')
            <path d="M3 6h18M3 12h18M3 18h18" />
            @break
        @case('logout')
            <path d="M9 21H4V3h5m5 5 4 4-4 4m-6-4h14" />
            @break
        @case('search')
            <circle cx="10" cy="10" r="7" /><path d="m15 15 6 6" />
            @break
        @case('close')
            <path d="m6 6 12 12M6 18 18 6" />
            @break
    @endswitch
</svg>
