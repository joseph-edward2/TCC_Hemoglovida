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
        if (! Schema::hasTable('evento')) {
            return;
        }

        Schema::table('evento', function (Blueprint $table): void {
            if (! Schema::hasColumn('evento', 'cidade')) {
                $table->string('cidade', 120)->nullable();
            }
            if (! Schema::hasColumn('evento', 'uf')) {
                $table->string('uf', 2)->nullable();
            }
            if (! Schema::hasColumn('evento', 'raio_km')) {
                $table->unsignedInteger('raio_km')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('evento')) {
            return;
        }

        Schema::table('evento', function (Blueprint $table): void {
            $table->dropColumn(['cidade', 'uf', 'raio_km']);
        });
    }
};
