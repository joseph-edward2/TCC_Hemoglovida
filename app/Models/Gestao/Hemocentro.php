<?php

namespace App\Models\Gestao;

use App\Models\BolsaSangue;
use App\Models\Funcionario;
use App\Models\Pedido;
use Database\Factories\HemocentroFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Hidden(['senha_hem'])]
class Hemocentro extends Authenticatable
{
    /** @use HasFactory<HemocentroFactory> */
    use HasFactory;

    protected $table = 'hemocentro';

    protected $primaryKey = 'cnes_hem';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'cnes_hem',
        'nome_hem',
        'cnpj_hem',
        'endereco_hem',
        'contato_hem',
        'senha_hem',
    ];

    /** @var array<string, string> */
    private const ROTULOS_PADRAO = [
        '0000001' => 'Hemocentro Central',
        '0000002' => 'Hemocentro Leste',
    ];

    public function getAuthPasswordName(): string
    {
        return 'senha_hem';
    }

    protected function casts(): array
    {
        return ['senha_hem' => 'hashed'];
    }

    protected function rotulo(): Attribute
    {
        return Attribute::get(function (): string {
            if (filled($this->nome_hem)) {
                return (string) $this->nome_hem;
            }

            return self::rotuloParaCnes((string) $this->cnes_hem);
        });
    }

    public static function rotuloParaCnes(string $cnesHem): string
    {
        return self::ROTULOS_PADRAO[$cnesHem] ?? 'Hemocentro '.$cnesHem;
    }

    public function funcionarios(): HasMany
    {
        return $this->hasMany(Funcionario::class, 'cnes_hem', 'cnes_hem');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class, 'cnes_hem', 'cnes_hem');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'cnes_hem', 'cnes_hem');
    }

    public function bolsas(): HasMany
    {
        return $this->hasMany(BolsaSangue::class, 'cnes_hem', 'cnes_hem');
    }
}
