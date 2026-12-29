<?php
declare(strict_types=1);

// RK-only Living CVI. No contacts, credentials, sending permissions or other tenants.
function rk_brand_roles(): array
{
    return [
        'marketing' => ['Turundusagent', 'Koosta selged reklaamtekstid ja kampaaniaideed; kasuta tõendatavaid väiteid ja üht üleskutset.'],
        'email' => ['E-posti agent', 'Säilita kinnitatud kampaaniamall, saatja ja loobumisvõimalus. Kasuta ainult lubatud adressaate; brändikontroll ei anna saatmisluba.'],
        'seo' => ['SEO-agent', 'Kasuta loomulikku eesti keelt, tegelikke teenuseid ja asukohti ning kontrollitud sihtlehti. Ära leiuta arvustusi ega tulemusi.'],
        'quotes' => ['Hinnapakkumiste agent', 'Kasuta värsket admini hinnakirja, erista töö/materjal/transport/utiliseerimine, ühikud ja maksud. Varasem näidishind ei ole siduv. Lõpliku hinna ja tingimused kinnitab meeskond.'],
        'social' => ['Sotsiaalmeedia agent', 'Kasuta sobiva loaga päris objektifotosid, lühikest selget teksti ja ausaid enne/pärast võrdlusi.'],
        'customer_service' => ['Klienditeeninduse agent', 'Vasta viisakalt kliendi keeles; küsi puuduvaid detaile. Ära kinnita tööaega, lõpphinda ega tehnilist lahendust meeskonna asemel.'],
    ];
}

function rk_brand_defaults(): array
{
    return [
        'legal_name' => 'RK Meistrid OÜ',
        'brand_name' => 'Renoveeri Kodu',
        'website' => 'https://www.renoveerikodu.ee/',
        'taglines' => "Kvaliteet igas detailis\nEhitame usaldust!",
        'voice' => 'Professionaalne, konkreetne, arusaadav ja usaldusväärne. Räägi kliendiga austavalt, väldi liigset reklaamikeelt, põhjendamata ülivõrdeid ning tühje lubadusi.',
        'audience' => 'Tallinna ja Harjumaa korteri- ja majaomanikud, korteriühistud ning ettevõtted, kes vajavad ehitus- või renoveerimistöid.',
        'services' => 'Korteriremont, siseviimistlus, maalri- ja kipsitööd, põrandad ja parkett, liistud, plaatimine, vannitoad, lammutus, fassaadi-, katuse- ja tellingutööd. Täpsusta töö ulatus ja teostatavus.',
        'guarantee_years' => 3,
        'guarantee_scope' => 'Tehtud ehitus- ja viimistlustöödele; täpsemad tingimused kinnitatakse pakkumises.',
        'visuals' => 'Kasuta olemasolevat RK logo muutmata: /images/logo-256.webp (veeb), /images/RKMeistrid_logo.png (originaal). Veebis Open Sans, Helvetica, sans-serif ja olemasolevad stiilid. Veebi tegevusnupp #a84400; e-posti standardmalli roheline #087b65. E-posti kinnitatud mall on prioriteet; ära asenda kujundust automaatselt. Kasuta päris objektipilte, mille avaldamiseks on õigus; ära esita illustreerivat pilti tehtud tööna.',
        'pricing' => 'Loe hinnaorientiir admini hinnakirjast. Erista teenus ja näidispakett, materjaliga ja materjalita hind ning ühikud. Eraldi objekti pakkumine võib erineda. Ära luba siduvat hinda, tähtaega, käibemaksukäsitlust ega soodustust ilma kinnitatud objektiandmeteta.',
        'cta' => 'Küsi hinnapakkumist või võta ühendust Renoveeri Kodu kodulehel. Kasuta kontrollitud kontaktandmeid ja tegelikku teenuse sihtlehte.',
        'guardrails' => 'Ära leiuta referentse, klientide tagasisidet, sertifikaate, maksumäärasid ega tööde saadavust. Ära kasuta AI Angelsi domeene, andmeid ega kujundust. Ära avalda kliendi isikuandmeid. Teksti kontroll ei anna avaldamis-, eelarve- ega saatmisluba. Vastuolu korral küsi kinnitust.',
    ];
}

function rk_brand_fields(): array
{
    return [
        'taglines' => 'Brändi sõnumid (üks rea kohta)', 'voice' => 'Suhtlusstiil',
        'audience' => 'Sihtrühm ja piirkond', 'services' => 'Teenused',
        'guarantee_years' => 'Garantii (aastat)', 'guarantee_scope' => 'Garantii ulatus',
        'visuals' => 'Visuaalne identiteet ja fotod', 'pricing' => 'Hinnastamise reeglid',
        'cta' => 'Üleskutse ja kontaktid', 'guardrails' => 'Piirangud ja faktikontroll',
    ];
}

function rk_brand_clean(array $input): array
{
    $result = rk_brand_defaults();
    foreach (rk_brand_fields() as $key => $label) {
        $raw = $input[$key] ?? null;
        if ($key === 'guarantee_years') {
            $number = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 30]]);
            if ($number === false) throw new InvalidArgumentException('Garantii peab olema täisarv 0–30.');
            $result[$key] = $number;
        } else {
            if (!is_string($raw) || trim($raw) === '' || strlen($raw) > 8000 || !preg_match('//u', $raw)) {
                throw new InvalidArgumentException($label . ': täida väli (kuni 8000 baiti).');
            }
            $result[$key] = trim($raw);
        }
    }
    return $result;
}

function rk_brand_encode(array $data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

function rk_brand_schema(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS rk_brand_revisions (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        profile_json LONGTEXT NOT NULL, change_note VARCHAR(255) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS rk_brand_state (
        id TINYINT UNSIGNED NOT NULL PRIMARY KEY, current_revision INT UNSIGNED NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS rk_brand_agents (
        role_key VARCHAR(40) NOT NULL PRIMARY KEY, token_hash CHAR(64) NULL UNIQUE,
        issued_at DATETIME NULL, expires_at DATETIME NULL,
        context_at DATETIME NULL, context_revision INT UNSIGNED NULL,
        check_at DATETIME NULL, check_revision INT UNSIGNED NULL, check_status VARCHAR(24) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("INSERT IGNORE INTO rk_brand_state (id,current_revision) VALUES (1,NULL)");
    $db->beginTransaction();
    try {
        $id = $db->query("SELECT current_revision FROM rk_brand_state WHERE id=1 FOR UPDATE")->fetchColumn();
        if (!$id) {
            $db->prepare("INSERT INTO rk_brand_revisions (profile_json,change_note) VALUES (?,?)")
                ->execute([rk_brand_encode(rk_brand_defaults()), 'Algversioon olemasoleva RK brändi põhjal']);
            $db->prepare("UPDATE rk_brand_state SET current_revision=? WHERE id=1")->execute([(int)$db->lastInsertId()]);
        }
        $stmt = $db->prepare("INSERT IGNORE INTO rk_brand_agents (role_key) VALUES (?)");
        foreach (array_keys(rk_brand_roles()) as $role) $stmt->execute([$role]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

function rk_brand_current(PDO $db): array
{
    $row = $db->query("SELECT r.id,r.profile_json,r.change_note,r.created_at
        FROM rk_brand_state s JOIN rk_brand_revisions r ON r.id=s.current_revision WHERE s.id=1")->fetch(PDO::FETCH_ASSOC);
    if (!$row) throw new RuntimeException('Brändijuhend ei ole veel seadistatud.');
    return [
        'revision' => (int)$row['id'], 'profile' => rk_brand_clean(json_decode($row['profile_json'], true, 512, JSON_THROW_ON_ERROR)),
        'published_at' => $row['created_at'], 'note' => $row['change_note'],
    ];
}

function rk_brand_publish(PDO $db, int $expected, array $profile, string $note): int
{
    $profile = rk_brand_clean($profile);
    $note = trim($note);
    if (!$note || strlen($note) > 255 || !preg_match('//u', $note)) {
        throw new InvalidArgumentException('Lisa muudatuse põhjus (kuni 255 baiti).');
    }
    $db->beginTransaction();
    try {
        $current = (int)$db->query('SELECT current_revision FROM rk_brand_state WHERE id=1 FOR UPDATE')->fetchColumn();
        if ($current !== $expected) throw new InvalidArgumentException('Brändijuhend on vahepeal muutunud. Laadi leht uuesti.');
        $db->prepare('INSERT INTO rk_brand_revisions (profile_json,change_note) VALUES (?,?)')->execute([rk_brand_encode($profile), $note]);
        $id = (int)$db->lastInsertId();
        $db->prepare('UPDATE rk_brand_state SET current_revision=? WHERE id=1')->execute([$id]);
        $db->commit();
        return $id;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

function rk_brand_restore(PDO $db, int $expected, int $revision): int
{
    $q = $db->prepare('SELECT profile_json FROM rk_brand_revisions WHERE id=?');
    $q->execute([$revision]);
    $json = $q->fetchColumn();
    if (!$json) throw new InvalidArgumentException('Versiooni ei leitud.');
    return rk_brand_publish($db, $expected, json_decode($json, true, 512, JSON_THROW_ON_ERROR), 'Taastatud versioon ' . $revision);
}

function rk_brand_issue(PDO $db, string $role): string
{
    if (!isset(rk_brand_roles()[$role])) throw new InvalidArgumentException('Tundmatu agent.');
    $token = 'rkbcvi_' . bin2hex(random_bytes(32));
    $db->prepare("UPDATE rk_brand_agents SET token_hash=?,issued_at=NOW(),
        expires_at=DATE_ADD(NOW(), INTERVAL 180 DAY),context_at=NULL,context_revision=NULL,
        check_at=NULL,check_revision=NULL,check_status=NULL WHERE role_key=?")
        ->execute([hash('sha256', $token), $role]);
    return $token;
}

function rk_brand_revoke(PDO $db, string $role): void
{
    if (!isset(rk_brand_roles()[$role])) throw new InvalidArgumentException('Tundmatu agent.');
    $db->prepare("UPDATE rk_brand_agents SET token_hash=NULL,expires_at=NULL WHERE role_key=?")->execute([$role]);
}

function rk_brand_auth(PDO $db, string $authorization): ?array
{
    if (!preg_match('/^Bearer (rkbcvi_[a-f0-9]{64})$/D', $authorization, $m)) return null;
    $q = $db->prepare('SELECT role_key,token_hash FROM rk_brand_agents WHERE token_hash=? AND expires_at>NOW()');
    $q->execute([hash('sha256', $m[1])]);
    $row = $q->fetch(PDO::FETCH_ASSOC);
    return $row && isset(rk_brand_roles()[$row['role_key']]) ? $row : null;
}

function rk_brand_prices(PDO $db): array
{
    // Do not seed or alter the price list. Existing rows are the live source.
    $rows = $db->query("SELECT id,item_type,category,name,unit,price_from,material_price_from,description,updated_at
        FROM admin_price_list ORDER BY sort_order,category,name,id")->fetchAll(PDO::FETCH_ASSOC);
    return ['currency' => 'EUR', 'source' => 'admin_price_list', 'items' => $rows, 'snapshot' => hash('sha256', rk_brand_encode($rows))];
}

function rk_brand_context(PDO $db, string $role): array
{
    $roles = rk_brand_roles();
    if (!isset($roles[$role])) throw new InvalidArgumentException('Tundmatu agent.');
    $current = rk_brand_current($db);
    $result = ['schema_version' => 1, 'tenant' => 'rk-meistrid', 'role' => $role,
        'revision' => $current['revision'], 'published_at' => $current['published_at'],
        'profile' => $current['profile'], 'role_guidance' => $roles[$role][1],
        'must_review' => true];
    if ($role === 'quotes') $result['pricing'] = rk_brand_prices($db);
    return $result;
}

function rk_brand_validate(array $profile, string $content): array
{
    if (trim($content) === '' || strlen($content) > 60000 || !preg_match('//u', $content)) {
        throw new InvalidArgumentException('Sisu peab olema UTF-8 tekst pikkusega 1–60000 baiti.');
    }
    $text = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $raw = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $findings = [];
    if (preg_match('/\bAI[\s-]*Angels\b|\bbacklinks\.(?:fit|ink)\b/iu', $raw)) {
        $findings[] = ['severity' => 'block', 'code' => 'cross_brand', 'message' => 'Leiti teise brändi nimi või domeen.'];
    }
    if (preg_match_all('/\b(\d{1,2})\s*[-–]?\s*(?:aast(?:ane|ase|ast|at|a)?|a\.?)\s+(?:tööde\s+)?garanti/iu', $text, $matches)) {
        foreach ($matches[1] as $n) {
            if ((int)$n !== (int)$profile['guarantee_years']) {
                $findings[] = ['severity' => 'block', 'code' => 'warranty_mismatch', 'message' => 'Garantii aastate arv ei vasta aktiivsele juhendile.']; break;
            }
        }
    }
    if (preg_match('/garanti[^.!?\n]{0,40}\b(\d{1,2})\s*[-–]?\s*aast/iu', $text, $m) &&
        (int)$m[1] !== (int)$profile['guarantee_years'] &&
        !in_array('warranty_mismatch', array_column($findings, 'code'), true)) {
        $findings[] = ['severity' => 'block', 'code' => 'warranty_mismatch', 'message' => 'Garantii aastate arv ei vasta aktiivsele juhendile.'];
    }
    if (preg_match('/\b(?:odavaim|parim Eestis|100\s*%\s*(?:kindel|garanteeritud)|eluaegne garantii|garanteeritud tulemus)\b/iu', $text)) {
        $findings[] = ['severity' => 'review', 'code' => 'unsupported_claim', 'message' => 'Kontrolli ülivõrret, garantiid või absoluutset lubadust.'];
    }
    $codes = array_column($findings, 'severity');
    return ['status' => in_array('block', $codes, true) ? 'blocked' : (count($findings) ? 'review' : 'no_flags'),
        'findings' => $findings, 'must_review' => true,
        'limitations' => 'Reeglipõhine esmakontroll. Ei tõenda kujunduse, faktide, hindade, nõusoleku ega õiguslike tingimuste korrektsust.'];
}
