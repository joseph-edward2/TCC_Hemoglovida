<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agendamento', function (Blueprint $table): void {
            $table->foreignId('agendamento_doador_id')->nullable()->unique()
                ->constrained('agendamentos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('agendamento', function (Blueprint $table): void {
            $table->dropForeign(['agendamento_doador_id']);
            $table->dropUnique(['agendamento_doador_id']);
            $table->dropColumn('agendamento_doador_id');
        });
    }
};
