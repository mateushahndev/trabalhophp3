<?php

namespace Opcoes\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class Position extends Model
{
    public const CREATED_AT = null;
    public const UPDATED_AT = null;

    protected $table = 'posicoes';
    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'contrato_id',
        'quantidade_total',
        'quantidade_aberta',
        'preco_medio',
        'status',
        'data_fechamento',
    ];

    protected $casts = [
        'quantidade_total' => 'integer',
        'quantidade_aberta' => 'integer',
        'preco_medio' => 'float',
        'data_abertura' => 'timestamp',
        'data_fechamento' => 'timestamp',
    ];

    public const LABELS = ['item' => 'posição', 'plural' => 'posições'];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contrato_id');
    }

    public static function listings(int $userId, ?string $status = null): Builder
    {
        $query = static::query()
            ->where('usuario_id', $userId)
            ->with('contract')
            ->orderBy('data_abertura', 'desc')
            ->orderBy('id', 'desc');

        if ($status !== null && $status !== '') {
            return $query->where('status', $status);
        }

        return $query;
    }

    public static function paginateForUser(int $userId, ?string $status = null): LengthAwarePaginator
    {
        $perPage = max(1, (int) config('pagination.positions_per_page', 20));

        return static::listings($userId, $status)->paginate($perPage)->withQueryString();
    }

    public static function countForUser(int $userId, ?string $status = null): int
    {
        return static::listings($userId, $status)->count();
    }

    public static function openForUser(int $userId): array
    {
        return static::listings($userId, 'ABERTA')->get()->all();
    }

    public static function findOpen(int $userId, int $contractId): ?Position
    {
        return static::query()
            ->where('usuario_id', $userId)
            ->where('contrato_id', $contractId)
            ->where('status', 'ABERTA')
            ->first();
    }

    public static function openUnderlyings(int $userId): array
    {
        $rows = DB::select(
            <<<'SQL'
                SELECT DISTINCT c.ativo
                FROM posicoes p JOIN contratos c ON c.id = p.contrato_id
                WHERE p.usuario_id = :uid AND p.status = 'ABERTA'
                ORDER BY c.ativo ASC
            SQL,
            ['uid' => $userId],
        );

        return array_map(static fn (object $r): string => (string) $r->ativo, $rows);
    }

    public static function closedAveragePrices(int $userId): array
    {
        $rows = DB::select(
            <<<'SQL'
                SELECT p.preco_medio, c.ativo, p.quantidade_total
                FROM posicoes p JOIN contratos c ON c.id = p.contrato_id
                WHERE p.usuario_id = :uid AND p.status = 'FECHADA'
                  AND p.preco_medio > 0
            SQL,
            ['uid' => $userId],
        );

        return array_map(static fn (object $r): array => [
            'ativo' => (string) $r->ativo,
            'media' => (float) $r->preco_medio,
            'quantidade' => (int) $r->quantidade_total,
        ], $rows);
    }

    public function isOpen(): bool
    {
        return $this->status === 'ABERTA';
    }

    public function marketPrice(): float
    {
        return (float) ($this->contract?->preco_atual ?? 0);
    }

    public function unrealizedPnl(): ?float
    {
        if (!$this->isOpen()) {
            return null;
        }

        return round(($this->marketPrice() - (float) $this->preco_medio) * (int) $this->quantidade_aberta, 2);
    }

    public function optionSpec(): array
    {
        $contract = $this->contract;

        if ($contract === null) {
            return [];
        }

        $spec = $contract->optionSpec();
        $spec['quantidade_aberta'] = (int) $this->quantidade_aberta;

        return $spec;
    }

    public static function mergeOrInsert(int $userId, int $contractId, int $quantidade, float $precoMedio): void
    {
        $open = static::findOpen($userId, $contractId);

        if ($open !== null) {
            $totalAtual = (int) $open->quantidade_total;
            $abertaAtual = (int) $open->quantidade_aberta;
            $novaTotal = $totalAtual + $quantidade;
            $novaMedia = ((float) $open->preco_medio * $totalAtual + $precoMedio * $quantidade) / max(1, $novaTotal);

            $open->quantidade_total = $novaTotal;
            $open->quantidade_aberta = $abertaAtual + $quantidade;
            $open->preco_medio = round($novaMedia, 4);
            $open->save();

            return;
        }

        $position = new static();
        $position->usuario_id = $userId;
        $position->contrato_id = $contractId;
        $position->quantidade_total = $quantidade;
        $position->quantidade_aberta = $quantidade;
        $position->preco_medio = round($precoMedio, 4);
        $position->status = 'ABERTA';
        $position->save();
    }

    public static function open(int $userId, int $contractId, int $quantidade, float $precoMedio): void
    {
        DB::transaction(static function () use ($userId, $contractId, $quantidade, $precoMedio): void {
            static::mergeOrInsert($userId, $contractId, $quantidade, $precoMedio);
        });
    }

    public static function applyTrade(int $userId, int $contractId, string $operacao, int $quantidade, float $preco): void
    {
        if ($operacao === 'COMPRA') {
            static::mergeOrInsert($userId, $contractId, $quantidade, $preco);

            return;
        }

        $open = static::findOpen($userId, $contractId);

        if ($open === null) {
            throw new \DomainException('Você não possui posição aberta para este contrato.');
        }

        $abertaAtual = (int) $open->quantidade_aberta;

        if ($quantidade > $abertaAtual) {
            throw new \DomainException(
                sprintf('A quantidade de venda (%d) supera a posição aberta (%d).', $quantidade, $abertaAtual),
            );
        }

        $open->quantidade_aberta = $abertaAtual - $quantidade;

        if ((int) $open->quantidade_aberta === 0) {
            $open->status = 'FECHADA';
            $open->data_fechamento = date('Y-m-d H:i:s');
        }

        $open->save();
    }
}
