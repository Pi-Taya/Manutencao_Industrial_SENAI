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

            // Chaves estrangeiras 
            $table->unsignedBigInteger('id_operador');
            $table->unsignedBigInteger('id_maquina');
            $table->unsignedBigInteger('id_pcm')->nullable();
            $table->unsignedBigInteger('id_ordem_servico')->nullable();

            // Dados do formulário
            $table->string('setor', 100);
            $table->string('situacao_maquina', 50);
            $table->boolean('risco_seguranca')->default(false);
            $table->string('sintoma', 50);
            $table->text('descricao');
            $table->string('anexo')->nullable();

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
