# SysVelox Fiscal API — SDK PHP

SDK não-oficial... não, oficial: casca fina em volta da [API Fiscal SysVelox](https://api.sysvelox.com/docs/), pra quem usa PHP e quer menos código repetitivo. **100% opcional** — a API REST continua funcionando igual para quem prefere `curl`/HTTP puro, em qualquer linguagem.

## Instalação

```bash
composer require sysvelox/api-fiscal-sdk
```

## Uso

```php
use SysVelox\Fiscal\Client;

$client = new Client('sk_test_...');

$nota = $client->notas()->emitirNfce([
    'company_id' => 'emp_xxx',
    'payments' => [['method' => 'pix', 'amount_cents' => 1500]],
    'items' => [[
        'description' => 'Pão francês', 'ncm' => '19059090', 'cfop' => '5102',
        'unit' => 'KG', 'quantity' => 2, 'unit_price_cents' => 1290,
        'csosn' => '102', 'cst_pis' => '07', 'cst_cofins' => '07',
    ]],
]);
// Idempotency-Key gerada automaticamente se você não passar uma

echo $nota->status; // "processando"

$nota->aguardarAutorizacao(); // polling até sair de "processando" (ou use webhook)
echo $nota->status; // "autorizado", "rejeitado" ou "contingencia"
```

### Verificar webhook

```php
use SysVelox\Fiscal\Webhook;

$corpoBruto = file_get_contents('php://input');
$header = $_SERVER['HTTP_X_SYSVELOX_SIGNATURE'];

if (!Webhook::verificar($corpoBruto, $header, $meuWebhookSecret)) {
    http_response_code(401);
    exit;
}
```

## O que o SDK faz por você

- Idempotency-Key automática (UUID v4) quando você não informa uma
- Retry automático de rede/5xx/429 com backoff
- Verificação de assinatura HMAC do webhook, com proteção de janela contra replay
- Objeto `Documento` tipado em vez de array cru, com `aguardarAutorizacao()` pra quem não quiser lidar com webhook

## O que o SDK NÃO muda

Nada na API em si. Endpoints, payloads e comportamento são exatamente os documentados em
https://api.sysvelox.com/docs/referencia.php — o SDK só chama a mesma API por baixo dos panos.
Quem já está integrado via HTTP puro não precisa migrar.
