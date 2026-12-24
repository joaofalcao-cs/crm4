<!DOCTYPE html>
{{-- Layout exclusivo do login: mantém os restantes ecrãs de autenticação no starter kit. --}}
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172d42">
    <title>{{ $title ?? 'Entrar' }} · Coolsis</title>
    @include('partials.favicons')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="auth-login-body">
    <main class="auth-login-shell">
        {{-- O painel apresenta a aplicação sem consultar ou expor dados antes da autenticação. --}}
        <section class="auth-login-story" aria-labelledby="login-story-title">
            <a href="{{ route('login') }}" class="auth-login-brand" aria-label="Coolsis · Iniciar sessão">
                {{-- A versão branca mantém as cores oficiais sobre o painel escuro. --}}
                <img class="auth-login-logo" src="{{ asset('images/brand/coolsis-logo-white.png') }}" alt="Coolsis" width="182" height="46">
                <span class="auth-login-brand-caption">GESTÃO EMPRESARIAL</span>
            </a>

            <div class="auth-login-story-copy">
                <span class="auth-login-eyebrow"><span></span> Menos dispersão. Mais clareza.</span>
                <h2 id="login-story-title">O seu negócio.<br>Tudo <em>no lugar.</em></h2>
                <p>Clientes, serviços e faturação.<br>Um só espaço para gerir o seu dia a dia.</p>
            </div>

            {{-- Ilustração em HTML e CSS; os cartões são decorativos e não representam indicadores reais. --}}
            <div class="auth-login-illustration" aria-hidden="true">
                <div class="auth-login-orbit"></div>
                <div class="auth-login-stack auth-login-stack-back">
                    <span class="auth-login-stack-icon"><x-management-icon name="document" /></span>
                    <div><strong>Faturação</strong><span>Preparar o próximo passo</span></div>
                    <span class="auth-login-stack-dot"></span>
                </div>
                <div class="auth-login-stack auth-login-stack-middle">
                    <span class="auth-login-stack-icon"><x-management-icon name="layers" /></span>
                    <div><strong>Serviços</strong><span>Cada detalhe organizado</span></div>
                    <span class="auth-login-stack-dot"></span>
                </div>
                <div class="auth-login-stack auth-login-stack-front">
                    <span class="auth-login-stack-icon"><x-management-icon name="users" /></span>
                    <div><strong>Clientes</strong><span>Tudo começa com uma ligação</span></div>
                    <span class="auth-login-stack-check">✓</span>
                </div>
            </div>

            <div class="auth-login-story-footer"><span class="auth-login-footer-line"></span> Organização que acompanha o seu negócio.</div>
        </section>

        <section class="auth-login-panel" aria-labelledby="login-heading">
            <a href="{{ route('login') }}" class="auth-login-brand auth-login-mobile-brand" aria-label="Coolsis · Iniciar sessão">
                <img class="auth-login-logo" src="{{ asset('images/brand/coolsis-logo.png') }}" alt="Coolsis" width="262" height="62">
            </a>
            <div class="auth-login-form-container">{{ $slot }}</div>
            <footer class="auth-login-panel-footer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2" /><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3" /></svg>
                Acesso reservado à equipa Coolsis.
            </footer>
        </section>
    </main>
    {{-- Flux e Livewire fornecem os controlos acessíveis e a autenticação por chave de acesso existente. --}}
    @fluxScripts
    @livewireScripts
</body>
</html>
