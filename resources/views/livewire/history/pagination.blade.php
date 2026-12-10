<div>
    @if ($paginator->hasPages())
        <nav class="dis-history-pagination" aria-label="{{ $label }}">
            <ul class="pagination dis-history-pagination__list">
                <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                    @if ($paginator->onFirstPage())
                        <span class="page-link" aria-disabled="true">ก่อนหน้า</span>
                    @else
                        <button class="page-link" type="button"
                            wire:click="previousPage('{{ $paginator->getPageName() }}')"
                            wire:loading.attr="disabled" wire:target="previousPage">ก่อนหน้า</button>
                    @endif
                </li>

                @foreach (range(1, $paginator->lastPage()) as $page)
                    <li class="page-item {{ $page === $paginator->currentPage() ? 'active' : '' }}">
                        @if ($page === $paginator->currentPage())
                            <span class="page-link" aria-current="page" aria-label="หน้าปัจจุบัน {{ $page }}">{{ $page }}</span>
                        @else
                            <button class="page-link" type="button"
                                wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                                wire:loading.attr="disabled" wire:target="gotoPage">{{ $page }}</button>
                        @endif
                    </li>
                @endforeach

                <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                    @if ($paginator->hasMorePages())
                        <button class="page-link" type="button"
                            wire:click="nextPage('{{ $paginator->getPageName() }}')"
                            wire:loading.attr="disabled" wire:target="nextPage">ถัดไป</button>
                    @else
                        <span class="page-link" aria-disabled="true">ถัดไป</span>
                    @endif
                </li>
            </ul>
            <span class="dis-sr-only" role="status">หน้า {{ $paginator->currentPage() }} จาก {{ $paginator->lastPage() }}</span>
        </nav>
    @endif
</div>
