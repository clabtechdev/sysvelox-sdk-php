<?php

declare(strict_types=1);

namespace SysVelox\Fiscal;

use SysVelox\Fiscal\Support\IdempotencyKey;

/**
 * Operações comuns de emissão (NF-e, NFC-e, NFS-e) e consulta de notas — um único
 * recurso porque elas compartilham exatamente o mesmo formato de resposta.
 */
final class Resource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /** @param array<string,mixed> $payload */
    public function emitirNfce(array $payload, ?string $idempotencyKey = null): Documento
    {
        return $this->emitir('/v1/nfce', $payload, $idempotencyKey);
    }

    /** @param array<string,mixed> $payload */
    public function emitirNfe(array $payload, ?string $idempotencyKey = null): Documento
    {
        return $this->emitir('/v1/nfe', $payload, $idempotencyKey);
    }

    /** @param array<string,mixed> $payload */
    public function emitirNfse(array $payload, ?string $idempotencyKey = null): Documento
    {
        return $this->emitir('/v1/nfse', $payload, $idempotencyKey);
    }

    /** @param array<string,mixed> $payload */
    private function emitir(string $path, array $payload, ?string $idempotencyKey): Documento
    {
        $key = $idempotencyKey ?? IdempotencyKey::gerar();

        return new Documento($this, $this->http->post($path, $payload, $key));
    }

    public function consultar(string $id): Documento
    {
        return new Documento($this, $this->http->get("/v1/notas/{$id}"));
    }

    public function baixarXml(string $id): string
    {
        $resposta = $this->http->get("/v1/notas/{$id}/xml");

        return $resposta['xml'] ?? '';
    }

    /** @return array{conteudo_base64:string,content_type:string} */
    public function baixarDanfe(string $id, string $tipo = 'termica'): array
    {
        return $this->http->get("/v1/notas/{$id}/danfe", ['tipo' => $tipo]);
    }

    public function cancelar(string $id, string $justificativa): Documento
    {
        return new Documento($this, $this->http->post("/v1/notas/{$id}/cancelamento", ['justificativa' => $justificativa]));
    }

    /** @param array<string,mixed> $filtros */
    public function listar(array $filtros = []): array
    {
        return $this->http->get('/v1/notas', $filtros);
    }
}
