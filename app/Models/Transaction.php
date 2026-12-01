<?php

namespace Opcoes\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * STUB — model real virá do Aluno 3 (Transações + Análise).
 * Mantém apenas os métodos que o dashboard/views usam pra não quebrar.
 */
class Transaction extends Model
{
    protected $table = 'transacoes';
    public $timestamps = false;

    public static function countForUser(int $userId): int
    {
        return 0;
    }

    /** @return list<self> */
    public static function recent(int $userId, int $limit = 5): array
    {
        return [];
    }

    public function totalValue(): float
    {
        return 0.0;
    }
}
