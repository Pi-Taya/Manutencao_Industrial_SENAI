<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('agenda_preventivas', function (Blueprint $table) {
            $table->id('id_agenda_preventiva');
            $table->string('tipo', 20)->default('Preventiva');
            $table->foreignId('id_maquina')->constrained('maquinas', 'id_maquina');
            $table->date('data_agendamento');
            $table->time('hora_agendamento');
            $table->foreignId('id_tecnico_previsto')->constrained('users', 'id_usuario');
            $table->foreignId('id_responsavel')->constrained('users', 'id_usuario');
            $table->string('status_agendamento', 30)->default('Agendado');
            $table->timestamps();

            $table->index(['data_agendamento', 'status_agendamento']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agenda_preventivas');
    }
};
