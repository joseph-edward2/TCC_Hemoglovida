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
        if (! Schema::hasTable('pedido') || Schema::hasColumn('pedido', 'data_hora_recebimento_ped')) {
            return;
        }

        Schema::table('pedido', function (Blueprint $table): void {
            $table->dateTime('data_hora_recebimento_ped')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('pedido') || ! Schema::hasColumn('pedido', 'data_hora_recebimento_ped')) {
            return;
        }

        Schema::table('pedido', function (Blueprint $table): void {
            $table->dropColumn('data_hora_recebimento_ped');
        });
    }
};
