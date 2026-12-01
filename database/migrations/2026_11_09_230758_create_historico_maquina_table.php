<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $statusPermitidos = [
            'Aberta',
            'Aguardando Aprovação',
            'Em Andamento',
            'Aguardando Peça',
            'Aguardando Validação',
            'Concluída',
            'Cancelada',
        ];

        Schema::create('historico_servicos', function (Blueprint $table) use ($statusPermitidos) {
            $table->id('id_historico');
            $table->dateTime('data_modificacao');
            $table->enum('status_anterior', $statusPermitidos);
            $table->enum('status_atual', $statusPermitidos);
            $table->string('observacao')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historico_servicos');
    }
};