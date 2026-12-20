<?php
/**
 * Gjeneron të dhëna DEMO (të trilluara) për versionin publik të faqes.
 *
 * Përdorimi (nga dosja e projektit):
 *   php deploy/generate_demo_data.php > deploy/demo_data.sql
 *
 * Fjalëkalimet e llogarive demo krijohen rastësisht dhe shfaqen në ekran (STDERR).
 * Ruajini diku të sigurt. Mund të jepni edhe një fjalëkalim të përbashkët:
 *   php deploy/generate_demo_data.php "FjalekalimiIm123" > deploy/demo_data.sql
 *
 * ASNJË e dhënë reale e nxënësve nuk duhet të vendoset në faqen publike.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$shared = $argv[1] ?? null;

function pw(?string $shared): string
{
    if ($shared !== null && $shared !== '') {
        return $shared;
    }
    $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < 12; $i++) {
        $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $out;
}

function q(?string $v): string
{
    if ($v === null) {
        return 'NULL';
    }
    return "'" . str_replace(["\\", "'"], ["\\\\", "''"], $v) . "'";
}

// id, emri, mbiemri, telefoni, email, roli, kujdestar_klasa
$users = [
    [1, 'Admin',  'Demo',     '044000001', 'admin@demo.kuvendi.test',     'admin',     null],
    [2, 'Arta',   'Mësuese',  '044000002', 'prof1@demo.kuvendi.test',     'prof',      '12/1'],
    [3, 'Besnik', 'Mësuesi',  '044000003', 'prof2@demo.kuvendi.test',     'prof',      '11/2'],
    [4, 'Drita',  'Prindi',   '044000004', 'prind1@demo.kuvendi.test',    'prind',     null],
    [5, 'Gëzim',  'Prindi',   '044000005', 'prind2@demo.kuvendi.test',    'prind',     null],
    [6, 'Hana',   'Redaktore','044000006', 'publisher@demo.kuvendi.test', 'publisher', null],
    [7, 'Ilir',   'Vizitor',  '044000007', 'member@demo.kuvendi.test',    'member',    null],
];

$passwords = [];
$sql = [];
$sql[] = "-- Të dhëna DEMO (të trilluara) për Kuvendi i Lezhës. Gjeneruar më " . date('Y-m-d H:i') . ".";
$sql[] = "-- Importojeni PAS deploy/schema.sql.";
$sql[] = "SET NAMES utf8mb4;";
$sql[] = "";
$sql[] = "INSERT INTO drejtimet (id, drejtimi) VALUES (1, 'Natyror'), (2, 'Shoqëror');";
$sql[] = "";

$lendet = ['Gjuhë shqipe', 'Matematikë', 'Anglisht', 'Fizikë', 'Kimi', 'Biologji', 'Histori', 'Gjeografi', 'Informatikë', 'Edukatë fizike'];
$rows = [];
foreach ($lendet as $i => $l) {
    $rows[] = '(' . ($i + 1) . ', ' . q($l) . ')';
}
$sql[] = "INSERT INTO lendet (id, lenda) VALUES\n  " . implode(",\n  ", $rows) . ";";
$sql[] = "";

$rows = [];
foreach ($users as [$id, $emri, $mbiemri, $tel, $email, $roli, $klasa]) {
    $p = pw($shared);
    $passwords[] = sprintf("%-10s %-30s %s", $roli, $email, $p);
    $rows[] = sprintf('(%d, %s, %s, %s, %s, %s, %s, NULL, %s)',
        $id, q($emri), q($mbiemri), q($tel), q($email), q(password_hash($p, PASSWORD_DEFAULT)), q($roli), q($klasa));
}
$sql[] = "INSERT INTO users (id, emri, mbiemri, telefoni, email, password, roli, foto, kujdestar_klasa) VALUES\n  " . implode(",\n  ", $rows) . ";";
$sql[] = "";

// id, emri, mbiemri, klasa, drejtim_id, prind_id
$nxenesit = [
    [1, 'Albina', 'Demo',  '12/1', 1, 4],
    [2, 'Blerim', 'Demo',  '12/1', 1, 4],
    [3, 'Teuta',  'Provë', '12/1', 1, 5],
    [4, 'Dardan', 'Provë', '11/2', 2, 5],
    [5, 'Erza',   'Test',  '11/2', 2, null],
    [6, 'Flamur', 'Test',  '10/1', 1, null],
];
$rows = [];
foreach ($nxenesit as [$id, $e, $m, $k, $d, $p]) {
    $rows[] = sprintf('(%d, %s, %s, %s, %d, %s)', $id, q($e), q($m), q($k), $d, $p === null ? 'NULL' : (int) $p);
}
$sql[] = "INSERT INTO nxenesit (id, emri, mbiemri, klasa, drejtim_id, prind_id) VALUES\n  " . implode(",\n  ", $rows) . ";";
$sql[] = "";

// Nota të rastësishme 2–5 për nxënësit 1–4 në 6 lëndët e para
mt_srand(2026);
$rows = [];
foreach ([1, 2, 3, 4] as $nx) {
    foreach (range(1, 6) as $l) {
        $rows[] = sprintf('(%d, %d, %d, %d, %d, %s)', $nx, $l, mt_rand(2, 5), mt_rand(2, 5), mt_rand(2, 5), $l <= 3 ? mt_rand(2, 5) : 'NULL');
    }
}
$sql[] = "INSERT INTO notat (nxenesi_id, lenda_id, gj1_p1, gj1_p2, gj2_p1, gj2_p2) VALUES\n  " . implode(",\n  ", $rows) . ";";
$sql[] = "";

$bio = [
    ['Arta', 'Mësuese', 'Profesoreshë e Matematikës', 'Biografi demo. Mëson matematikë prej 12 vitesh dhe udhëheq klubin e garave të matematikës.'],
    ['Besnik', 'Mësuesi', 'Profesor i Historisë', 'Biografi demo. Organizon vizita mësimore në muzetë dhe vendet historike të rajonit.'],
    ['Lindita', 'Shembull', 'Drejtoreshë', 'Biografi demo. Koordinon projektet e digjitalizimit të shkollës dhe bashkëpunimin me prindërit.'],
    ['Valon', 'Shembull', 'Profesor i Informatikës', 'Biografi demo. Mëson programim dhe mirëmban platformën digjitale të shkollës.'],
];
$rows = [];
foreach ($bio as [$e, $m, $s, $n]) {
    $rows[] = sprintf('(%s, %s, %s, %s, NULL)', q($e), q($m), q($s), q($n));
}
$sql[] = "INSERT INTO biografite (emri, mbiemri, statusi, njohuri, foto) VALUES\n  " . implode(",\n  ", $rows) . ";";
$sql[] = "";

$pub = [
    ['Mirë se vini në versionin demo', 'Kjo është një faqe demonstruese e platformës digjitale të shkollës. Të gjithë emrat dhe notat janë të trilluara.', 'demo_aktiviteti-1.jpg', 3],
    ['Java e shkencës', 'Nxënësit e drejtimit natyror prezantuan projekte nga fizika, kimia dhe biologjia. (Lajm demo.)', 'demo_aktiviteti-2.jpg', 2],
    ['Afati i aplikimeve për vitin e ri shkollor', 'Aplikimet bëhen online përmes faqes "Apliko". Ngarkoni certifikatën e lindjes dhe dëftesën. (Lajm demo.)', 'demo_aktiviteti-3.jpg', 1],
];
$rows = [];
foreach ($pub as [$t, $n, $f, $daysAgo]) {
    $rows[] = sprintf('(6, %s, %s, %s, NULL, NULL, NULL, NOW() - INTERVAL %d DAY)', q($t), q($n), q($f), $daysAgo);
}
$sql[] = "INSERT INTO publikimet (user_id, titulli, njohuri, foto_1, foto_2, foto_3, foto_4, created_at) VALUES\n  " . implode(",\n  ", $rows) . ";";
$sql[] = "";

echo implode("\n", $sql), "\n";

fwrite(STDERR, "\nLlogaritë demo (roli, email, fjalëkalimi):\n" . implode("\n", $passwords) . "\n\n");
