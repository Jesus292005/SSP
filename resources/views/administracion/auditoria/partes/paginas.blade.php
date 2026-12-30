@if ($pagina->hasPages())
    <nav aria-label="Páginas de la auditoría" class="mt-4 flex items-center justify-between gap-2">
        <x-boton :href="$pagina->previousPageUrl()" variante="secundario" :deshabilitado="$pagina->onFirstPage()">Anterior</x-boton>
        <p class="text-center text-sm text-texto-secundario">Página {{ number_format($pagina->currentPage()) }} de {{ number_format($pagina->lastPage()) }}</p>
        <x-boton :href="$pagina->nextPageUrl()" variante="secundario" :deshabilitado="! $pagina->hasMorePages()">Siguiente</x-boton>
    </nav>
@endif
