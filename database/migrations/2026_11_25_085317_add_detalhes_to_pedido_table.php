<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pedido')) {
            return;
        }

        Schema::table('pedido', function (Blueprint $table): void {
            if (! Schema::hasColumn('pedido', 'tipo_sanguineo_ped')) {
                $table->string('tipo_sanguineo_ped', 3)->nullable();
            }
            if (! Schema::hasColumn('pedido', 'urgencia_ped')) {
                $table->string('urgencia_ped', 20)->nullable();
            }
            if (! Schema::hasColumn('pedido', 'paciente_setor_ped')) {
                $table->string('paciente_setor_ped')->nullable();
            }
            if (! Schema::hasColumn('pedido', 'data_hora_envio_ped')) {
                $table->dateTime('data_hora_envio_ped')->nullable();
            }
        });

        if (! Schema::hasColumn('pedido', 'tipo_sanguineo_ped') || ! Schema::hasColumn('pedido', 'desc_ped')) {
            return;
        }

        foreach (['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'] as $tipo) {
            DB::table('pedido')->whereNull('tipo_sanguineo_ped')
                ->whereIn('desc_ped', [$tipo, "Bolsas {$tipo}", "Pedido de bolsas {$tipo}", "Pedido de demonstração de bolsas {$tipo}"])
                ->update(['tipo_sanguineo_ped' => $tipo]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('pedido')) {
            return;
        }

        Schema::table('pedido', function (Blueprint $table): void {
            foreach (['tipo_sanguineo_ped', 'urgencia_ped', 'paciente_setor_ped', 'data_hora_envio_ped'] as $column) {
                if (Schema::hasColumn('pedido', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
