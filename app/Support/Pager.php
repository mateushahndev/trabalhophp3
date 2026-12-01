<?php

namespace Opcoes\Support;

class Pager
{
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
