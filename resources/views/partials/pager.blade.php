@php($pagination = $pagination ?? null)
@php($labels = ($pagination['labels'] ?? null) ?: ['item', 'itens'])

@if ($pagination !== null)
    <nav class="pager" aria-label="Paginação">
        @if ((int) $pagination['page'] > 1)
            <a class="btn btn-ghost btn-sm" href="{{ request()->fullUrlWithQuery(['page' => (int) $pagination['page'] - 1]) }}">&laquo; Anterior</a>
        @endif

        @for ($i = 1; $i <= (int) $pagination['pages']; $i++)
            @if ($i === (int) $pagination['page'])
                <span class="btn btn-primary btn-sm">{{ $i }}</span>
            @else
                <a class="btn btn-ghost btn-sm" href="{{ request()->fullUrlWithQuery(['page' => $i]) }}">{{ $i }}</a>
            @endif
        @endfor

        @if ((int) $pagination['page'] < (int) $pagination['pages'])
            <a class="btn btn-ghost btn-sm" href="{{ request()->fullUrlWithQuery(['page' => (int) $pagination['page'] + 1]) }}">Próxima &raquo;</a>
        @endif

        <span class="pager-info muted">
            Página {{ (int) $pagination['page'] }} de {{ (int) $pagination['pages'] }}
            — {{ (int) $pagination['total'] }} {{ (int) $pagination['total'] === 1 ? $labels[0] : $labels[1] }}
        </span>
    </nav>
@endif
