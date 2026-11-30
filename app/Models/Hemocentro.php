<?php

namespace App\Models;

use Database\Factories\HemocentroFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hemocentro extends Model
{
    /** @use HasFactory<HemocentroFactory> */
    use HasFactory;

    protected $fillable = [
        'cnes',
        'nome',
        'endereco',
        'contato',
    ];

    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class);
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class);
    }
}
