<?php

namespace App\Models;

use App\Rules\Cpf;
use App\Services\RedefinirSenhaDoadorNotification;
use Database\Factories\DoadorFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Doador extends Authenticatable
{
    /** @var string */
    protected $table = 'doadores';

    /** @use HasFactory<DoadorFactory> */
    use HasFactory;

    use Notifiable;

    /** @var array<int, string> */
    protected $fillable = [
        'cpf_doador',
        'nome_doador',
        'email_doador',
        'senha_doador',
        'fone_doador',
        'tipo_sanguineo',
        'sexo_doador',
        'data_nasc_doador',
        'endereco_doador',
        'foto_path',
        'preferencias',
        'senha_alterada_em',
        'termos_aceitos_em',
    ];

    /** @var array<int, string> */
    protected $hidden = [
        'senha_doador',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'senha_doador' => 'hashed',
            'data_nasc_doador' => 'date',
            'preferencias' => 'array',
            'senha_alterada_em' => 'datetime',
            'termos_aceitos_em' => 'datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'senha_doador';
    }

    public function getEmailForPasswordReset(): string
    {
        return $this->email_doador;
    }

    /**
     * @param  mixed  $notification
     */
    public function routeNotificationForMail($notification = null): string
    {
        return $this->email_doador;
    }

    /**
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new RedefinirSenhaDoadorNotification($token));
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class, 'cpf_doador', 'cpf_doador');
    }

    public function notificacoes(): HasMany
    {
        return $this->hasMany(Notificacao::class, 'doador_id');
    }

    /**
     * @return Attribute<string, never>
     */
    protected function cpfMascarado(): Attribute
    {
        return Attribute::get(fn (): string => Cpf::mascarar($this->cpf_doador));
    }
}
