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
        Schema::create('posicoes', static function (Blueprint $table): void {
            $table->increments('id');
            $table->foreignId('usuario_id')->constrained('usuarios');
            $table->foreignId('contrato_id')->constrained('contratos');
            $table->integer('quantidade_total');
            $table->integer('quantidade_aberta')->default(0);
            $table->decimal('preco_medio', 12, 4)->default(0);
            $table->timestamp('data_abertura')->useCurrent();
            $table->string('status', 10)->default('ABERTA');
            $table->timestamp('data_fechamento')->nullable();

            $table->index(['usuario_id', 'status'], 'idx_posicoes_usuario');
            $table->index('contrato_id', 'idx_posicoes_contrato');
        });

        DB::statement("ALTER TABLE posicoes ADD CONSTRAINT chk_posicao_status CHECK (status IN ('ABERTA', 'FECHADA'))");
        DB::statement('ALTER TABLE posicoes ADD CONSTRAINT chk_qtd_total CHECK (quantidade_total > 0)');
        DB::statement('ALTER TABLE posicoes ADD CONSTRAINT chk_qtd_aberta CHECK (quantidade_aberta >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('posicoes');
    }
};
