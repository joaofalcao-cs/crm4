<x-layouts::auth.login title="Entrar">
    {{-- A apresentação mantém o POST e os campos esperados pelo Fortify, incluindo erros e sessão persistente. --}}
    <div class="auth-login-intro">
        <span class="auth-login-kicker">O SEU ESPAÇO DE TRABALHO</span>
        <h1 id="login-heading">Bem-vindo de volta<span>.</span></h1>
        <p>Entre na sua conta para continuar.</p>
    </div>

    <x-auth-session-status class="auth-login-status" :status="session('status')" />

    <div class="auth-login-passkey">
        <x-passkey-verify label="Entrar com chave de acesso" loading-label="A autenticar…" separator="ou utilize o seu e-mail" />
    </div>

    {{-- O estado de envio é apenas visual; a autenticação e a limitação de tentativas continuam no servidor. --}}
    <form method="POST" action="{{ route('login.store') }}" class="auth-login-form"
          x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
        @csrf

        {{-- A mensagem genérica é apresentada em português; os erros específicos do Fortify são preservados. --}}
        <flux:input
            name="email"
            label="E-mail"
            :error:message="$errors->first('email') === __('auth.failed') ? 'O e-mail ou a palavra-passe não estão corretos.' : null"
            :value="old('email')"
            type="email"
            icon="envelope"
            required
            autofocus
            autocomplete="username"
            inputmode="email"
            autocapitalize="none"
            spellcheck="false"
            placeholder="nome@empresa.pt"
        />

        <flux:input
            name="password"
            label="Palavra-passe"
            type="password"
            required
            autocomplete="current-password"
            placeholder="A sua palavra-passe"
            viewable
        />

        <div class="auth-login-options">
            <flux:checkbox name="remember" label="Manter sessão iniciada" :checked="old('remember')" />
            @if (Route::has('password.request'))
                <a class="auth-login-recovery" href="{{ route('password.request') }}" wire:navigate>Esqueceu-se da palavra-passe?</a>
            @endif
        </div>

        <flux:button variant="primary" type="submit" icon:trailing="arrow-right" class="auth-login-submit" data-test="login-button" x-bind:disabled="submitting">
            <span x-show="!submitting">Entrar na minha conta</span>
            <span x-show="submitting" x-cloak role="status">A entrar…</span>
        </flux:button>
    </form>
</x-layouts::auth.login>
