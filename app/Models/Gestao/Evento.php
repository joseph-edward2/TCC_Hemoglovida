<?php

namespace App\Models\Gestao;

use App\Services\AgendaDoacoes;
use Carbon\CarbonImmutable;
use Database\Factories\EventoFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evento extends Model
{
    /** @use HasFactory<EventoFactory> */
    use HasFactory;

    protected $table = 'evento';

    protected $primaryKey = 'id_evento';

    public $timestamps = false;

    protected $fillable = [
        'cnes_hem',
        'tipo_evento',
        'data_hora_evento',
        'local_evento',
        'desc_evento',
    ];

    protected function casts(): array
    {
        return [
            'data_hora_evento' => 'datetime',
        ];
    }

    public function hemocentro(): BelongsTo
    {
        return $this->belongsTo(Hemocentro::class, 'cnes_hem', 'cnes_hem');
    }

    #[Scope]
    protected function paraPeriodo(Builder $query, CarbonImmutable $inicio, CarbonImmutable $fim): void
    {
        $query->where('status_evento', 'publicado')
            ->where('data_hora_evento', '<=', $fim->utc())
            ->where(fn (Builder $datas) => $datas->whereNull('expiracao_evento')
                ->orWhere('expiracao_evento', '>=', $inicio->setTimezone(AgendaDoacoes::FUSO)->toDateString()));
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class, 'id_evento', 'id_evento');
    }
}
