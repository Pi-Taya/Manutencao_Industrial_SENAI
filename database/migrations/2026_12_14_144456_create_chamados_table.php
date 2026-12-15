<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chamados', function (Blueprint $table) {
            $table->id('id_chamado');

            $table->foreignId('id_operador')->constrained('users', 'id_usuario');
            $table->foreignId('id_maquina')->constrained('maquinas', 'id_maquina');
            $table->foreignId('id_pcm')->nullable()->constrained('users', 'id_usuario');
            $table->foreignId('id_ordem_servico')->nullable()->unique()
                ->constrained('ordem_servicos', 'id_ordem_servico');

            // Dados do formulário
            $table->string('situacao_maquina', 50);
            $table->boolean('risco_seguranca')->default(false);
            $table->boolean('risco_meio_ambiente')->default(false);
            $table->string('sintoma', 50);
            $table->text('descricao');

            // Controle de prioridade 
            $table->string('prioridade', 30);
            $table->string('status', 30)->default('Aberto');
            $table->dateTime('data_abertura');
            $table->dateTime('prazo_atendimento')->nullable();
            $table->dateTime('data_conversao')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chamados');
    }
};
