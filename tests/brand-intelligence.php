<?php
declare(strict_types=1);
require __DIR__ . '/../admin/_brand.php';
function expect(bool $condition, string $test): void {
    if (!$condition) throw new RuntimeException('FAIL: ' . $test);
    echo "PASS: $test\n";
}
$p = rk_brand_defaults();
expect($p['guarantee_years'] === 3, 'approved warranty default');
expect(count(rk_brand_roles()) === 6, 'six explicitly scoped roles');
expect(rk_brand_clean($p) === $p, 'default profile is valid');
expect(rk_brand_clean(array_replace($p, ['legal_name'=>'other']))['legal_name'] === 'RK Meistrid OÜ', 'tenant identity cannot be overwritten by input');
expect(rk_brand_validate($p, 'Tehtud töödele 3-aastane garantii.')['status'] === 'no_flags', 'three-year warranty');
expect(rk_brand_validate($p, 'Tehtud töödele 2-aastane garantii.')['status'] === 'blocked', 'wrong warranty');
expect(rk_brand_validate($p, 'Garantii on 5 aastat.')['status'] === 'blocked', 'reverse warranty wording');
expect(rk_brand_validate($p, '<a href="https://backlinks.fit">Tere!</a>')['status'] === 'blocked', 'cross-tenant link in markup');
expect(rk_brand_validate($p, 'AI Angels projekti reklaam')['status'] === 'blocked', 'wrong company name');
expect(rk_brand_validate($p, 'Oleme odavaim ehitusfirma.')['status'] === 'review', 'unsupported claim');
expect(rk_brand_validate($p, 'Küsi hinnapakkumist.')['must_review'] === true, 'manual review always required');
try {rk_brand_clean(array_replace($p,['guarantee_years'=>'not a number'])); expect(false,'reject invalid guarantee');} catch(InvalidArgumentException $e){expect(true,'reject invalid guarantee');}
try {rk_brand_validate($p,''); expect(false,'reject missing content');} catch(InvalidArgumentException $e){expect(true,'reject missing content');}

// Integration checks run only in a dedicated disposable test database.
if (!getenv('RK_BRAND_TEST_DSN')) {echo "DB integration skipped (no isolated test DSN).\n"; exit;}
$db = new PDO(getenv('RK_BRAND_TEST_DSN'), getenv('RK_BRAND_TEST_USER'), getenv('RK_BRAND_TEST_PASSWORD'), [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE admin_price_list (id INT PRIMARY KEY,item_type VARCHAR(20),category VARCHAR(100),name VARCHAR(100),unit VARCHAR(20),price_from DECIMAL(10,2),material_price_from DECIMAL(10,2),description TEXT,updated_at DATETIME,sort_order INT)");
$db->exec("INSERT INTO admin_price_list VALUES (1,'service','Põrandad','Parkett','m²',13,NULL,NULL,NOW(),1)");
rk_brand_schema($db);
$first = rk_brand_current($db); rk_brand_schema($db);
expect(rk_brand_current($db)['revision'] === $first['revision'], 'schema initialization idempotent');
$second = rk_brand_publish($db,$first['revision'],array_replace($p,['voice'=>'Uus stiil']),'test change');
expect($second > $first['revision'] && rk_brand_current($db)['profile']['voice']==='Uus stiil','new revision published');
try {rk_brand_publish($db,$first['revision'],$p,'stale');expect(false,'stale write refused');} catch(InvalidArgumentException $e){expect(true,'stale write refused');}
$restored = rk_brand_restore($db,$second,$first['revision']);
expect($restored>$second && rk_brand_current($db)['profile']===$p,'restore retains history as new version');
$t1 = rk_brand_issue($db,'email');
expect(rk_brand_auth($db,'Bearer '.$t1)['role_key']==='email','role token authenticates');
expect(!isset(rk_brand_context($db,'email')['pricing']),'email role cannot receive private prices');
expect(rk_brand_auth($db,'Bearer rkbcvi_'.str_repeat('f',64))===null,'unknown token rejected');
$t2 = rk_brand_issue($db,'email');
expect(rk_brand_auth($db,'Bearer '.$t1)===null && rk_brand_auth($db,'Bearer '.$t2)!==null,'rotation invalidates previous token');
rk_brand_revoke($db,'email'); expect(rk_brand_auth($db,'Bearer '.$t2)===null,'revocation invalidates token');
$t3 = rk_brand_issue($db,'quotes');
expect(rk_brand_auth($db,'Bearer '.$t3)['role_key']==='quotes','quotes has separate key');
$c = rk_brand_context($db,'quotes');
expect($c['tenant']==='rk-meistrid' && (float)$c['pricing']['items'][0]['price_from']===13.0,'current quote pricing');
$db->exec("UPDATE admin_price_list SET price_from=14 WHERE id=1");
$c2 = rk_brand_context($db,'quotes');
expect($c2['pricing']['snapshot']!==$c['pricing']['snapshot'] && (float)$c2['pricing']['items'][0]['price_from']===14.0,'price snapshot reflects live edits');
$db->exec("UPDATE rk_brand_agents SET expires_at=DATE_SUB(NOW(), INTERVAL 1 DAY) WHERE role_key='quotes'");
expect(rk_brand_auth($db,'Bearer '.$t3)===null,'expired token rejected');
