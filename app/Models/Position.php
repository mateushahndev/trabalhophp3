<?php

namespace Opcoes\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * STUB — model real virá do Aluno 2 (Contratos + Posições).
 * Mantém apenas os métodos que o dashboard/views usam pra não quebrar.
 */
class Position extends Model
{
    protected $table = 'posicoes';
    public $timestamps = false;

    /** @return list<self> */
    public static function openForUser(int $userId): array
    {
        return [];
    }

    public function unrealizedPnl(): ?float
    {
        return null;
    }

    public function marketPrice(): float
    {
        return 0.0;
    }
}
