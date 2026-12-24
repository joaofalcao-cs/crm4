<!DOCTYPE html>
{{-- Estrutura comum da área de gestão; mantém a navegação utilizável em computador e telemóvel. --}}
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Clientes' }} · Coolsis</title>
    @include('partials.favicons')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="management-body">
<div class="management-shell" x-data="{ menuOpen: false, mobileMenu: window.matchMedia('(max-width: 900px)').matches }"
     @keydown.escape.window="menuOpen = false"
     @resize.window.debounce.150ms="mobileMenu = window.matchMedia('(max-width: 900px)').matches; if (!mobileMenu) menuOpen = false"
     x-on:livewire:navigating.window="menuOpen = false">
    {{-- O foco e a deslocação ficam retidos no menu móvel; o Alpine incluído no Livewire gere o regresso ao botão. --}}
    <button type="button" x-cloak x-show="menuOpen && mobileMenu" tabindex="-1" class="management-menu-overlay" @click="menuOpen = false" aria-label="Fechar menu"></button>
    <aside id="management-navigation" class="management-sidebar" :class="{ 'is-open': menuOpen }"
           :inert="mobileMenu && !menuOpen" :role="mobileMenu ? 'dialog' : null"
           :aria-modal="mobileMenu && menuOpen ? 'true' : null"
           x-trap.inert.noscroll="mobileMenu && menuOpen"
           @click="if ($event.target.closest('a')) menuOpen = false" aria-label="Menu principal">
        <button type="button" class="management-menu-close" @click="menuOpen = false" aria-label="Fechar menu"><x-management-icon name="close" /></button>
        <a href="{{ route('clients.index') }}" wire:navigate class="management-brand">
            {{-- O logótipo oficial branco é usado sobre a navegação azul-escura. --}}
            <img class="management-brand-logo" src="{{ asset('images/brand/coolsis-logo-white.png') }}" alt="Coolsis" width="182" height="46">
        </a>
        <nav class="management-nav">
            <p class="management-nav-heading">Operações</p>
            {{-- O destaque acompanha a rota atual em todas as páginas que partilham este menu. --}}
            <a href="{{ route('dashboard') }}" wire:navigate @class(['is-current' => request()->routeIs('dashboard')]) @if(request()->routeIs('dashboard')) aria-current="page" @endif><x-management-icon name="grid" /> Visão geral</a>
            <a href="{{ route('clients.index') }}" wire:navigate @class(['is-current' => request()->routeIs('clients.*')]) @if(request()->routeIs('clients.*')) aria-current="page" @endif><x-management-icon name="users" /> Clientes</a>
            <a href="{{ route('services.index') }}" wire:navigate @class(['is-current' => request()->routeIs('services.*')]) @if(request()->routeIs('services.*')) aria-current="page" @endif><x-management-icon name="layers" /> Serviços</a>
            <a href="{{ route('infrastructure.index') }}" wire:navigate @class(['is-current' => request()->routeIs('infrastructure.*')]) @if(request()->routeIs('infrastructure.*')) aria-current="page" @endif><x-management-icon name="server" /> Sites e servidores</a>
            @if (auth()->user()->canManageFinance())
            <p class="management-nav-heading">Financeiro</p>
            <a href="{{ route('billing.index') }}" wire:navigate @class(['is-current' => request()->routeIs('billing.*')]) @if(request()->routeIs('billing.*')) aria-current="page" @endif><x-management-icon name="document" /> Faturação</a>
            <a href="{{ route('accounts.index') }}" wire:navigate @class(['is-current' => request()->routeIs('accounts.*')]) @if(request()->routeIs('accounts.*')) aria-current="page" @endif><x-management-icon name="wallet" /> Conta corrente</a>
            <a href="{{ route('direct-debits.index') }}" wire:navigate @class(['is-current' => request()->routeIs('direct-debits.*')]) @if(request()->routeIs('direct-debits.*')) aria-current="page" @endif><x-management-icon name="bank" /> Débitos diretos</a>
            @endif
            @if (auth()->user()->isManagementAdministrator())
            <p class="management-nav-heading">Administração</p>
            <a href="{{ route('management.settings') }}" wire:navigate @class(['is-current' => request()->routeIs('management.settings')]) @if(request()->routeIs('management.settings')) aria-current="page" @endif><x-management-icon name="settings" /> Configurações</a>
            @endif
        </nav>

        <div class="management-account">
            <span class="management-account-name">{{ auth()->user()->name }}</span>
            <a href="{{ route('profile.edit') }}" wire:navigate>O meu perfil</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"><x-management-icon name="logout" /> Terminar sessão</button>
            </form>
        </div>
    </aside>
    <div class="management-workspace">
        <header class="management-topbar">
            <button type="button" class="management-menu-button" @click="menuOpen = !menuOpen" :aria-expanded="menuOpen" aria-controls="management-navigation" :aria-label="menuOpen ? 'Fechar menu' : 'Abrir menu'"><x-management-icon name="menu" /></button>
            {{-- A identificação da página usa a mesma origem que o destaque da navegação. --}}
            @php
                // A identificação do módulo mantém-se centralizada quando são acrescentados menus.
                $sectionTitle = match (true) {
                    request()->routeIs('dashboard') => 'Visão geral',
                    request()->routeIs('services.*') => 'Serviços',
                    request()->routeIs('billing.*') => 'Faturação',
                    request()->routeIs('accounts.*') => 'Conta corrente',
                    request()->routeIs('direct-debits.*') => 'Débitos diretos',
                    request()->routeIs('management.settings') => 'Configurações',
                    request()->routeIs('infrastructure.*') => 'Sites e servidores',
                    default => 'Clientes',
                };
            @endphp
            <span>Gestão / {{ $sectionTitle }}{{ request()->routeIs('clients.show', 'services.show', 'infrastructure.*.show') ? ' / Ficha' : '' }}</span>
            <span class="management-topbar-label">Coolsis · Gestão</span>
        </header>
        <main class="management-content" id="conteudo">{{ $slot }}</main>
    </div>
</div>
{{-- O Flux usa os componentes já instalados no starter kit, com o Livewire como única origem do Alpine. --}}
@fluxScripts
@livewireScripts
</body>
</html>
