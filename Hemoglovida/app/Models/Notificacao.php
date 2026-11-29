<?php

namespace App\Models;

use Database\Factories\NotificacaoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notificacao extends Model
{
    /** @var string */
    protected $table = 'notificacoes';

    /** @use HasFactory<NotificacaoFactory> */
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'doador_id',
        'tipo',
        'titulo',
        'mensagem',
        'dados',
        'lida_em',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dados' => 'array',
            'lida_em' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Notificacao>  $consulta
     * @return Builder<Notificacao>
     */
    public function scopeVisiveis(Builder $consulta): Builder
    {
        return $consulta
            ->whereNull('dados->removido_pelo_doador')
            ->where(function (Builder $query): void {
                $query->whereNull('dados->expira_em')
                    ->orWhere('dados->expira_em', '>=', now()->toIso8601String());
            });
    }

    public function doador(): BelongsTo
    {
        return $this->belongsTo(Doador::class, 'doador_id');
    }
}
