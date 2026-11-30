<?php
// Pokus o opravu poškozené SQLite: první stránka přepsaná, hlavička nalezena jinde.
$src = $argv[1]; $out = $src . '.oprava';
$data = file_get_contents($src);
$ps = 4096;
$pos = strpos($data, "SQLite format 3\0");
echo "hlavicka na offsetu $pos (stranka " . ($pos / $ps) . ")\n";
if ($pos === false || $pos % $ps !== 0) { echo "hlavicka neni na zacatku stranky, nelze\n"; exit(1); }
$ps = unpack('n', substr($data, $pos + 16, 2))[1]; if ($ps === 1) $ps = 65536;
echo "velikost stranky $ps\n";
$fixed = substr($data, $pos, $ps) . substr($data, $ps);
file_put_contents($out, $fixed);
try {
  $p = new PDO('sqlite:' . $out);
  $p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  echo "integrity: " . implode('; ', array_slice($p->query('PRAGMA integrity_check')->fetchAll(PDO::FETCH_COLUMN), 0, 5)) . "\n";
  foreach (['bp_users', 'bp_posts', 'bp_postmeta', 'bp_options'] as $t) { echo "$t: " . $p->query("select count(*) from $t")->fetchColumn() . "\n"; }
  echo "uzivatele: " . implode(', ', $p->query('select user_login from bp_users')->fetchAll(PDO::FETCH_COLUMN)) . "\n";
  echo "typy: " . json_encode($p->query("select post_type, count(*) from bp_posts group by post_type")->fetchAll(PDO::FETCH_KEY_PAIR)) . "\n";
} catch (Throwable $e) { echo "CHYBA: " . $e->getMessage() . "\n"; }
