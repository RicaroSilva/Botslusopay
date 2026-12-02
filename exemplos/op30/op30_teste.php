<?php
/**
 * Pay by Link lusopay — Operação 30 (Pagamento ocasional) — página de teste
 * Copiar para C:\xampp\htdocs\ e abrir http://localhost/op30_teste.php
 */

// ================= CONFIGURAÇÃO =================
$USER = 'o_teu_username';      // credenciais lusopay da SOFTWARE HOUSE
$PASS = 'a_tua_password';
$AMBIENTE = 'dev';             // 'dev' (testes) ou 'prod'
$CAINFO = '';                  // se der erro SSL no XAMPP: 'C:\xampp\php\extras\ssl\cacert.pem'
// ================================================

$BASE = $AMBIENTE === 'prod' ? 'https://app.lusopay.com:8443/web/api' : 'https://dev.lusopay.com:8444/web_dev/api';

$defaults = [
    'PID' => 'cliente07', 'AMT' => '45.00', 'MSG' => 'Quota condominio Dezembro 2026', 'PYM' => 'P2|P3|P5',
    'ED' => date('Y-m-d', strtotime('+15 days')), 'UF' => 'https://www.exemplo.pt/retorno',
    'PN' => 'Maria Pagadora', 'PE' => 'maria@exemplo.pt', 'VAT' => '123456789', 'PMOB' => '912345678',
    'BA' => 'Rua das Flores 12, 3A', 'BZC' => '1000-100', 'BC' => 'Lisboa', 'BCC' => 'PT',
    'BEN_NAME' => 'Condominio Rua das Flores 12', 'BEN_TYPE' => 'CICSPJ', 'BEN_VAT' => '901234567',
    'BEN_INST_SECTOR' => 'PEDIR_CODIGO_A_LUSOPAY', 'BEN_COUNTRY' => 'PT', 'BEN_NATIONALITY' => 'PT', 'BEN_RESIDENCE' => 'PT',
    'DIBAN' => 'PT50000201231234567890154', 'BEN_BIC' => 'CGDIPTPL',
    'BEN_MANAGER_NAME' => '', 'BEN_MANAGER_TAX_ID' => '', 'BEN_MANAGER_NATIONALITY' => '',
    'BEN_PEP' => 'false', 'BEN_ARI' => 'false', 'BEN_PEP_CLOSE_FAMILY' => 'false', 'BEN_PEP_RELATED' => 'false',
    'BEN_BILL_EMAIL' => 'administracao@exemplo.pt', 'BEN_BILL_ADDRESS' => 'Rua das Flores 12',
    'BEN_BILL_CITY' => 'Lisboa', 'BEN_BILL_ZIP' => '1000-100', 'BEN_BILL_COUNTRY' => 'PT',
    'FEE_BEARER' => 'ORD', 'ORD_VAT_RATE' => '23',
    'TER_VAT_RATE' => '23', 'TER_NAME' => '', 'TER_TAX_ID' => '', 'TER_COUNTRY' => 'PT', 'TER_EMAIL' => '',
    'TER_ADDRESS' => '', 'TER_CITY' => '', 'TER_ZIP' => '', 'TER_REF' => '',
];
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$v = $post ? array_map('trim', array_intersect_key($_POST, $defaults)) + $defaults : $defaults;
foreach (['BEN_PEP','BEN_ARI','BEN_PEP_CLOSE_FAMILY','BEN_PEP_RELATED'] as $k) if ($post) $v[$k] = isset($_POST[$k]) ? 'true' : 'false';
$pymSel = $post ? ($_POST['PYM_SEL'] ?? []) : explode('|', $defaults['PYM']);
$v['PYM'] = implode('|', array_intersect(['P1','P2','P3','P5','P11','P12','P13','P14'], (array)$pymSel));

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$params = $errors = $res = null;
if ($post) {
    $p = ['L' => 'pt_PT', 'CUR' => 'EUR', 'OP' => '30', 'GMR' => 'false', 'OL' => 'false',
          'OID' => 'OCAS-' . date('YmdHis') . '-' . random_int(100, 999)];
    $p['AMT'] = number_format((float)str_replace(',', '.', $v['AMT']), 2, '.', '');
    $p['ED']  = $v['ED'] ? $v['ED'] . 'T23:59:00+00:00' : '';
    foreach (['PID','MSG','PYM','UF','PN','PE','VAT','PMOB','BA','BZC','BC','BCC','BEN_NAME','BEN_TYPE','BEN_VAT',
              'BEN_INST_SECTOR','BEN_COUNTRY','BEN_NATIONALITY','BEN_RESIDENCE','DIBAN','BEN_BIC',
              'BEN_PEP','BEN_ARI','BEN_PEP_CLOSE_FAMILY','BEN_PEP_RELATED','BEN_BILL_EMAIL','BEN_BILL_ADDRESS',
              'BEN_BILL_CITY','BEN_BILL_ZIP','BEN_BILL_COUNTRY','FEE_BEARER'] as $k) $p[$k] = $v[$k];
    $p['DIBAN'] = strtoupper(str_replace(' ', '', $p['DIBAN']));
    if ($p['PMOB'] !== '') $p['PMOB_COUNTRY'] = $p['BCC'] ?: 'PT';
    if (strtoupper($v['BEN_COUNTRY']) !== 'PT') foreach (['BEN_MANAGER_NAME','BEN_MANAGER_TAX_ID','BEN_MANAGER_NATIONALITY'] as $k) $p[$k] = $v[$k];
    if ($v['FEE_BEARER'] === 'ORD') $p['ORD_VAT_RATE'] = $v['ORD_VAT_RATE'];
    else foreach (['TER_VAT_RATE','TER_REF','TER_NAME','TER_TAX_ID','TER_COUNTRY','TER_EMAIL','TER_ADDRESS','TER_CITY','TER_ZIP'] as $k) $p[$k] = $v[$k];
    $params = array_filter($p, fn($x) => $x !== '');

    // validações OP=30
    $errors = [];
    $req = ['PID','AMT','MSG','PYM','DIBAN','BEN_BIC','BEN_NAME','BEN_VAT','BEN_INST_SECTOR','BEN_COUNTRY','BEN_NATIONALITY',
            'BEN_RESIDENCE','BEN_BILL_EMAIL','BEN_BILL_ADDRESS','BEN_BILL_CITY','BEN_BILL_ZIP','BEN_BILL_COUNTRY'];
    if (strtoupper($v['BEN_COUNTRY']) !== 'PT') array_push($req, 'BEN_MANAGER_NAME','BEN_MANAGER_TAX_ID','BEN_MANAGER_NATIONALITY');
    if ($v['FEE_BEARER'] === 'ORD') $req[] = 'ORD_VAT_RATE';
    else array_push($req, 'TER_VAT_RATE','TER_NAME','TER_TAX_ID','TER_COUNTRY','TER_EMAIL','TER_ADDRESS','TER_CITY','TER_ZIP');
    foreach ($req as $k) if (!isset($params[$k])) $errors[] = "Falta preencher <code>$k</code>";
    if ((float)$p['AMT'] <= 0) $errors[] = 'O valor tem de ser maior que 0.';
    $ib = $p['DIBAN'];
    if ($ib !== '') {
        $ok = preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/', $ib);
        if ($ok) { $n = preg_replace_callback('/[A-Z]/', fn($m) => ord($m[0]) - 55, substr($ib, 4) . substr($ib, 0, 4)); $mod = 0;
                   foreach (str_split($n, 7) as $c) $mod = (int)(($mod . $c) % 97); $ok = $mod === 1; }
        if (!$ok) $errors[] = 'O IBAN de destino não é válido.';
    }
    if ($p['BEN_BIC'] !== '' && !preg_match('/^[A-Z0-9]{8}([A-Z0-9]{3})?$/', strtoupper($p['BEN_BIC']))) $errors[] = 'O BIC deve ter 8 ou 11 caracteres.';

    if (!$errors && ($_POST['action'] ?? '') === 'send') {
        $url = "$BASE/" . rawurlencode($params['PID']) . '/operations/paybylink_api_v3/run';
        $ch = curl_init($url);
        $opt = [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTPHEADER => ['accept: application/json', 'Content-Type: application/json',
                                       'Authorization: Basic ' . base64_encode("$USER:$PASS")],
                CURLOPT_POSTFIELDS => json_encode(['formParameters' => $params], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
        if ($CAINFO) $opt[CURLOPT_CAINFO] = $CAINFO;
        curl_setopt_array($ch, $opt);
        $raw = curl_exec($ch);
        $res = ['http' => curl_getinfo($ch, CURLINFO_HTTP_CODE), 'err' => curl_error($ch), 'raw' => $raw];
        curl_close($ch);
        $res['link'] = json_decode((string)$raw, true)['content'] ?? null;
    }
}

function inp($n, $label, $v, $type = 'text', $extra = '') {
    return '<div class="f"><label for="' . $n . '">' . $label . '<span>' . $n . '</span></label><input id="' . $n . '" name="' . $n . '" type="' . $type . '" value="' . h($v[$n]) . '" ' . $extra . '></div>';
}
$metodos = ['P2' => 'Multibanco', 'P3' => 'MB ficheiro', 'P5' => 'Payshop', 'P1' => 'Open Banking', 'P11' => 'Transf. imediata', 'P12' => 'Débito Direto', 'P13' => 'Wero', 'P14' => 'Pix'];
?>
<!doctype html>
<html lang="pt">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pagamento Ocasional · lusopay</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f3f5f9; --card:#fff; --ink:#152033; --muted:#6b778a; --line:#e3e8ef;
  --brand:#2f5bea; --brand-2:#6b46e5; --ok:#12925a; --ok-bg:#e9f8f0; --bad:#c62f3c; --bad-bg:#fdeef0;
  --field:#f8fafc; --radius:14px;
}
@media (prefers-color-scheme: dark){:root{
  --bg:#0e1420; --card:#161e2d; --ink:#e7ecf4; --muted:#93a0b4; --line:#26314453; --field:#1c2638;
  --ok-bg:#12342a; --bad-bg:#3a1a20; --line:#2a3548;
}}
*{box-sizing:border-box}
body{margin:0;font-family:Inter,system-ui,sans-serif;background:var(--bg);color:var(--ink);line-height:1.45}
.hero{background:linear-gradient(135deg,var(--brand),var(--brand-2));color:#fff;padding:36px 16px 90px}
.hero .in{max-width:1040px;margin:0 auto;display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap}
.hero h1{margin:0;font-size:1.9rem;font-weight:700;letter-spacing:-.02em}
.hero p{margin:6px 0 0;opacity:.85}
.pill{background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.3);padding:6px 12px;border-radius:999px;font-size:.8rem;font-weight:600}
.wrap{max-width:1040px;margin:-64px auto 40px;padding:0 16px;display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start}
@media (max-width:900px){.wrap{grid-template-columns:1fr}}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);box-shadow:0 10px 30px -18px rgba(20,30,60,.35);padding:22px;margin-bottom:18px}
.card h2{margin:0 0 4px;font-size:1.05rem;display:flex;align-items:center;gap:10px}
.card h2 .n{width:26px;height:26px;border-radius:8px;background:linear-gradient(135deg,var(--brand),var(--brand-2));color:#fff;display:grid;place-items:center;font-size:.8rem}
.card .sub{color:var(--muted);font-size:.85rem;margin:0 0 16px}
.g{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px}
.f{display:flex;flex-direction:column;gap:6px}
.f.w2{grid-column:span 2} @media (max-width:520px){.f.w2{grid-column:auto}}
label{font-size:.8rem;font-weight:600;display:flex;justify-content:space-between;gap:8px}
label span{font-family:ui-monospace,monospace;font-weight:400;color:var(--muted);font-size:.7rem}
input,select{width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:10px;background:var(--field);color:var(--ink);font:inherit;font-size:.9rem;transition:.15s}
input:focus,select:focus{outline:none;border-color:var(--brand);box-shadow:0 0 0 3px rgba(47,91,234,.18);background:var(--card)}
.amt{position:relative}.amt input{font-size:1.4rem;font-weight:700;padding-left:34px}
.amt:before{content:"€";position:absolute;left:13px;bottom:11px;font-size:1.2rem;font-weight:700;color:var(--muted)}
.chips{display:flex;flex-wrap:wrap;gap:8px}
.chip input{display:none}
.chip span{font-family:inherit;color:var(--ink);font-weight:500;display:inline-block;padding:8px 12px;border:1px solid var(--line);border-radius:999px;font-size:.82rem;cursor:pointer;background:var(--field);user-select:none}
.chip input:checked+span{background:var(--brand);border-color:var(--brand);color:#fff}
.chip.off span{color:var(--muted)}
.chip.off span{opacity:.45;cursor:not-allowed;text-decoration:line-through}
.seg{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.seg label{display:block;font-size:inherit;cursor:pointer;border:1px solid var(--line);border-radius:12px;padding:14px;background:var(--field);font-weight:500}
.seg input{display:none}
.seg b{display:block;font-size:.95rem;margin-bottom:2px}
.seg small{color:var(--muted);font-size:.78rem}
.seg input:checked+label{border-color:var(--brand);box-shadow:0 0 0 3px rgba(47,91,234,.15);background:var(--card)}
.toggles{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:10px;margin-top:14px}
.tg{display:flex;align-items:center;justify-content:space-between;gap:10px;border:1px solid var(--line);border-radius:10px;padding:10px 12px;font-size:.85rem}
.sw{position:relative;width:38px;height:22px;flex:none}.sw input{display:none}
.sw i{position:absolute;inset:0;border-radius:99px;background:#c5ccd8;transition:.2s;cursor:pointer}
.sw i:after{content:"";position:absolute;width:16px;height:16px;left:3px;top:3px;border-radius:50%;background:#fff;transition:.2s}
.sw input:checked+i{background:var(--brand)}.sw input:checked+i:after{left:19px}
.hide{display:none}
.side{position:sticky;top:16px}
.sum .row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px dashed var(--line);font-size:.88rem}
.sum .row:last-child{border:0}.sum .row span{color:var(--muted)}
.sum .big{font-size:2rem;font-weight:700;margin:4px 0 12px;letter-spacing:-.02em}
.btn{display:block;width:100%;border:0;border-radius:12px;padding:14px;font:inherit;font-weight:600;cursor:pointer;margin-top:10px;transition:.15s;text-align:center;text-decoration:none}
.btn.pri{background:linear-gradient(135deg,var(--brand),var(--brand-2));color:#fff;box-shadow:0 10px 20px -10px var(--brand)}
.btn.pri:hover{transform:translateY(-1px)}
.btn.sec{background:var(--field);color:var(--ink);border:1px solid var(--line)}
.btn.ok{background:var(--ok);color:#fff}
.alert{border-radius:var(--radius);padding:16px 18px;margin-bottom:18px;border:1px solid}
.alert.bad{background:var(--bad-bg);border-color:var(--bad);color:var(--ink)}
.alert.good{background:var(--ok-bg);border-color:var(--ok)}
.alert h3{margin:0 0 6px;font-size:1rem}
.alert ul{margin:6px 0 0;padding-left:18px}
.linkbox{display:flex;gap:8px;margin-top:10px}
.linkbox input{font-family:ui-monospace,monospace;font-size:.78rem}
.linkbox button{flex:none;border:0;border-radius:10px;padding:0 14px;background:var(--ok);color:#fff;font-weight:600;cursor:pointer}
details{margin-top:12px}summary{cursor:pointer;font-size:.85rem;color:var(--muted)}
pre{background:#0d1522;color:#cfe0f5;border-radius:10px;padding:14px;overflow:auto;font-size:.75rem;max-height:420px}
code{background:rgba(127,127,127,.15);padding:1px 5px;border-radius:5px;font-size:.85em}
.note{font-size:.78rem;color:var(--muted);margin-top:12px}
</style>
</head>
<body>
<header class="hero"><div class="in">
  <div><h1>Pagamento ocasional</h1><p>Pay by Link lusopay · Operação 30 · gerar link de pagamento</p></div>
  <span class="pill"><?= $AMBIENTE === 'prod' ? '● PRODUÇÃO' : '● AMBIENTE DE TESTES' ?></span>
</div></header>

<form method="post" class="wrap" id="frm">
<main>
  <?php if ($errors): ?>
    <div class="alert bad"><h3>Corrige antes de enviar</h3><ul><?php foreach ($errors as $e) echo "<li>$e</li>"; ?></ul></div>
  <?php endif; ?>

  <?php if ($res): ?>
    <?php if ($res['link']): ?>
      <div class="alert good"><h3>✓ Link de pagamento gerado</h3>
        Envia este link a quem vai pagar.
        <div class="linkbox"><input id="lnk" readonly value="<?= h($res['link']) ?>"><button type="button" onclick="navigator.clipboard.writeText(document.getElementById('lnk').value);this.textContent='Copiado!'">Copiar</button></div>
        <a class="btn ok" href="<?= h($res['link']) ?>" target="_blank" rel="noopener">Abrir página de pagamento →</a>
        <details><summary>Ver resposta da API</summary><pre><?= h($res['raw']) ?></pre></details>
      </div>
    <?php else: ?>
      <div class="alert bad"><h3>Não foi gerado link</h3>
        HTTP <?= h($res['http']) ?><?= $res['err'] ? ' · ' . h($res['err']) : '' ?>
        <pre><?= h($res['raw'] ?: '(resposta vazia)') ?></pre>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($params && !$errors && !$res): ?>
    <div class="card"><h2>Pré-visualização do pedido</h2>
      <p class="sub">POST <?= h("$BASE/{$params['PID']}/operations/paybylink_api_v3/run") ?></p>
      <pre><?= h(json_encode(['formParameters' => $params], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
    </div>
  <?php endif; ?>

  <section class="card"><h2><span class="n">1</span>Pagamento</h2><p class="sub">Valor, descritivo e métodos disponíveis para quem paga.</p>
    <div class="g">
      <div class="f amt"><label for="AMT">Valor<span>AMT</span></label><input id="AMT" name="AMT" value="<?= h($v['AMT']) ?>" inputmode="decimal"></div>
      <?= inp('MSG', 'Descritivo', $v) ?>
      <?= inp('ED', 'Data limite', $v, 'date') ?>
      <?= inp('PID', 'ID público do cliente', $v) ?>
      <div class="f w2"><?= str_replace('class="f"', '', inp('UF', 'URL de retorno', $v, 'url')) ?></div>
    </div>
    <div class="f" style="margin-top:16px"><label>Métodos de pagamento<span>PYM</span></label>
      <div class="chips">
        <?php foreach ($metodos as $c => $n): ?>
          <label class="chip"><input type="checkbox" name="PYM_SEL[]" value="<?= $c ?>" <?= in_array($c, (array)$pymSel) ? 'checked' : '' ?>><span><?= $n ?></span></label>
        <?php endforeach; ?>
        <?php foreach (['MB Way', 'Cartão', 'Apple Pay', 'Google Pay'] as $n): ?><span class="chip off"><span><?= $n ?></span></span><?php endforeach; ?>
      </div>
      <p class="note">MB Way, cartões, Apple Pay e Google Pay não são permitidos em pagamentos ocasionais.</p>
    </div>
  </section>

  <section class="card"><h2><span class="n">2</span>Quem paga <small style="color:var(--muted);font-weight:400">· Ordenante</small></h2>
    <p class="sub">Opcional — se ficar vazio, o Pay by Link pede estes dados no formulário de pagamento.</p>
    <div class="g">
      <?= inp('PN', 'Nome', $v) ?><?= inp('VAT', 'NIF', $v) ?><?= inp('PE', 'E-mail', $v, 'email') ?><?= inp('PMOB', 'Telemóvel', $v, 'tel') ?>
      <?= inp('BA', 'Morada', $v) ?><?= inp('BZC', 'Código postal', $v) ?><?= inp('BC', 'Cidade', $v) ?><?= inp('BCC', 'País', $v, 'text', 'maxlength="2"') ?>
    </div>
  </section>

  <section class="card"><h2><span class="n">3</span>Quem recebe <small style="color:var(--muted);font-weight:400">· Beneficiário</small></h2>
    <p class="sub">Para onde vai o dinheiro e identificação do beneficiário.</p>
    <div class="g">
      <?= inp('BEN_NAME', 'Nome / denominação', $v) ?><?= inp('BEN_VAT', 'NIF', $v) ?>
      <div class="f"><label for="BEN_TYPE">Tipo<span>BEN_TYPE</span></label><select id="BEN_TYPE" name="BEN_TYPE">
        <?php foreach (['PS' => 'Pessoa singular', 'PC' => 'Pessoa coletiva', 'CICSPJ' => 'Sem personalidade jurídica'] as $c => $n) echo '<option value="' . $c . '"' . ($v['BEN_TYPE'] === $c ? ' selected' : '') . ">$n</option>"; ?>
      </select></div>
      <?= inp('BEN_INST_SECTOR', 'Setor institucional', $v) ?>
      <div class="f w2"><?= str_replace('class="f"', '', inp('DIBAN', 'IBAN de destino', $v)) ?></div>
      <?= inp('BEN_BIC', 'BIC / SWIFT', $v) ?>
      <?= inp('BEN_COUNTRY', 'País fiscal', $v, 'text', 'maxlength="2"') ?><?= inp('BEN_NATIONALITY', 'Nacionalidade', $v, 'text', 'maxlength="2"') ?><?= inp('BEN_RESIDENCE', 'Residência', $v, 'text', 'maxlength="2"') ?>
    </div>
    <div id="mgr" class="g <?= strtoupper($v['BEN_COUNTRY']) === 'PT' ? 'hide' : '' ?>" style="margin-top:14px">
      <?= inp('BEN_MANAGER_NAME', 'Nome do representante', $v) ?><?= inp('BEN_MANAGER_TAX_ID', 'NIF do representante', $v) ?><?= inp('BEN_MANAGER_NATIONALITY', 'Nacionalidade repr.', $v, 'text', 'maxlength="2"') ?>
    </div>
    <div class="toggles">
      <?php foreach (['BEN_PEP' => 'Pessoa politicamente exposta', 'BEN_ARI' => 'Autorização residência (ARI)', 'BEN_PEP_CLOSE_FAMILY' => 'Familiar próximo de PEP', 'BEN_PEP_RELATED' => 'Relacionado com PEP'] as $k => $n): ?>
        <div class="tg"><?= $n ?><label class="sw"><input type="checkbox" name="<?= $k ?>" <?= $v[$k] === 'true' ? 'checked' : '' ?>><i></i></label></div>
      <?php endforeach; ?>
    </div>
    <p class="sub" style="margin:18px 0 10px"><b style="color:var(--ink)">Dados administrativos</b></p>
    <div class="g">
      <?= inp('BEN_BILL_EMAIL', 'E-mail', $v, 'email') ?><?= inp('BEN_BILL_ADDRESS', 'Morada', $v) ?><?= inp('BEN_BILL_CITY', 'Cidade', $v) ?>
      <?= inp('BEN_BILL_ZIP', 'Código postal', $v) ?><?= inp('BEN_BILL_COUNTRY', 'País', $v, 'text', 'maxlength="2"') ?>
    </div>
  </section>

  <section class="card"><h2><span class="n">4</span>A quem se faturam os custos</h2><p class="sub">Quem suporta a comissão lusopay. Não muda quem paga nem quem recebe.</p>
    <div class="seg">
      <div><input type="radio" id="fo" name="FEE_BEARER" value="ORD" <?= $v['FEE_BEARER'] === 'ORD' ? 'checked' : '' ?>><label for="fo"><b>Quem paga</b><small>ORD · fatura ao ordenante</small></label></div>
      <div><input type="radio" id="ft" name="FEE_BEARER" value="TER" <?= $v['FEE_BEARER'] === 'TER' ? 'checked' : '' ?>><label for="ft"><b>Um terceiro</b><small>TER · fatura a outra entidade</small></label></div>
    </div>
    <div id="ord" class="g <?= $v['FEE_BEARER'] === 'ORD' ? '' : 'hide' ?>" style="margin-top:14px"><?= inp('ORD_VAT_RATE', 'IVA (%)', $v) ?></div>
    <div id="ter" class="g <?= $v['FEE_BEARER'] === 'TER' ? '' : 'hide' ?>" style="margin-top:14px">
      <?= inp('TER_NAME', 'Nome', $v) ?><?= inp('TER_TAX_ID', 'NIF', $v) ?><?= inp('TER_EMAIL', 'E-mail', $v, 'email') ?><?= inp('TER_VAT_RATE', 'IVA (%)', $v) ?>
      <?= inp('TER_ADDRESS', 'Morada', $v) ?><?= inp('TER_CITY', 'Cidade', $v) ?><?= inp('TER_ZIP', 'Código postal', $v) ?><?= inp('TER_COUNTRY', 'País', $v, 'text', 'maxlength="2"') ?>
      <?= inp('TER_REF', 'Referência (opcional)', $v) ?>
    </div>
  </section>
</main>

<aside class="side">
  <div class="card sum"><h2>Resumo</h2>
    <div class="big" id="sAmt">€ <?= h(number_format((float)str_replace(',', '.', $v['AMT']), 2, ',', ' ')) ?></div>
    <div class="row"><span>Paga</span><b id="sPn"><?= h($v['PN'] ?: '—') ?></b></div>
    <div class="row"><span>Recebe</span><b id="sBen"><?= h($v['BEN_NAME']) ?></b></div>
    <div class="row"><span>Custos faturados a</span><b id="sFee"><?= $v['FEE_BEARER'] === 'ORD' ? 'Quem paga' : 'Terceiro' ?></b></div>
    <div class="row"><span>Operação</span><b>30 · Ocasional</b></div>
    <button class="btn pri" name="action" value="send">Gerar link de pagamento</button>
    <button class="btn sec" name="action" value="preview">Pré-visualizar JSON</button>
    <p class="note">O pedido é enviado do servidor (PHP), com as credenciais configuradas no topo do ficheiro.</p>
  </div>
</aside>
</form>

<script>
const $ = s => document.querySelector(s);
const eur = x => '€ ' + (parseFloat(String(x).replace(',', '.')) || 0).toLocaleString('pt-PT', {minimumFractionDigits: 2, maximumFractionDigits: 2});
$('#AMT').addEventListener('input', e => $('#sAmt').textContent = eur(e.target.value));
$('#PN').addEventListener('input', e => $('#sPn').textContent = e.target.value || '—');
$('#BEN_NAME').addEventListener('input', e => $('#sBen').textContent = e.target.value || '—');
document.querySelectorAll('[name=FEE_BEARER]').forEach(r => r.addEventListener('change', () => {
  const ter = $('#ft').checked;
  $('#ter').classList.toggle('hide', !ter); $('#ord').classList.toggle('hide', ter);
  $('#sFee').textContent = ter ? 'Terceiro' : 'Quem paga';
}));
$('#BEN_COUNTRY').addEventListener('input', e => $('#mgr').classList.toggle('hide', e.target.value.trim().toUpperCase() === 'PT'));
</script>
</body>
</html>
