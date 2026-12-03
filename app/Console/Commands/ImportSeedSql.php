<?php

declare(strict_types=1);

namespace Opcoes\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Opcoes\Support\SqlSplitter;

/**
 * Importa ficheiros .sql (seed histórico) para a base de dados padrão.
 * Usado depois do `php artisan migrate` para carregar os dados da app antiga.
 */
final class ImportSeedSql extends Command
{
    protected $signature = 'app:import-sql {path=database/sql/seed.sql : Caminho do ficheiro SQL (relativo ao root).} {--force : Permite importar sobre dados já existentes.}';

    protected $description = 'Importa um ficheiro .sql para a base de dados, com reset das sequences depois.';

    /** Tabelas cujas sequences são reajustadas no fim. */
    private const TABLES = ['usuarios', 'contratos', 'posicoes', 'transacoes'];

    public function handle(): int
    {
        $path = (string) $this->argument('path');
        $file = base_path($path);

        if (!is_file($file)) {
            $this->error("Ficheiro SQL não encontrado: {$path}");

            return self::FAILURE;
        }

        if (!$this->option('force') && $this->seeded()) {
            $this->warn('A base de dados já tem registos. Use --force para importar na mesma.');

            return self::FAILURE;
        }

        $sql = (string) @file_get_contents($file);

        if (trim($sql) === '') {
            $this->error('O ficheiro SQL está vazio.');

            return self::FAILURE;
        }

        $connection = DB::connection();
        $pdo = $connection->getPdo();

        foreach (SqlSplitter::split($sql) as $statement) {
            $pdo->exec($statement);
        }

        $this->info('SQL executado com sucesso (' . strlen($sql) . ' bytes).');

        foreach ($this->resetSequences() as $table => $maxId) {
            $this->line(sprintf('  %-12s sequence reajustada para MAX(id) = %d', $table, $maxId));
        }

        return self::SUCCESS;
    }

    private function seeded(): bool
    {
        foreach (self::TABLES as $table) {
            /** @var \stdClass|null $row */
            $row = DB::selectOne(sprintf('SELECT COUNT(*) AS aggregate FROM %s', $table));

            if ($row !== null && (int) $row->aggregate > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string,int>
     */
    private function resetSequences(): array
    {
        $result = [];

        foreach (self::TABLES as $table) {
            /** @var \stdClass|null $row */
            $row = DB::selectOne(sprintf('SELECT COALESCE(MAX(id), 1) AS aggregate FROM %s', $table));
            $maxId = max(1, (int) ($row?->aggregate ?? 1));

            DB::statement(
                sprintf(
                    'SELECT setval(pg_get_serial_sequence(%s::regclass::text, %s), %d)',
                    $this->quote($table),
                    $this->quote('id'),
                    $maxId,
                ),
            );

            $result[$table] = $maxId;
        }

        return $result;
    }

    /** Escapa um literal de texto SQL. */
    private function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }
}
