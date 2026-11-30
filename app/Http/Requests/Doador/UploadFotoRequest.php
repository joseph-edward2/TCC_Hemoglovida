<?php

namespace App\Http\Requests\Doador;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UploadFotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tamanho = config('hemoglovida.foto.tamanho_maximo_kb', 2048);
        $dimensao = config('hemoglovida.foto.dimensao_maxima', 4096);

        return [
            'foto' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                "max:{$tamanho}",
                "dimensions:max_width={$dimensao},max_height={$dimensao}",
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'foto.required' => 'Selecione uma imagem.',
            'foto.image' => 'O arquivo deve ser uma imagem.',
            'foto.mimes' => 'Use uma imagem JPG, PNG ou WebP.',
            'foto.max' => 'A imagem deve ter no máximo 2 MB.',
            'foto.dimensions' => 'A imagem deve ter no máximo 4096 pixels de lado.',
        ];
    }
}
