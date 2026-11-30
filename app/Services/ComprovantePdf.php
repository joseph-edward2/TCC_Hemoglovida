<?php

namespace App\Services;

class ComprovantePdf
{
    /**
     * @param  array<int, string>  $linhas
     */
    public function gerar(array $linhas): string
    {
        $stream = 'BT /F1 18 Tf 60 780 Td ('.$this->escapar('Hemoglovida - Comprovante de Doacao').') Tj ET'."\n";

        $y = 748;
        foreach ($linhas as $linha) {
            $stream .= 'BT /F1 11 Tf 60 '.$y.' Td ('.$this->escapar($linha).') Tj ET'."\n";
            $y -= 24;
        }

        $objetos = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            5 => '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream',
        ];

        $pdf = "%PDF-1.4\n";
        $deslocamentos = [0];

        foreach ($objetos as $numero => $corpo) {
            $deslocamentos[$numero] = strlen($pdf);
            $pdf .= $numero." 0 obj\n".$corpo."\nendobj\n";
        }

        $inicioXref = strlen($pdf);
        $pdf .= 'xref'."\n".'0 6'."\n".'0000000000 65535 f '."\n";

        for ($numero = 1; $numero <= 5; $numero++) {
            $pdf .= sprintf('%010d 00000 n '."\n", $deslocamentos[$numero]);
        }

        $pdf .= 'trailer'."\n".'<< /Size 6 /Root 1 0 R >>'."\n".'startxref'."\n".$inicioXref."\n".'%%EOF'."\n";

        return $pdf;
    }

    private function escapar(string $texto): string
    {
        $convertido = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $texto);
        $texto = $convertido === false ? $texto : $convertido;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $texto);
    }
}
