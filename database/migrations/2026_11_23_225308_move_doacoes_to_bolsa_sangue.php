<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('bolsa_sangue') || ! Schema::hasTable('agendamento')) {
            return;
        }

        Schema::table('bolsa_sangue', function (Blueprint $table): void {
            if (! Schema::hasColumn('bolsa_sangue', 'protocolo_agendamento')) {
                $table->foreignId('protocolo_agendamento')->nullable()->unique()
                    ->constrained('agendamento', 'protocolo_agendamento');
            }
            if (! Schema::hasColumn('bolsa_sangue', 'data_hora_coleta')) {
                $table->dateTime('data_hora_coleta')->nullable();
            }
            if (! Schema::hasColumn('bolsa_sangue', 'status_bolsa_doacao')) {
                $table->string('status_bolsa_doacao', 30)->nullable();
            }
            if (! Schema::hasColumn('bolsa_sangue', 'volume_ml_doacao')) {
                $table->decimal('volume_ml_doacao', 6, 2)->nullable();
            }
        });

        if (! $this->canMigrateLegacyDoacoes()) {
            return;
        }

        DB::transaction(function (): void {
            DB::table('doacao')
                ->leftJoin('agendamento', 'agendamento.protocolo_agendamento', '=', 'doacao.protocolo_agendamento')
                ->leftJoin('doador', 'doador.cpf_doador', '=', 'agendamento.cpf_doador')
                ->whereNotIn('doacao.protocolo_agendamento', DB::table('bolsa_sangue')
                    ->whereNotNull('protocolo_agendamento')->select('protocolo_agendamento'))
                ->select('doacao.*', 'agendamento.cnes_hem', 'doador.tipo_sanguineo')
                ->chunkById(100, function (Collection $doacoes): void {
                    DB::table('bolsa_sangue')->insert($doacoes->map(fn (stdClass $doacao): array => [
                        'isbt' => 'TMP-'.Str::upper(Str::random(16)),
                        'cnes_hem' => $doacao->cnes_hem,
                        'quant_bolsa' => 1,
                        'tipo_bolsa' => $doacao->tipo_sanguineo,
                        'disponibilidade_bolsa' => 'em_analise',
                        'data_venc_bolsa' => now()->addDays(30)->toDateString(),
                        'protocolo_agendamento' => $doacao->protocolo_agendamento,
                        'data_hora_coleta' => $doacao->data_hora_coleta,
                        'status_bolsa_doacao' => $doacao->status_bolsa_doacao,
                        'volume_ml_doacao' => $doacao->volume_ml_doacao,
                    ])->all());
                }, 'doacao.protocolo_agendamento', 'protocolo_agendamento');
        });
    }

    private function canMigrateLegacyDoacoes(): bool
    {
        if (! Schema::hasTable('doacao') || ! Schema::hasTable('doador')) {
            return false;
        }

        foreach (['protocolo_agendamento', 'data_hora_coleta', 'status_bolsa_doacao', 'volume_ml_doacao'] as $column) {
            if (! Schema::hasColumn('doacao', $column)) {
                return false;
            }
        }

        foreach (['protocolo_agendamento', 'cnes_hem', 'cpf_doador'] as $column) {
            if (! Schema::hasColumn('agendamento', $column)) {
                return false;
            }
        }

        return Schema::hasColumn('doador', 'tipo_sanguineo')
            && Schema::hasColumn('doador', 'cpf_doador')
            && Schema::hasColumn('bolsa_sangue', 'protocolo_agendamento');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {}
};
