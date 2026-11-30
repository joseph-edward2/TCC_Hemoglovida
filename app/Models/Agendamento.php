<?php

namespace App\Models;

use Database\Factories\AgendamentoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Agendamento extends Model
{
    /** @use HasFactory<AgendamentoFactory> */
    use HasFactory;

    protected $fillable = [
        'cpf_doador',
        'hemocentro_id',
        'evento_id',
        'data_hora_agendamento',
        'data_hora_coleta',
        'status',
        'status_bolsa_doacao',
        'volume_ml_doacao',
    ];

    protected function casts(): array
    {
        return [
            'data_hora_agendamento' => 'datetime',
            'data_hora_coleta' => 'datetime',
        ];
    }

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    public function atendimento(): HasOne
    {
        return $this->hasOne(Gestao\Agendamento::class, 'agendamento_doador_id');
    }

    public function hemocentro(): BelongsTo
    {
        return $this->belongsTo(Hemocentro::class);
    }
}
