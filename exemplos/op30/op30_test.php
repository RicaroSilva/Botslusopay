<?php
/**
 * Teste Pay by Link - Operação 30 (Transação Ocasional) - lusopay API v3
 *
 * Uso:  php op30_test.php [ficheiro.json]
 *   ex: php op30_test.php op30_fee_ordenante.json
 *
 * Credenciais: as da SOFTWARE HOUSE (Basic Auth), não as do cliente.
 * O {owner} no URL e o PID no corpo = Identificador Público de Conta do teu cliente (beneficiário).
 */

$USER  = getenv('LUSOPAY_USER') ?: 'o_teu_username';
$PASS  = getenv('LUSOPAY_PASS') ?: 'a_tua_password';
$OWNER = getenv('LUSOPAY_PID')  ?: 'cliente07';

// Testes:   https://dev.lusopay.com:8444/web_dev/api
// Produção: https://app.lusopay.com:8443/web/api
$BASE = 'https://dev.lusopay.com:8444/web_dev/api';
$url  = "$BASE/" . rawurlencode($OWNER) . "/operations/paybylink_api_v3/run";

$file = $argv[1] ?? __DIR__ . '/op30_fee_ordenante.json';
$body = json_decode(file_get_contents($file), true);
if (!$body) { fwrite(STDERR, "JSON inválido: $file\n"); exit(1); }

$p = &$body['formParameters'];
$p['PID'] = $OWNER;
$p['OID'] = 'OP30-' . date('YmdHis');          // OID+PID tem de ser único

// --- validações mínimas antes de enviar ---
$obrig = ['OID','PID','CUR','OP','AMT','MSG','PYM',
          'DIBAN','BEN_BIC','BEN_NAME','BEN_COUNTRY','BEN_VAT','BEN_INST_SECTOR',
          'BEN_NATIONALITY','BEN_RESIDENCE',
          'BEN_PEP','BEN_ARI','BEN_PEP_CLOSE_FAMILY','BEN_PEP_RELATED',
          'BEN_BILL_EMAIL','BEN_BILL_ADDRESS','BEN_BILL_CITY','BEN_BILL_ZIP','BEN_BILL_COUNTRY',
          'FEE_BEARER'];
if (($p['BEN_COUNTRY'] ?? '') !== 'PT') {
    array_push($obrig, 'BEN_MANAGER_NAME', 'BEN_MANAGER_TAX_ID', 'BEN_MANAGER_NATIONALITY');
}
if (($p['FEE_BEARER'] ?? '') === 'ORD') {
    $obrig[] = 'ORD_VAT_RATE';
} elseif (($p['FEE_BEARER'] ?? '') === 'TER') {
    array_push($obrig, 'TER_VAT_RATE','TER_NAME','TER_TAX_ID','TER_COUNTRY',
                       'TER_EMAIL','TER_ADDRESS','TER_CITY','TER_ZIP');
}
$falta = array_filter($obrig, fn($k) => !isset($p[$k]) || $p[$k] === '');
if ($falta) { fwrite(STDERR, "Faltam campos: " . implode(', ', $falta) . "\n"); exit(1); }

// MB Way (P4), Cartão (P7), Apple Pay (P8), Google Pay (P9) não são permitidos em OP=30
$proibidos = array_intersect(explode('|', $p['PYM']), ['P4','P7','P8','P9']);
if ($proibidos) { fwrite(STDERR, "PYM não permitido em OP=30: " . implode(',', $proibidos) . "\n"); exit(1); }
unset($p);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => [
        'accept: application/json',
        'Content-Type: application/json',
        'Authorization: Basic ' . base64_encode("$USER:$PASS"),
    ],
    CURLOPT_POSTFIELDS     => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    CURLOPT_TIMEOUT        => 30,
]);
$resp = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if ($resp === false) { fwrite(STDERR, 'cURL: ' . curl_error($ch) . "\n"); exit(1); }
curl_close($ch);

echo "HTTP $http\n";
$json = json_decode($resp, true);
if (isset($json['content'])) {
    echo "Link de pagamento:\n{$json['content']}\n";
} else {
    echo $resp . "\n";
}
