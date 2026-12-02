<?php
/**
 * Pay by Link lusopay - Operação 30 (Pagamento ocasional) - exemplo simples
 * Copiar para C:\xampp\htdocs\  e abrir http://localhost/op30_simples.php
 */

// ===== CONFIGURAÇÃO =====
$USER = 'o_teu_username';        // credenciais lusopay da SOFTWARE HOUSE
$PASS = 'a_tua_password';
$PID  = 'cliente07';             // Identificador Público de Conta do teu cliente (beneficiário)
$URL  = "https://dev.lusopay.com:8444/web_dev/api/$PID/operations/paybylink_api_v3/run";  // testes
// $URL = "https://app.lusopay.com:8443/web/api/$PID/operations/paybylink_api_v3/run";    // produção

// ===== DADOS DO PAGAMENTO =====
$params = [
    // Pedido
    'L'   => 'pt_PT',
    'CUR' => 'EUR',
    'OP'  => '30',                                   // Transação ocasional
    'OID' => 'OCAS-' . date('YmdHis'),               // tem de ser único
    'PID' => $PID,
    'AMT' => '45.00',
    'MSG' => 'Quota condominio Dezembro 2026',
    'PYM' => 'P2|P3|P5',                             // Multibanco / Payshop (MB Way e cartões não são permitidos)
    'GMR' => 'false',
    'OL'  => 'false',
    'ED'  => date('Y-m-d', strtotime('+15 days')) . 'T23:59:00+00:00',
    'UF'  => 'https://www.exemplo.pt/retorno',

    // Ordenante (quem paga) - com FEE_BEARER=ORD é a ele que se fatura
    'PN'  => 'Maria Pagadora',
    'PE'  => 'maria@exemplo.pt',
    'VAT' => '123456789',
    'BA'  => 'Rua das Flores 12, 3A',
    'BZC' => '1000-100',
    'BC'  => 'Lisboa',
    'BCC' => 'PT',

    // Beneficiário (quem recebe)
    'DIBAN'            => 'PT50000201231234567890154',
    'BEN_BIC'          => 'CGDIPTPL',
    'BEN_NAME'         => 'Condominio Rua das Flores 12',
    'BEN_TYPE'         => 'CICSPJ',                  // PS | PC | CICSPJ
    'BEN_VAT'          => '901234567',
    'BEN_COUNTRY'      => 'PT',
    'BEN_NATIONALITY'  => 'PT',
    'BEN_RESIDENCE'    => 'PT',
    'BEN_INST_SECTOR'  => 'PEDIR_CODIGO_A_LUSOPAY',
    'BEN_PEP'              => 'false',
    'BEN_ARI'              => 'false',
    'BEN_PEP_CLOSE_FAMILY' => 'false',
    'BEN_PEP_RELATED'      => 'false',
    'BEN_BILL_EMAIL'   => 'administracao@exemplo.pt',
    'BEN_BILL_ADDRESS' => 'Rua das Flores 12',
    'BEN_BILL_CITY'    => 'Lisboa',
    'BEN_BILL_ZIP'     => '1000-100',
    'BEN_BILL_COUNTRY' => 'PT',

    // Custos lusopay
    'FEE_BEARER'   => 'ORD',                         // ORD = quem paga | TER = terceiro (enviar TER_*)
    'ORD_VAT_RATE' => '23',
];

// ===== PEDIDO =====
$body = json_encode(['formParameters' => $params], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$ch = curl_init($URL);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_HTTPHEADER     => [
        'accept: application/json',
        'Content-Type: application/json',
        'Authorization: Basic ' . base64_encode("$USER:$PASS"),
    ],
    CURLOPT_POSTFIELDS     => $body,
    // Se der erro de certificado SSL no XAMPP, descarrega https://curl.se/ca/cacert.pem
    // para C:\xampp\php\extras\ssl\ e descomenta a linha seguinte:
    // CURLOPT_CAINFO => 'C:\xampp\php\extras\ssl\cacert.pem',
]);
$resp  = curl_exec($ch);
$http  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$erro  = curl_error($ch);
curl_close($ch);

$json = json_decode((string)$resp, true);
$link = $json['content'] ?? null;
?>
<!doctype html>
<html lang="pt">
<head><meta charset="utf-8"><title>OP 30 - Pagamento ocasional</title>
<style>body{font-family:sans-serif;max-width:900px;margin:30px auto;padding:0 16px}pre{background:#eee;padding:12px;overflow:auto}a.btn{display:inline-block;background:#138a36;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none}</style>
</head>
<body>
<h2>Pay by Link - Operação 30</h2>

<?php if ($link): ?>
    <p><a class="btn" href="<?= htmlspecialchars($link) ?>" target="_blank">Abrir link de pagamento</a></p>
    <p style="word-break:break-all"><?= htmlspecialchars($link) ?></p>
<?php else: ?>
    <p style="color:#b00"><strong>Não foi gerado link.</strong> HTTP <?= $http ?> <?= htmlspecialchars($erro) ?></p>
<?php endif; ?>

<h3>Resposta</h3>
<pre><?= htmlspecialchars($resp ?: '(vazia)') ?></pre>

<h3>Pedido enviado</h3>
<pre>POST <?= htmlspecialchars($URL) ?>

<?= htmlspecialchars(json_encode(['formParameters' => $params], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
</body>
</html>
