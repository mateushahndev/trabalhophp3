<?php

namespace Opcoes\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class Contract extends Model
{
    public const CREATED_AT = 'criado_em';
    public const UPDATED_AT = null;

    protected $table = 'contratos';
    public $timestamps = false;

    protected $fillable = ['ativo', 'tipo_opcao', 'preco_exercicio', 'data_vencto', 'preco_atual'];

    protected $casts = [
        'preco_exercicio' => 'float',
        'preco_atual' => 'float',
        'data_vencto' => 'date',
        'criado_em' => 'timestamp',
    ];

    public const LABELS = ['item' => 'contrato', 'plural' => 'contratos'];

    public static function listings(): \Illuminate\Database\Eloquent\Builder
    {
        return static::query()->orderBy('data_vencto')->orderBy('ativo')->orderBy('preco_exercicio')->orderBy('id');
    }

    public static function paginateList(): LengthAwarePaginator
    {
        $perPage = max(1, (int) config('pagination.contracts_per_page', 20));

        return static::listings()->paginate($perPage);
    }

    public static function listAll(): array
    {
        return static::listings()->get()->all();
    }

    public static function distinctAtivos(): array
    {
        $rows = DB::select('SELECT DISTINCT ativo FROM contratos ORDER BY ativo ASC');

        return array_map(static fn (object $r): string => (string) $r->ativo, $rows);
    }

    public static function distinctAtivosPage(int $perPage, int $offset): array
    {
        $rows = DB::select(
            sprintf(
                'SELECT DISTINCT ativo FROM contratos ORDER BY ativo ASC LIMIT %d OFFSET %d',
                max(1, $perPage),
                max(0, $offset),
            ),
        );

        return array_map(static fn (object $r): string => (string) $r->ativo, $rows);
    }

    public static function countDistinctAtivos(): int
    {
        return count(static::distinctAtivos());
    }

    public function label(): string
    {
        return sprintf(
            '%s · %s · R$ %s',
            (string) $this->ativo,
            (string) $this->tipo_opcao,
            \money($this->preco_exercicio),
        );
    }

    public function optionSpec(): array
    {
        return [
            'ativo' => (string) $this->ativo,
            'tipo_opcao' => (string) $this->tipo_opcao,
            'preco_exercicio' => (float) $this->preco_exercicio,
            'data_vencto' => $this->data_vencto instanceof \DateTimeInterface
                ? $this->data_vencto->format('Y-m-d')
                : (string) $this->data_vencto,
            'preco_atual' => (float) $this->preco_atual,
        ];
    }
}
