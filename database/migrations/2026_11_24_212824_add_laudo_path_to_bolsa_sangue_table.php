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
        if (! Schema::hasTable('bolsa_sangue') || Schema::hasColumn('bolsa_sangue', 'laudo_path')) {
            return;
        }

        Schema::table('bolsa_sangue', function (Blueprint $table): void {
            $table->string('laudo_path')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('bolsa_sangue') || ! Schema::hasColumn('bolsa_sangue', 'laudo_path')) {
            return;
        }

        Schema::table('bolsa_sangue', function (Blueprint $table): void {
            $table->dropColumn('laudo_path');
        });
    }
};
