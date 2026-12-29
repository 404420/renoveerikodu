<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_brand.php';
require_admin();
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
$db = admin_db();
$err = '';
$check = null;
$checkContent = '';
$pending = null;
try {
    rk_brand_schema($db);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $op = (string)($_POST['operation'] ?? '');
        if ($op === 'publish') {
            rk_brand_publish($db, (int)($_POST['expected_revision'] ?? 0), $_POST, (string)($_POST['note'] ?? ''));
            $_SESSION['rk_brand_notice'] = 'Uus brändiversioon avaldatud.';
        } elseif ($op === 'restore') {
            rk_brand_restore($db, (int)($_POST['expected_revision'] ?? 0), (int)($_POST['revision'] ?? 0));
            $_SESSION['rk_brand_notice'] = 'Varasem versioon taastatud uue versioonina.';
        } elseif ($op === 'issue') {
            $role = (string)($_POST['role'] ?? '');
            $_SESSION['rk_brand_one_time_token'] = ['role' => $role, 'token' => rk_brand_issue($db, $role)];
            $_SESSION['rk_brand_notice'] = 'Uus võti loodud. Eelmine võti (kui oli) enam ei kehti.';
        } elseif ($op === 'revoke') {
            rk_brand_revoke($db, (string)($_POST['role'] ?? ''));
            $_SESSION['rk_brand_notice'] = 'Agendi ligipääs tühistatud.';
        } elseif ($op === 'check') {
            $checkContent = (string)($_POST['content'] ?? '');
            $check = rk_brand_validate(rk_brand_current($db)['profile'], $checkContent);
        } else {
            throw new InvalidArgumentException('Tundmatu toiming.');
        }
        if ($op !== 'check') {
            header('Location: brand.php#' . (in_array($op, ['issue','revoke'], true) ? 'agents' : 'profile'), true, 303); exit;
        }
    }
} catch (InvalidArgumentException $e) {
    $err = $e->getMessage();
    if (($_POST['operation'] ?? '') === 'publish') $pending = $_POST;
} catch (Throwable $e) {
    $err = 'Brändimoodul ei saanud andmebaasi toimingut lõpule viia. Kontrolli migratsiooni ja serverit.';
    error_log('RK Brand module: ' . get_class($e));
}
try {
    $current = rk_brand_current($db);
    $history = $db->query('SELECT id,change_note,created_at FROM rk_brand_revisions ORDER BY id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);
    $agents = $db->query('SELECT role_key,issued_at,expires_at,context_at,context_revision,check_at,check_revision,check_status,(token_hash IS NOT NULL AND expires_at>NOW()) AS active FROM rk_brand_agents')->fetchAll(PDO::FETCH_ASSOC);
    $agents = array_column($agents, null, 'role_key');
} catch (Throwable $e) {
    $current = null; $history = []; $agents = [];
    if ($err === '') $err = 'Brändimoodul ei ole kättesaadav.';
}
$notice = $_SESSION['rk_brand_notice'] ?? '';
$oneTime = $_SESSION['rk_brand_one_time_token'] ?? null;
unset($_SESSION['rk_brand_notice'], $_SESSION['rk_brand_one_time_token']);
$profile = $current['profile'] ?? rk_brand_defaults();
if ($pending) foreach (rk_brand_fields() as $key => $label) if (isset($pending[$key]) && is_scalar($pending[$key])) $profile[$key] = $pending[$key];
function bc($value): string {return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');}
?>
<!doctype html>
<html lang="et">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Brand Intelligence – RK Meistrid</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6f7;color:#17202a;font:15px/1.5 Arial,Helvetica,sans-serif}
a{color:#087b65}header{background:#17202a;color:#fff;padding:19px max(20px,calc((100vw - 1200px)/2));display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
header a{color:white;text-decoration:none;font-weight:bold}header h1{font-size:21px;margin:0}main{max-width:1240px;margin:auto;padding:20px}
nav{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px}nav a{border:1px solid #d5dfe2;background:#fff;padding:10px 15px;border-radius:6px;color:#17202a;text-decoration:none;font-weight:bold}
.hero,.panel{background:#fff;border:1px solid #dae2e5;border-radius:10px;padding:22px;margin-bottom:16px}
.hero{display:flex;gap:24px;align-items:center;border-left:5px solid #087b65}.hero img{width:125px;height:auto;object-fit:contain;flex-shrink:0}.hero h2,.panel h2{margin:0 0 7px;font-size:23px}.hero p,.muted{color:#53636b;margin:4px 0}
.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}.field{display:flex;flex-direction:column;gap:5px}.wide{grid-column:1/-1}
label{font-weight:bold;font-size:14px}input,textarea{width:100%;border:1px solid #bfcbd1;border-radius:6px;padding:11px;font:inherit;color:inherit;background:#fff}textarea{min-height:95px;resize:vertical}input:focus,textarea:focus,a:focus,button:focus{outline:2px solid #a84400;outline-offset:2px}
button,.button{background:#087b65;color:#fff;border:1px solid #087b65;border-radius:6px;font:inherit;font-weight:bold;padding:10px 15px;cursor:pointer;text-decoration:none;display:inline-block}button.secondary{background:#fff;color:#17202a;border-color:#aab8bf}button.danger{background:#fff;color:#a52621;border-color:#d4a19e}
.actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:12px}.actions form{margin:0}.status{display:inline-block;border-radius:999px;padding:4px 10px;background:#eef2f4;color:#344054;font-weight:bold;font-size:12px}.ok{background:#e2f5ea;color:#136b45}.warn{background:#fff2d6;color:#805000}.bad{background:#fff0ee;color:#a52621}
.notice{padding:12px 15px;border:1px solid #9ed5bd;border-radius:6px;margin-bottom:12px;background:#e2f5ea}.notice.bad{border-color:#e0aaa6;background:#fff0ee}.agents{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.agent{border:1px solid #dae2e5;border-radius:8px;padding:15px}.agent h3{margin:0 0 5px;font-size:17px}.agent p{margin:8px 0}.history{width:100%;border-collapse:collapse}.history td,.history th{padding:9px 5px;border-bottom:1px solid #e4e9ec;text-align:left;overflow-wrap:anywhere}code{overflow-wrap:anywhere}.token{width:100%;font-family:monospace}.small{font-size:13px}.rowline{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
@media(max-width:700px){main{padding:12px}.hero,.panel{padding:16px}.hero{align-items:flex-start;gap:12px}.hero img{width:76px}.agents,.grid{grid-template-columns:1fr}.wide{grid-column:auto}.history th:nth-child(2),.history td:nth-child(2){font-size:12px}.actions button{width:auto}.hero h2{font-size:20px}}
</style></head>
<body><header><div><h1>Brand Intelligence</h1><span>RK Meistrid OÜ · Living CVI</span></div><div class="rowline"><a href="index.php">← Adminipaneel</a><a href="logout.php">Logi välja</a></div></header>
<main>
<nav aria-label="Brändimooduli vaated"><a href="#profile">Brändijuhend</a><a href="#agents">Agendid</a><a href="#check">Sisukontroll</a><a href="#history">Versioonid</a><a href="index.php?view=price-list">Hinnakiri ↗</a></nav>
<?php if($notice):?><div class="notice" role="status"><?=bc($notice)?></div><?php endif;?>
<?php if($err):?><div class="notice bad" role="alert"><?=bc($err)?></div><?php endif;?>
<?php if($current):?>
<section class="hero"><img src="../images/logo-256.webp" alt="Renoveeri Kodu logo"><div><div class="rowline"><span class="status ok">Aktiivne v<?= $current['revision'] ?></span><span class="muted small"><?=bc($current['published_at'])?></span></div><h2>Üks bränd kõigis kanalites</h2><p><?=bc($current['profile']['taglines'])?></p><p class="small">Hinnakiri pärineb olemasolevast admini hinnakirjast. Brändijuhendi muutmine ei käivita kampaaniat ega muuda olemasolevaid pakkumisi.</p></div></section>
<section class="panel" id="profile"><h2>Brändijuhend</h2><p class="muted">Salvestamine avaldab uue versiooni; järgmine agentide päring saab selle automaatselt.</p>
<form method="post" action="brand.php#profile"><?=rk_csrf_field()?><input type="hidden" name="operation" value="publish"><input type="hidden" name="expected_revision" value="<?=bc($pending['expected_revision']??$current['revision'])?>">
<div class="grid" style="margin-top:16px">
<?php foreach(rk_brand_fields() as $key=>$label):?><div class="field <?=in_array($key,['visuals','guardrails'],true)?'wide':''?>"><label for="field-<?=bc($key)?>"><?=bc($label)?></label>
<?php if($key==='guarantee_years'):?><input id="field-<?=bc($key)?>" name="<?=bc($key)?>" type="number" min="0" max="30" required value="<?=bc($profile[$key])?>"><?php else:?><textarea id="field-<?=bc($key)?>" name="<?=bc($key)?>" required maxlength="8000"><?=bc($profile[$key])?></textarea><?php endif;?></div><?php endforeach;?>
<div class="field wide"><label for="note">Muudatuse põhjus</label><input id="note" name="note" maxlength="255" required placeholder="Nt täpsustatud garantii tingimused" value="<?=bc($pending['note']??'')?>"></div>
</div><div class="actions"><button type="submit">Avalda uus versioon</button></div></form></section>
<section class="panel" id="agents"><h2>Agentide ühendused</h2><p class="muted">Iga roll saab ainult RK brändi lugemis- ja sisukontrolli õiguse. Hinnapakkumiste roll saab ka hinnakirja, ükski võti ei anna e-posti saatmise ega kontaktide ligipääsu. Võti kehtib 180 päeva.</p>
<?php if(is_array($oneTime)):?><div class="notice"><label for="agent-token">Ühekordne võti: <?=bc(rk_brand_roles()[$oneTime['role']][0]??'Agent')?></label><input id="agent-token" class="token" readonly value="<?=bc($oneTime['token'])?>"><p>Salvesta agendi kaitstud keskkonnamuutujasse. Võtit hiljem ei kuvata. Ära pane seda GitHubi, URL-i ega vestlusesse.</p></div><?php endif;?>
<div class="agents" style="margin-top:15px">
<?php foreach(rk_brand_roles() as $role=>$data):$row=$agents[$role]??[];$active=(bool)($row['active']??false);$fresh=$active&&(int)($row['context_revision']??0)===$current['revision'];?>
<article class="agent"><div class="rowline"><h3><?=bc($data[0])?></h3><span class="status <?=$fresh?'ok':($active?'warn':'')?>"><?= $fresh?'Versioon laaditud':($active?'Ootab agendi päringut':'Ühendamata') ?></span></div><p class="small"><?=bc($data[1])?></p>
<p class="small muted">Viimane lugemine: <?=bc($row['context_at']??'–')?> · v<?=bc($row['context_revision']??'–')?><br>Viimane kontroll: <?=bc($row['check_at']??'–')?> · v<?=bc($row['check_revision']??'–')?> · <?=bc($row['check_status']??'–')?><br>Võti kehtib: <?=bc($row['expires_at']??'–')?></p>
<div class="actions"><form method="post" onsubmit="return confirm('Uue võtmega muutub senine võti kehtetuks. Jätkan?')"><?=rk_csrf_field()?><input type="hidden" name="operation" value="issue"><input type="hidden" name="role" value="<?=bc($role)?>"><button class="secondary" type="submit"><?=$active?'Asenda võti':'Loo võti'?></button></form>
<?php if($active):?><form method="post" onsubmit="return confirm('Tühistan selle agendi võtme?')"><?=rk_csrf_field()?><input type="hidden" name="operation" value="revoke"><input type="hidden" name="role" value="<?=bc($role)?>"><button type="submit" class="danger">Tühista</button></form><?php endif;?></div></article>
<?php endforeach;?></div>
<p class="small muted">API: <code>GET /admin/brand-api</code> (juhend) · <code>POST /admin/brand-api</code> (kontroll). Ühendatuks loetakse agent pärast tema tegelikku päringut, mitte ainult võtme loomist.</p>
</section>
<section class="panel" id="check"><h2>Sisukontroll</h2><p class="muted">Kontrolli teksti või HTML-i aktiivse juhendi vastu. Tulemus ei luba automaatset saatmist ega kinnita faktide õigsust.</p>
<form method="post" action="brand.php#check" style="margin-top:15px"><?=rk_csrf_field()?><input type="hidden" name="operation" value="check"><div class="field"><label for="content">Kontrollitav sisu</label><textarea id="content" name="content" required maxlength="60000" style="min-height:150px"><?=bc($checkContent)?></textarea></div><div class="actions"><button type="submit">Kontrolli sisu</button></div></form>
<?php if($check):?><div role="status" class="notice <?=$check['status']==='blocked'?'bad':''?>" style="margin-top:14px"><strong><?=bc(['blocked'=>'Leiti vastuolu','review'=>'Vajab ülevaatust','no_flags'=>'Reeglipõhiseid vastuolusid ei leitud'][$check['status']])?></strong><?php if($check['findings']):?><ul><?php foreach($check['findings'] as $finding):?><li><?=bc($finding['message'])?></li><?php endforeach;?></ul><?php endif;?><p><?=bc($check['limitations'])?></p></div><?php endif;?></section>
<section class="panel" id="history"><h2>Versiooniajalugu</h2><p class="muted">Taastamine loob uue versiooni ega kustuta ajalugu.</p><table class="history"><thead><tr><th>Versioon</th><th>Aeg ja muudatus</th><th>Toiming</th></tr></thead><tbody>
<?php foreach($history as $rev):?><tr><td>v<?=bc($rev['id'])?></td><td><?=bc($rev['created_at'])?><br><?=bc($rev['change_note'])?></td><td><?php if((int)$rev['id']===$current['revision']):?><span class="status ok">Aktiivne</span><?php else:?><form method="post" onsubmit="return confirm('Taastan selle varasema juhendi uue versioonina?')"><?=rk_csrf_field()?><input type="hidden" name="operation" value="restore"><input type="hidden" name="revision" value="<?=bc($rev['id'])?>"><input type="hidden" name="expected_revision" value="<?=$current['revision']?>"><button type="submit" class="secondary">Taasta</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></section>
<?php endif;?>
</main></body></html>
