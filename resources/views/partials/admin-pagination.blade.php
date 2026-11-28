<nav class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 w-100 py-1" aria-label="Navigasi Halaman">
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <div class="text-body-secondary small">
            Menampilkan <span class="fw-bold text-dark">{{ $paginator->firstItem() ?? ($paginator->total() > 0 ? 1 : 0) }}</span> &ndash; <span class="fw-bold text-dark">{{ $paginator->lastItem() ?? $paginator->total() }}</span> dari <span class="fw-bold text-dark">{{ number_format($paginator->total()) }}</span> {{ $label ?? 'data' }}
        </div>
        @if(isset($perPageParam))
            <div class="d-inline-flex align-items-center ps-sm-3 border-start" style="gap: 8px;">
                <label for="selectPerPage_{{ $perPageParam }}" class="text-secondary small mb-0 fw-semibold text-nowrap" style="font-size: 0.78rem;">Baris:</label>
                <select id="selectPerPage_{{ $perPageParam }}"
                        class="form-select form-select-sm" 
                        style="width: 74px; height: 32px; font-size: 0.82rem; font-weight: 600; color: #1e293b; background-color: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px; padding-left: 10px; padding-right: 28px; cursor: pointer; display: inline-block;"
                        aria-label="Pilih jumlah baris per halaman"
                        onchange="changePerPage('{{ $perPageParam }}', this.value)">
                    @foreach([5, 10, 25, 50, 100] as $sz)
                        <option value="{{ $sz }}" {{ $paginator->perPage() == $sz ? 'selected' : '' }}>{{ $sz }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    @if ($paginator->hasPages())
        <div>
            <ul class="pagination pagination-sm mb-0 shadow-xs" style="gap: 4px;">
                {{-- Previous Page Link --}}
                @if ($paginator->onFirstPage())
                    <li class="page-item disabled" aria-disabled="true">
                        <span class="page-link rounded-3"><i class="bi bi-chevron-left"></i></span>
                    </li>
                @else
                    <li class="page-item">
                        <a class="page-link rounded-3" href="{{ $paginator->previousPageUrl() }}" rel="prev">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>
                @endif

                {{-- Pagination Elements --}}
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li class="page-item disabled" aria-disabled="true"><span class="page-link rounded-3">{{ $element }}</span></li>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <li class="page-item active" aria-current="page">
                                    <span class="page-link fw-bold bg-primary border-primary text-white rounded-3">{{ $page }}</span>
                                </li>
                            @else
                                <li class="page-item">
                                    <a class="page-link text-dark fw-medium rounded-3" href="{{ $url }}">{{ $page }}</a>
                                </li>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    <li class="page-item">
                        <a class="page-link rounded-3" href="{{ $paginator->nextPageUrl() }}" rel="next">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </li>
                @else
                    <li class="page-item disabled" aria-disabled="true">
                        <span class="page-link rounded-3"><i class="bi bi-chevron-right"></i></span>
                    </li>
                @endif
            </ul>
        </div>
    @elseif ($paginator->total() > 0)
        <div>
            <ul class="pagination pagination-sm mb-0 shadow-xs" style="gap: 4px;">
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link rounded-3"><i class="bi bi-chevron-left"></i></span>
                </li>
                <li class="page-item active" aria-current="page">
                    <span class="page-link fw-bold bg-primary border-primary text-white rounded-3">1</span>
                </li>
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link rounded-3"><i class="bi bi-chevron-right"></i></span>
                </li>
            </ul>
        </div>
    @endif
</nav>

<script>
if (typeof changePerPage === 'undefined') {
    window.changePerPage = function(param, value) {
        const url = new URL(window.location.href);
        url.searchParams.set(param, value);
        const pageKey = param === 'per_page' ? 'page' : param.replace('per_page_', 'page_');
        url.searchParams.delete(pageKey);
        url.searchParams.delete('page');
        window.location.href = url.toString();
    };
}
</script>
