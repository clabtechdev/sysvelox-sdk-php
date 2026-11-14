<?php

declare(strict_types=1);

namespace SysVelox\Fiscal;

final class Empresas
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    public function listar(): array
    {
        return $this->http->get('/v1/empresas');
    }

    public function buscar(string $cnpj): array
    {
        return $this->http->get("/v1/empresas/{$cnpj}");
    }

    /** @param array<string,mixed> $dados */
    public function atualizar(string $cnpj, array $dados): array
    {
        return $this->http->put("/v1/empresas/{$cnpj}", $dados);
    }

    public function definirCertificado(string $cnpj, string $certificadoBase64, string $senha): array
    {
        return $this->http->put("/v1/empresas/{$cnpj}/certificado", [
            'certificado_base64' => $certificadoBase64,
            'senha' => $senha,
        ]);
    }

    public function definirNumeracao(string $cnpj, int $modelo, int $serie, int $proximoNumero): array
    {
        return $this->http->put("/v1/empresas/{$cnpj}/numeracao", [
            'modelo' => $modelo,
            'serie' => $serie,
            'proximo_numero' => $proximoNumero,
        ]);
    }
}
