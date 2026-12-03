<?php

namespace Opcoes\Support;

class SqlSplitter
{
    public static function split(string $sql): array
    {
        $statements = [];
        $current = '';
        $inString = false;
        $length = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $sql[$i + 1] ?? '';

            if (!$inString && $char === '-' && $next === '-') {
                while ($i < $length && $sql[$i] !== "\n") {
                    $i++;
                }

                continue;
            }

            if ($char === "'") {
                if (!$inString) {
                    $inString = true;
                } elseif ($next === "'") {
                    $current .= "''";
                    $i += 1;

                    continue;
                } else {
                    $inString = false;
                }
            }

            if ($char === ';' && !$inString) {
                $trimmed = trim($current);

                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }

                $current = '';
                continue;
            }

            $current .= $char;
        }

        $trimmed = trim($current);

        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }

        return array_values(array_filter(
            $statements,
            static fn (string $stmt): bool => preg_match('/\S/', $stmt) === 1,
        ));
    }
}
