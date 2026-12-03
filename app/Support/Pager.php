<?php

namespace Opcoes\Support;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Pagination\Paginator;

class Pager
{
    public static function from($paginator, array $labels): ?array
    {
        if ($paginator->lastPage() <= 1) {
            return null;
        }

        return self::info(
            (int) $paginator->total(),
            (int) $paginator->perPage(),
            (int) $paginator->currentPage(),
            $labels,
        );
    }

    public static function info(int $total, int $perPage, int $page, array $labels): ?array
    {
        $pages = max(1, (int) ceil($total / max(1, $perPage)));

        if ($pages <= 1) {
            return null;
        }

        [$item, $plural] = array_values($labels + ['item', 'itens']);

        return [
            'page' => max(1, min($page, $pages)),
            'pages' => $pages,
            'per_page' => max(1, $perPage),
            'total' => $total,
            'labels' => [$item ?: 'item', $plural ?: 'itens'],
        ];
    }
}
