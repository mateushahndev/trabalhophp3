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
        Schema::create('transacoes', static function (Blueprint $table): void {
            $table->increments('id');
            $table->foreignId('usuario_id')->constrained('usuarios');
            $table->foreignId('contrato_id')->constrained('contratos');
            $table->string('operacao', 6);
            $table->integer('quantidade');
            $table->decimal('preco', 12, 4)->default(0);
            $table->decimal('comissao', 12, 4)->default(0);
            $table->timestamp('data_transacao')->useCurrent();

            // A ordem da listagem do histórico é exatamente esta.
            $table->index(['usuario_id', 'data_transacao'], 'idx_transacoes_usuario');
        });

        DB::statement("ALTER TABLE transacoes ADD CONSTRAINT chk_operacao CHECK (operacao IN ('COMPRA', 'VENDA'))");
        DB::statement('ALTER TABLE transacoes ADD CONSTRAINT chk_tx_qtd CHECK (quantidade > 0)');
        DB::statement('ALTER TABLE transacoes ADD CONSTRAINT chk_tx_preco CHECK (preco >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('transacoes');
    }
};
