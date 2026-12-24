{{-- A mensagem confirma o resultado da operação sem revelar dados sensíveis. --}}
@if (session()->has('finance-message'))
    <div class="management-notice" role="status">
        {{ session('finance-message') }}
    </div>
@endif
