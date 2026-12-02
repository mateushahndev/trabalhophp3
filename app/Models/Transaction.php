<?php

namespace Opcoes\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class Transaction extends Model
{
    public const CREATED_AT = null;
    public const UPDATED_AT = null;

    protected $table = 'transacoes';
    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'contrato_id',
        'operacao',
        'quantidade',
        'preco',
        'comissao',
        'data_transacao',
    ];

    protected $casts = [
        'quantidade' => 'integer',
        'preco' => 'float',
        'comissao' => 'float',
        'data_transacao' => 'timestamp',
    ];

    public const LABELS = ['item' => 'transação', 'plural' => 'transações'];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contrato_id');
    }

    public function totalValue(): float
    {
        return round($this->preco * $this->quantidade + $this->comissao, 2);
    }

    public static function listings(int $userId, ?string $operacao = null): Builder
    {
        $query = static::query()
            ->where('usuario_id', $userId)
            ->with('contract')
            ->orderBy('data_transacao', 'desc')
            ->orderBy('id', 'desc');

        if ($operacao !== null && $operacao !== '') {
            return $query->where('operacao', $operacao);
        }

        return $query;
    }

    public static function paginateForUser(int $userId, ?string $operacao = null): LengthAwarePaginator
    {
        $perPage = max(1, (int) config('pagination.transactions_per_page', 20));

        return static::listings($userId, $operacao)->paginate($perPage)->withQueryString();
    }

    public static function countForUser(int $userId, ?string $operacao = null): int
    {
        return static::listings($userId, $operacao)->count();
    }

    public static function recent(int $userId, int $limit = 5): array
    {
        if ($limit <= 0) {
            return [];
        }

        return static::listings($userId)->take(max(1, min($limit, 50)))->get()->all();
    }

    public static function record(
        int $userId,
        int $contractId,
        string $operacao,
        int $quantidade,
        float $preco,
        float $comissao = 0.0,
        ?string $dataTransacao = null,
    ): void {
        DB::transaction(static function () use (
            $userId,
            $contractId,
            $operacao,
            $quantidade,
            $preco,
            $comissao,
            $dataTransacao,
        ): void {
            Position::applyTrade($userId, $contractId, $operacao, $quantidade, $preco);

            $transaction = new static();
            $transaction->usuario_id = $userId;
            $transaction->contrato_id = $contractId;
            $transaction->operacao = $operacao;
            $transaction->quantidade = $quantidade;
            $transaction->preco = round($preco, 4);
            $transaction->comissao = round($comissao, 2);

            if ($dataTransacao !== null && $dataTransacao !== '') {
                $transaction->data_transacao = $dataTransacao;
            }

            $transaction->save();
        });
    }
}
