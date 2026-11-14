<?php

declare(strict_types=1);

namespace SysVelox\Fiscal;

/**
 * Verificação da assinatura HMAC-SHA256 que a API Fiscal envia no header
 * X-SysVelox-Signature, formato "t={timestamp},v1={assinatura}" sobre "{timestamp}.{body}".
 * A janela de tolerância protege contra replay de uma entrega antiga reenviada depois.
 */
final class Webhook
{
    public static function verificar(
        string $corpoBruto,
        string $headerAssinatura,
        string $segredo,
        int $janelaToleranciaSegundos = 300,
    ): bool {
        $partes = [];
        foreach (explode(',', $headerAssinatura) as $par) {
            [$chave, $valor] = array_pad(explode('=', $par, 2), 2, null);
            if ($chave !== null && $valor !== null) {
                $partes[$chave] = $valor;
            }
        }

        $timestamp = isset($partes['t']) ? (int) $partes['t'] : null;
        $assinaturaRecebida = $partes['v1'] ?? null;

        if ($timestamp === null || $assinaturaRecebida === null) {
            return false;
        }

        if (abs(time() - $timestamp) > $janelaToleranciaSegundos) {
            return false;
        }

        $assinaturaEsperada = hash_hmac('sha256', "{$timestamp}.{$corpoBruto}", $segredo);

        return hash_equals($assinaturaEsperada, $assinaturaRecebida);
    }
}
