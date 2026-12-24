{{-- Paginação em português: limita o número de registos sem depender das traduções do projeto inicial. --}}
@if ($paginator->hasPages())
    <nav class="management-pagination-controls" aria-label="Paginação de {{ $entityLabel ?? 'clientes' }}">
        <p>A mostrar {{ $paginator->firstItem() }} a {{ $paginator->lastItem() }} de {{ $paginator->total() }} {{ $entityLabel ?? 'clientes' }}</p>
        <div>
            <button type="button" class="management-button" wire:click="previousPage('{{ $paginator->getPageName() }}')" @disabled($paginator->onFirstPage()) wire:loading.attr="disabled">Anterior</button>
            <span>Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>
            <button type="button" class="management-button" wire:click="nextPage('{{ $paginator->getPageName() }}')" @disabled(! $paginator->hasMorePages()) wire:loading.attr="disabled">Seguinte</button>
        </div>
    </nav>
@endif
