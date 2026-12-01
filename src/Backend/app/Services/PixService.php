<?php

namespace App\Services;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Common\EccLevel;

use chillerlan\QRCode\Output\QROutputInterface;

class PixService
{
    private string $chavePix;
    private string $beneficiario;
    private string $cidade;

    public function __construct(
        string $chavePix = '7fc6b316-6526-4880-9b99-bd299283de25',
        string $beneficiario = 'QuimicStore',
        string $cidade = 'Indaiatuba'
    ) {
        $this->chavePix = trim($chavePix);
        $this->beneficiario = mb_substr(self::normalizar($beneficiario), 0, 25);
        $this->cidade = mb_substr(self::normalizar($cidade), 0, 15);
    }

    public function gerarPayload(float $valor, string $txId = '***'): string
    {
        $valorStr = number_format($valor, 2, '.', '');

        // Merchant Account Information (PIX)
        $gui = $this->formatarCampo('00', 'br.gov.bcb.pix');
        $chave = $this->formatarCampo('01', $this->chavePix);
        $merchantAccount = $this->formatarCampo('26', $gui . $chave);

        // Additional Data Field (txid)
        $txId = preg_replace('/[^A-Za-z0-9]/', '', $txId);
        $txId = $txId === '' ? '***' : substr($txId, 0, 25);
        $additionalData = $this->formatarCampo('62', $this->formatarCampo('05', $txId));

        $payload =
            $this->formatarCampo('00', '01') .          // Payload Format Indicator
            $this->formatarCampo('01', '11') .          // Point of Initiation (estático)
            $merchantAccount .
            $this->formatarCampo('52', '0000') .        // MCC
            $this->formatarCampo('53', '986') .         // Moeda BRL
            $this->formatarCampo('54', $valorStr) .     // Valor
            $this->formatarCampo('58', 'BR') .          // País
            $this->formatarCampo('59', $this->beneficiario) .
            $this->formatarCampo('60', $this->cidade) .
            $additionalData .
            '6304';

        return $payload . $this->calcularCRC16($payload);
    }

    public function gerarQrCodeBase64(string $payload): string
    {
        $options = new QROptions([
            'outputType'  => 'svg',
            'imageBase64' => true,
            'eccLevel'    => EccLevel::M,
        ]);

        return (new QRCode($options))->render($payload);
    }

    private function formatarCampo(string $id, string $valor): string
    {
        // strlen (bytes) é o correto aqui, pois o payload deve ser ASCII
        $tamanho = str_pad((string) strlen($valor), 2, '0', STR_PAD_LEFT);
        return $id . $tamanho . $valor;
    }

    private function calcularCRC16(string $payload): string
    {
        $resultado = 0xFFFF;
        for ($i = 0; $i < strlen($payload); $i++) {
            $resultado ^= (ord($payload[$i]) << 8);
            for ($j = 0; $j < 8; $j++) {
                $resultado = ($resultado & 0x8000)
                    ? (($resultado << 1) ^ 0x1021) & 0xFFFF
                    : ($resultado << 1) & 0xFFFF;
            }
        }
        return strtoupper(str_pad(dechex($resultado), 4, '0', STR_PAD_LEFT));
    }

    private static function normalizar(string $texto): string
    {
        $mapa = [
            'á' => 'a',
            'à' => 'a',
            'â' => 'a',
            'ã' => 'a',
            'ä' => 'a',
            'é' => 'e',
            'è' => 'e',
            'ê' => 'e',
            'ë' => 'e',
            'í' => 'i',
            'ì' => 'i',
            'î' => 'i',
            'ï' => 'i',
            'ó' => 'o',
            'ò' => 'o',
            'ô' => 'o',
            'õ' => 'o',
            'ö' => 'o',
            'ú' => 'u',
            'ù' => 'u',
            'û' => 'u',
            'ü' => 'u',
            'ç' => 'c',
            'ñ' => 'n',
            'Á' => 'A',
            'À' => 'A',
            'Â' => 'A',
            'Ã' => 'A',
            'Ä' => 'A',
            'É' => 'E',
            'È' => 'E',
            'Ê' => 'E',
            'Ë' => 'E',
            'Í' => 'I',
            'Ì' => 'I',
            'Î' => 'I',
            'Ï' => 'I',
            'Ó' => 'O',
            'Ò' => 'O',
            'Ô' => 'O',
            'Õ' => 'O',
            'Ö' => 'O',
            'Ú' => 'U',
            'Ù' => 'U',
            'Û' => 'U',
            'Ü' => 'U',
            'Ç' => 'C',
            'Ñ' => 'N',
        ];
        $texto = strtr($texto, $mapa);
        $texto = preg_replace('/[^A-Za-z0-9 ]/', '', $texto);
        return strtoupper(trim($texto));
    }
}
