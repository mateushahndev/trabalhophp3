<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contratos', static function (Blueprint $table): void {
            $table->increments('id');
            $table->string('ativo', 20);
            // tickers antigos podem faltar nas contas criadas pela interface.
            $table->string('ticker', 12)->default('');
            $table->string('tipo_opcao', 4);
            $table->decimal('preco_exercicio', 12, 4);
            $table->date('data_vencto');
            $table->decimal('preco_atual', 12, 4)->default(0);
            $table->timestamp('criado_em')->useCurrent();

            $table->index(['data_vencto', 'ativo', 'preco_exercicio'], 'idx_contracts_listing');
        });

        DB::statement("ALTER TABLE contratos ADD CONSTRAINT chk_tipo_opcao CHECK (tipo_opcao IN ('CALL', 'PUT'))");
        DB::statement('ALTER TABLE contratos ADD CONSTRAINT chk_strike_positivo CHECK (preco_exercicio > 0)');
        DB::statement('ALTER TABLE contratos ADD CONSTRAINT chk_preco_atual_check CHECK (preco_atual >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('contratos');
    }
};
