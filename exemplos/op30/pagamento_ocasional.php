<?php
/**
 * Pagamentos ocasionais via Pay by Link lusopay - Operação 30 (Transação Ocasional)
 * Os valores por defeito são um exemplo (quota de condomínio); muda-os conforme o pagamento.
 *
 *   Ordenante    = quem paga (com FEE_BEARER=ORD é a ele que são faturados os custos lusopay)
 *   Beneficiário = quem recebe os fundos no IBAN indicado em DIBAN
 *   Terceiro     = (opcional) quem suporta os custos quando FEE_BEARER=TER
 *
 * Correr localmente:  php -S localhost:8000   e abrir http://localhost:8000/pagamento_ocasional.php
 * Credenciais: variáveis de ambiente LUSOPAY_USER / LUSOPAY_PASS (da SOFTWARE HOUSE) ou editar abaixo.
 */

const LUSOPAY_ENV = 'dev'; // 'dev' ou 'prod'
$CONFIG = [
    'user' => getenv('LUSOPAY_USER') ?: 'o_teu_username',
    'pass' => getenv('LUSOPAY_PASS') ?: 'a_tua_password',
    'base' => LUSOPAY_ENV === 'prod'
        ? 'https://app.lusopay.com:8443/web/api'
        : 'https://dev.lusopay.com:8444/web_dev/api',
];

// Valores por defeito de exemplo (dados fictícios: quota de condomínio)
$defaults = [
    // Pedido
    'PID' => getenv('LUSOPAY_PID') ?: 'cliente07',   // Identificador Público de Conta do teu cliente
    'AMT' => '45.00',
    'MSG' => 'Quota condominio Dezembro 2026 - Fracao 3A',
    'PYM' => 'P2|P3|P5',
    'ED'  => date('Y-m-d', strtotime('+15 days')),
    'UF'  => 'https://www.exemplo.pt/lusopay/retorno',

    // Ordenante (quem paga) - com FEE_BEARER=ORD é a ele que se fatura
    'PN' => 'Maria Condomina', 'PE' => 'maria@exemplo.pt', 'VAT' => '123456789',
    'BA' => 'Rua das Flores 12, 3A', 'BZC' => '1000-100', 'BC' => 'Lisboa', 'BCC' => 'PT',
    'PMOB' => '912345678', 'PMOB_COUNTRY' => 'PT',

    // Beneficiário (quem recebe)
    'BEN_NAME' => 'Condominio do Edificio Rua das Flores 12',
    'BEN_TYPE' => 'CICSPJ',
    'BEN_VAT' => '901234567',
    'BEN_CAE' => '',
    'BEN_COUNTRY' => 'PT', 'BEN_NATIONALITY' => 'PT', 'BEN_RESIDENCE' => 'PT',
    'BEN_INST_SECTOR' => 'PEDIR_CODIGO_A_LUSOPAY',
    'DIBAN' => 'PT50000201231234567890154', 'BEN_BIC' => 'CGDIPTPL',
    'BEN_MANAGER_NAME' => '', 'BEN_MANAGER_TAX_ID' => '', 'BEN_MANAGER_NATIONALITY' => '',
    'BEN_PEP' => 'false', 'BEN_ARI' => 'false', 'BEN_PEP_CLOSE_FAMILY' => 'false', 'BEN_PEP_RELATED' => 'false',
    'BEN_BILL_EMAIL' => 'administracao@condominio-flores12.pt',
    'BEN_BILL_ADDRESS' => 'Rua das Flores 12', 'BEN_BILL_CITY' => 'Lisboa',
    'BEN_BILL_ZIP' => '1000-100', 'BEN_BILL_COUNTRY' => 'PT',

    // Custos
    'FEE_BEARER' => 'ORD', 'ORD_VAT_RATE' => '23',
    'TER_VAT_RATE' => '23', 'TER_REF' => '', 'TER_NAME' => '', 'TER_TAX_ID' => '', 'TER_COUNTRY' => 'PT',
    'TER_EMAIL' => '', 'TER_ADDRESS' => '', 'TER_CITY' => '', 'TER_ZIP' => '',
];

$v = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? array_map('trim', array_intersect_key($_POST, $defaults)) + $defaults
    : $defaults;

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/** Monta o formParameters a partir do formulário. */
function buildParams(array $v): array {
    $p = [
        'L' => 'pt_PT', 'CUR' => 'EUR', 'OP' => '30', 'GMR' => 'false', 'OL' => 'false',
        'OID' => 'OCAS-' . date('YmdHis') . '-' . random_int(100, 999),   // OID+PID único
        'PID' => $v['PID'],
        'AMT' => number_format((float)str_replace(',', '.', $v['AMT']), 2, '.', ''),
        'MSG' => $v['MSG'], 'PYM' => $v['PYM'], 'UF' => $v['UF'],
        'ED'  => $v['ED'] ? $v['ED'] . 'T23:59:00+00:00' : '',
    ];
    $copy = ['PN','PE','VAT','BA','BZC','BC','BCC','PMOB','PMOB_COUNTRY',
             'DIBAN','BEN_BIC','BEN_NAME','BEN_TYPE','BEN_VAT','BEN_CAE','BEN_COUNTRY','BEN_NATIONALITY',
             'BEN_RESIDENCE','BEN_INST_SECTOR','BEN_PEP','BEN_ARI','BEN_PEP_CLOSE_FAMILY','BEN_PEP_RELATED',
             'BEN_BILL_EMAIL','BEN_BILL_ADDRESS','BEN_BILL_CITY','BEN_BILL_ZIP','BEN_BILL_COUNTRY','FEE_BEARER'];
    foreach ($copy as $k) $p[$k] = $v[$k];
    $p['DIBAN'] = strtoupper(str_replace(' ', '', $p['DIBAN']));

    if ($v['BEN_COUNTRY'] !== 'PT') {
        foreach (['BEN_MANAGER_NAME','BEN_MANAGER_TAX_ID','BEN_MANAGER_NATIONALITY'] as $k) $p[$k] = $v[$k];
    }
    if ($v['FEE_BEARER'] === 'ORD') {
        $p['ORD_VAT_RATE'] = $v['ORD_VAT_RATE'];
    } else {
        foreach (['TER_VAT_RATE','TER_REF','TER_NAME','TER_TAX_ID','TER_COUNTRY','TER_EMAIL','TER_ADDRESS','TER_CITY','TER_ZIP'] as $k) $p[$k] = $v[$k];
    }
    return array_filter($p, fn($x) => $x !== '');   // não envia campos facultativos vazios
}

/** Validações do manual para OP=30. */
function validate(array $p): array {
    $err = [];
    $req = ['PID','AMT','MSG','PYM','DIBAN','BEN_BIC','BEN_NAME','BEN_COUNTRY','BEN_VAT','BEN_INST_SECTOR',
            'BEN_NATIONALITY','BEN_RESIDENCE','BEN_PEP','BEN_ARI','BEN_PEP_CLOSE_FAMILY','BEN_PEP_RELATED',
            'BEN_BILL_EMAIL','BEN_BILL_ADDRESS','BEN_BILL_CITY','BEN_BILL_ZIP','BEN_BILL_COUNTRY','FEE_BEARER'];
    if (($p['BEN_COUNTRY'] ?? '') !== 'PT') array_push($req, 'BEN_MANAGER_NAME','BEN_MANAGER_TAX_ID','BEN_MANAGER_NATIONALITY');
    if (($p['FEE_BEARER'] ?? '') === 'ORD') $req[] = 'ORD_VAT_RATE';
    else array_push($req, 'TER_VAT_RATE','TER_NAME','TER_TAX_ID','TER_COUNTRY','TER_EMAIL','TER_ADDRESS','TER_CITY','TER_ZIP');
    foreach ($req as $k) if (!isset($p[$k])) $err[] = "Campo obrigatório em falta: $k";

    if ((float)($p['AMT'] ?? 0) <= 0) $err[] = 'AMT tem de ser maior que 0.';
    $bad = array_intersect(explode('|', $p['PYM'] ?? ''), ['P4','P7','P8','P9']);
    if ($bad) $err[] = 'Métodos não permitidos em OP=30 (MB Way/Cartão/Apple Pay/Google Pay): ' . implode(',', $bad);
    if (isset($p['DIBAN']) && !ibanValid($p['DIBAN'])) $err[] = 'DIBAN não é um IBAN válido.';
    if (isset($p['BEN_BIC']) && !preg_match('/^[A-Z0-9]{8}([A-Z0-9]{3})?$/', $p['BEN_BIC'])) $err[] = 'BEN_BIC deve ter 8 ou 11 caracteres.';
    foreach (['PE','BEN_BILL_EMAIL','TER_EMAIL'] as $k)
        if (isset($p[$k]) && !filter_var($p[$k], FILTER_VALIDATE_EMAIL)) $err[] = "$k não é um e-mail válido.";
    return $err;
}

function ibanValid(string $iban): bool {
    if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/', $iban)) return false;
    $s = substr($iban, 4) . substr($iban, 0, 4);
    $n = preg_replace_callback('/[A-Z]/', fn($m) => (string)(ord($m[0]) - 55), $s);
    $mod = 0;
    foreach (str_split($n, 7) as $chunk) $mod = (int)(($mod . $chunk) % 97);
    return $mod === 1;
}

/** Chamada à REST API lusopay. */
function callLusopay(array $cfg, array $params): array {
    $url = $cfg['base'] . '/' . rawurlencode($params['PID']) . '/operations/paybylink_api_v3/run';
    $body = json_encode(['formParameters' => $params], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            'accept: application/json', 'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($cfg['user'] . ':' . $cfg['pass']),
        ],
        CURLOPT_POSTFIELDS => $body,
    ]);
    $raw = curl_exec($ch);
    $res = ['url' => $url, 'http' => curl_getinfo($ch, CURLINFO_HTTP_CODE), 'raw' => $raw,
            'error' => $raw === false ? curl_error($ch) : null];
    curl_close($ch);
    $res['json'] = $raw ? json_decode($raw, true) : null;
    return $res;
}

$params = $errors = $result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $params = buildParams($v);
    $errors = validate($params);
    if (!$errors && ($_POST['action'] ?? '') === 'send') $result = callLusopay($CONFIG, $params);
}

function field($name, $label, $v, $type = 'text') {
    echo '<label>' . h($label) . ' <small>' . h($name) . '</small><input type="' . $type . '" name="' . h($name) . '" value="' . h($v[$name]) . '"></label>';
}
function select($name, $label, $v, array $opts) {
    echo '<label>' . h($label) . ' <small>' . h($name) . '</small><select name="' . h($name) . '">';
    foreach ($opts as $val => $txt) echo '<option value="' . h($val) . '"' . ($v[$name] === (string)$val ? ' selected' : '') . '>' . h($txt) . '</option>';
    echo '</select></label>';
}
$bool = ['false' => 'Não', 'true' => 'Sim'];
?>
<!doctype html>
<html lang="pt">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pagamentos Ocasionais – Pay by Link OP 30</title>
<style>
  body { font-family: system-ui, sans-serif; background: #f4f6f8; color: #1d2733; margin: 0; padding: 24px 16px; }
  .wrap { max-width: 980px; margin: 0 auto; }
  h1 { font-size: 1.4rem; margin: 0 0 4px; }
  p.lead { color: #5a6775; margin: 0 0 20px; }
  fieldset { background: #fff; border: 1px solid #dde3ea; border-radius: 10px; margin: 0 0 16px; padding: 16px; }
  legend { font-weight: 600; padding: 0 6px; }
  .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; }
  label { display: flex; flex-direction: column; font-size: .85rem; gap: 4px; }
  label small { color: #8a96a3; font-family: monospace; font-size: .72rem; }
  input, select { padding: 8px; border: 1px solid #c8d1db; border-radius: 6px; font-size: .9rem; }
  .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 20px; }
  button { padding: 10px 18px; border: 0; border-radius: 6px; font-size: .95rem; cursor: pointer; }
  .primary { background: #0b6bcb; color: #fff; } .secondary { background: #e3e8ee; }
  .box { background: #fff; border: 1px solid #dde3ea; border-radius: 10px; padding: 16px; margin-bottom: 16px; }
  .err { border-color: #e0a3a3; background: #fff5f5; } .ok { border-color: #9fd3a9; background: #f3fbf4; }
  pre { background: #0f1720; color: #d7e1ea; padding: 12px; border-radius: 6px; overflow: auto; font-size: .8rem; }
  .paylink { display: inline-block; margin-top: 8px; background: #138a36; color: #fff; padding: 10px 16px; border-radius: 6px; text-decoration: none; }
  .note { font-size: .82rem; color: #5a6775; }
  #ter { display: <?= $v['FEE_BEARER'] === 'TER' ? 'block' : 'none' ?>; }
  #mgr { display: <?= $v['BEN_COUNTRY'] !== 'PT' ? 'block' : 'none' ?>; }
</style>
</head>
<body>
<div class="wrap">
  <h1>Pagamentos ocasionais</h1>
  <p class="lead">Pay by Link lusopay · Operação 30 (Transação Ocasional) · ambiente <strong><?= h(LUSOPAY_ENV) ?></strong></p>

  <?php if ($errors): ?>
    <div class="box err"><strong>Erros de validação:</strong><ul><?php foreach ($errors as $e) echo '<li>' . h($e) . '</li>'; ?></ul></div>
  <?php endif; ?>

  <?php if ($result): ?>
    <?php $link = $result['json']['content'] ?? null; ?>
    <div class="box <?= $link ? 'ok' : 'err' ?>">
      <strong>Resposta da API</strong> — HTTP <?= h($result['http']) ?>
      <?php if ($result['error']): ?><p>Erro cURL: <?= h($result['error']) ?></p><?php endif; ?>
      <?php if ($link): ?>
        <p>Link de pagamento gerado. Envia-o a quem vai pagar:</p>
        <a class="paylink" href="<?= h($link) ?>" target="_blank" rel="noopener">Abrir página de pagamento</a>
        <p class="note" style="word-break: break-all"><?= h($link) ?></p>
      <?php endif; ?>
      <pre><?= h($result['raw'] ?: '(sem corpo)') ?></pre>
    </div>
  <?php endif; ?>

  <?php if ($params && !$errors): ?>
    <div class="box">
      <strong>Pedido</strong> <span class="note">POST <?= h($CONFIG['base'] . '/' . $params['PID'] . '/operations/paybylink_api_v3/run') ?></span>
      <pre><?= h(json_encode(['formParameters' => $params], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
    </div>
  <?php endif; ?>

  <form method="post">
    <fieldset><legend>Pedido</legend><div class="grid">
      <?php field('PID', 'ID público da conta do cliente', $v); field('AMT', 'Valor (€)', $v); field('MSG', 'Descritivo', $v);
            field('PYM', 'Métodos (sem P4/P7/P8/P9)', $v); field('ED', 'Data limite', $v, 'date'); field('UF', 'URL de retorno', $v, 'url'); ?>
    </div></fieldset>

    <fieldset><legend>Ordenante — quem paga</legend><div class="grid">
      <?php field('PN', 'Nome', $v); field('PE', 'E-mail', $v, 'email'); field('VAT', 'NIF', $v);
            field('BA', 'Morada', $v); field('BZC', 'Código postal', $v); field('BC', 'Cidade', $v); field('BCC', 'País', $v);
            field('PMOB', 'Telemóvel', $v); field('PMOB_COUNTRY', 'País do telemóvel', $v); ?>
    </div>
    <p class="note">Se os deixares em branco, o Pay by Link pede-os ao ordenante no formulário de pagamento.</p></fieldset>

    <fieldset><legend>Beneficiário — quem recebe</legend><div class="grid">
      <?php field('BEN_NAME', 'Denominação', $v);
            select('BEN_TYPE', 'Tipo', $v, ['CICSPJ' => 'CICSPJ – sem personalidade jurídica', 'PC' => 'PC – Pessoa Coletiva', 'PS' => 'PS – Pessoa Singular']);
            field('BEN_VAT', 'NIF', $v); field('BEN_CAE', 'CAE (facultativo)', $v); field('BEN_INST_SECTOR', 'Setor institucional', $v);
            field('BEN_COUNTRY', 'País fiscal', $v); field('BEN_NATIONALITY', 'Nacionalidade', $v); field('BEN_RESIDENCE', 'Residência', $v);
            field('DIBAN', 'IBAN de destino', $v); field('BEN_BIC', 'BIC/SWIFT', $v);
            select('BEN_PEP', 'PEP', $v, $bool); select('BEN_ARI', 'ARI', $v, $bool);
            select('BEN_PEP_CLOSE_FAMILY', 'Familiar de PEP', $v, $bool); select('BEN_PEP_RELATED', 'Relacionado com PEP', $v, $bool);
            field('BEN_BILL_EMAIL', 'E-mail administrativo', $v, 'email'); field('BEN_BILL_ADDRESS', 'Morada administrativa', $v);
            field('BEN_BILL_CITY', 'Cidade', $v); field('BEN_BILL_ZIP', 'Código postal', $v); field('BEN_BILL_COUNTRY', 'País', $v); ?>
    </div>
    <div id="mgr"><p class="note">BEN_COUNTRY ≠ PT: dados do gerente/representante obrigatórios.</p><div class="grid">
      <?php field('BEN_MANAGER_NAME', 'Nome do representante', $v); field('BEN_MANAGER_TAX_ID', 'NIF do representante', $v);
            field('BEN_MANAGER_NATIONALITY', 'Nacionalidade do representante', $v); ?>
    </div></div></fieldset>

    <fieldset><legend>Quem suporta os custos lusopay (a quem se fatura)</legend><div class="grid">
      <?php select('FEE_BEARER', 'Responsável', $v, ['ORD' => 'ORD – Ordenante (quem paga)', 'TER' => 'TER – Terceiro']);
            field('ORD_VAT_RATE', 'IVA se ORD (%)', $v); ?>
    </div>
    <div id="ter"><div class="grid" style="margin-top:12px">
      <?php field('TER_VAT_RATE', 'IVA se TER (%)', $v); field('TER_REF', 'Referência', $v); field('TER_NAME', 'Nome', $v);
            field('TER_TAX_ID', 'NIF', $v); field('TER_COUNTRY', 'País', $v); field('TER_EMAIL', 'E-mail', $v, 'email');
            field('TER_ADDRESS', 'Morada', $v); field('TER_CITY', 'Cidade', $v); field('TER_ZIP', 'Código postal', $v); ?>
    </div></div></fieldset>

    <div class="actions">
      <button class="secondary" name="action" value="preview">Pré-visualizar JSON</button>
      <button class="primary" name="action" value="send">Gerar link de pagamento</button>
    </div>
  </form>
</div>
<script>
  const fb = document.querySelector('[name=FEE_BEARER]'), co = document.querySelector('[name=BEN_COUNTRY]');
  fb.addEventListener('change', () => document.getElementById('ter').style.display = fb.value === 'TER' ? 'block' : 'none');
  co.addEventListener('input', () => document.getElementById('mgr').style.display = co.value.trim().toUpperCase() !== 'PT' ? 'block' : 'none');
</script>
</body>
</html>
