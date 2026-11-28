<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalvarEventoRequest extends FormRequest
{
    public const TIPOS_SANGUINEOS = ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'];

    public const URGENCIAS = ['Baixa', 'Média', 'Alta', 'Crítica'];

    public const PUBLICOS = ['Todos os doadores', 'Doadores frequentes', 'Novos doadores'];

    public const TIMEZONE = 'America/Sao_Paulo';

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $ehAlerta = $this->route('categoria') === 'alerta';
        $cidades = array_keys(config('hemoglovida.cidades', []));

        return [
            'imagem' => $this->route('categoria') === 'campanha'
                ? ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048']
                : ['prohibited'],
            'titulo' => ['required', 'string', 'max:255'],
            'local' => ['required', 'string', 'max:255'],
            'mensagem' => ['nullable', 'string', 'max:10000'],
            'inicio' => ['required', 'date_format:Y-m-d'],
            'expiracao' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:inicio'],
            'tipos' => ['sometimes', 'list', 'max:8'],
            'tipos.*' => ['required', 'string', 'distinct', Rule::in(self::TIPOS_SANGUINEOS)],
            'urgencia' => ['required', 'string', Rule::in(self::URGENCIAS)],
            'publico' => ['required', 'string', Rule::in(self::publicos($this->route('categoria')))],
            'status' => ['required', 'string', 'in:publicado,rascunho,pausado'],
            'cidade' => $ehAlerta
                ? ['required', 'string', Rule::in($cidades)]
                : ['nullable', 'string', Rule::in($cidades)],
            'raio_km' => $ehAlerta
                ? ['required', 'integer', 'min:1', 'max:500']
                : ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    /** @return list<string> */
    public static function publicos(string $categoria): array
    {
        return $categoria === 'alerta' ? [...self::PUBLICOS, 'Doadores O-'] : self::PUBLICOS;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'imagem.image' => 'Escolha uma imagem JPG, PNG ou WebP.',
            'imagem.mimes' => 'Escolha uma imagem JPG, PNG ou WebP.',
            'imagem.max' => 'A imagem deve ter até 2 MB.',
            'titulo.required' => 'Informe o título do evento.',
            'local.required' => 'Informe o local do evento.',
            'inicio.required' => 'Informe a data de início.',
            'inicio.date_format' => 'Informe uma data de início válida.',
            'expiracao.date_format' => 'Informe uma data de expiração válida.',
            'expiracao.after_or_equal' => 'A expiração deve ser igual ou posterior ao início.',
            'tipos.*.in' => 'Selecione um tipo sanguíneo válido.',
            'tipos.*.distinct' => 'Selecione cada tipo sanguíneo apenas uma vez.',
            'urgencia.in' => 'Selecione um nível de urgência válido.',
            'publico.in' => 'Selecione um público-alvo válido.',
            'cidade.required' => 'Informe a cidade do alerta.',
            'cidade.in' => 'Selecione uma cidade válida.',
            'raio_km.required' => 'Informe o raio de alcance do alerta.',
            'raio_km.min' => 'O raio deve estar entre 1 e 500 km.',
            'raio_km.max' => 'O raio deve estar entre 1 e 500 km.',
        ];
    }

    /** @return array{titulo_evento: string, local_evento: string, desc_evento: ?string, data_hora_evento: CarbonImmutable, expiracao_evento: ?string, tipos_sanguineos: string, urgencia: string, publico_alvo: string, status_evento: string, cidade: ?string, uf: ?string, raio_km: ?int} */
    public function dadosEvento(?string $inicioAnterior = null): array
    {
        $inicio = CarbonImmutable::parse($this->validated('inicio'), self::TIMEZONE);
        if ($inicioAnterior !== null) {
            $inicio = $inicio->setTimeFrom(CarbonImmutable::parse($inicioAnterior, 'UTC')->setTimezone(self::TIMEZONE));
        }

        return [
            'titulo_evento' => $this->validated('titulo'),
            'local_evento' => $this->validated('local'),
            'desc_evento' => $this->validated('mensagem'),
            'data_hora_evento' => $inicio->utc(),
            'expiracao_evento' => $this->validated('expiracao'),
            'tipos_sanguineos' => json_encode($this->validated('tipos', []), JSON_THROW_ON_ERROR),
            'urgencia' => $this->validated('urgencia'),
            'publico_alvo' => $this->validated('publico'),
            'status_evento' => $this->validated('status'),
            'cidade' => $this->validated('cidade'),
            'uf' => $this->ufParaCidade($this->validated('cidade')),
            'raio_km' => $this->validated('raio_km'),
        ];
    }

    private function ufParaCidade(?string $cidade): ?string
    {
        if ($cidade === null) {
            return null;
        }

        $uf = config("hemoglovida.cidades.$cidade.uf");

        return is_string($uf) ? $uf : null;
    }
}
