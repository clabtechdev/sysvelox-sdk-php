<?php

declare(strict_types=1);

namespace SysVelox\Fiscal;

final class Client
{
    private readonly HttpClient $http;
    private readonly Resource $notas;
    private ?Empresas $empresas = null;

    public function __construct(string $apiKey, string $baseUrl = 'https://api.sysvelox.com')
    {
        $this->http = new HttpClient($apiKey, $baseUrl);
        $this->notas = new Resource($this->http);
    }

    public function notas(): Resource
    {
        return $this->notas;
    }

    public function empresas(): Empresas
    {
        return $this->empresas ??= new Empresas($this->http);
    }
}
