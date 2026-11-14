<?php

declare(strict_types=1);

namespace SysVelox\Fiscal\Tests;

use PHPUnit\Framework\TestCase;
use SysVelox\Fiscal\Webhook;

final class WebhookTest extends TestCase
{
    public function testAceitaAssinaturaValida(): void
    {
        $segredo = 'whsec_teste';
        $corpo = '{"evento":"nfce.authorized"}';
        $timestamp = time();
        $assinatura = hash_hmac('sha256', "{$timestamp}.{$corpo}", $segredo);
        $header = "t={$timestamp},v1={$assinatura}";

        self::assertTrue(Webhook::verificar($corpo, $header, $segredo));
    }

    public function testRejeitaAssinaturaErrada(): void
    {
        $timestamp = time();
        $header = "t={$timestamp},v1=assinaturaerrada";

        self::assertFalse(Webhook::verificar('{}', $header, 'whsec_teste'));
    }

    public function testRejeitaTimestampForaDaJanela(): void
    {
        $segredo = 'whsec_teste';
        $corpo = '{}';
        $timestamp = time() - 3600;
        $assinatura = hash_hmac('sha256', "{$timestamp}.{$corpo}", $segredo);
        $header = "t={$timestamp},v1={$assinatura}";

        self::assertFalse(Webhook::verificar($corpo, $header, $segredo));
    }

    public function testRejeitaHeaderMalformado(): void
    {
        self::assertFalse(Webhook::verificar('{}', 'lixo-sem-formato', 'whsec_teste'));
    }
}
