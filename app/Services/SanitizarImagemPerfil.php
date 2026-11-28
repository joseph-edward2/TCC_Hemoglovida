<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;

class SanitizarImagemPerfil
{
    /**
     * @return array{conteudo: string, extensao: string}
     */
    public function sanitizar(UploadedFile $arquivo): array
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('Processamento de imagem indisponível.');
        }

        $mime = (string) $arquivo->getMimeType();
        $caminho = (string) $arquivo->getRealPath();

        $imagem = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($caminho),
            'image/png' => @imagecreatefrompng($caminho),
            'image/webp' => @imagecreatefromwebp($caminho),
            default => throw new RuntimeException('Formato de imagem não suportado.'),
        };

        if ($imagem === false) {
            throw new RuntimeException('Não foi possível ler a imagem enviada.');
        }

        $imagem = $this->corrigirOrientacaoJpeg($imagem, $mime, $caminho);

        if ($mime !== 'image/jpeg') {
            imagealphablending($imagem, false);
            imagesavealpha($imagem, true);
        }

        ob_start();

        $sucesso = match ($mime) {
            'image/jpeg' => imagejpeg($imagem, null, 85),
            'image/png' => imagepng($imagem, null, 6),
            'image/webp' => imagewebp($imagem, null, 85),
        };
        $conteudo = (string) ob_get_clean();

        imagedestroy($imagem);

        if ($sucesso !== true) {
            throw new RuntimeException('Não foi possível processar a imagem enviada.');
        }

        return [
            'conteudo' => $conteudo,
            'extensao' => match ($mime) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            },
        ];
    }

    /**
     * @param  \GdImage  $imagem
     * @return \GdImage
     */
    private function corrigirOrientacaoJpeg($imagem, string $mime, string $caminho)
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $imagem;
        }

        $exif = @exif_read_data($caminho);
        $orientacao = (int) ($exif['Orientation'] ?? 1);
        $corrigida = match ($orientacao) {
            3 => imagerotate($imagem, 180, 0),
            6 => imagerotate($imagem, -90, 0),
            8 => imagerotate($imagem, 90, 0),
            default => $imagem,
        };

        if ($corrigida !== false && $corrigida !== $imagem) {
            imagedestroy($imagem);

            return $corrigida;
        }

        return $imagem;
    }
}
