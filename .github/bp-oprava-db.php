<?php
// Oprava poškozené SQLite databáze testovacího webu.
// 1) první stránka byla přepsaná: vezme se hlavička nalezená jinde v souboru,
// 2) do nové databáze se zkopíruje vše, co jde přečíst (řádek po řádku).
// Použití: php oprava.php <poškozená.sqlite> <nová.sqlite>
$src = $argv[1]; $dst = $argv[2]; $tmp = $dst . '.tmp';
$data = file_get_contents($src);
$pos = strpos($data, "SQLite format 3\0");
if ($pos === false || $pos % 4096 !== 0) { fwrite(STDERR, "hlavička nenalezena\n"); exit(1); }
$ps = unpack('n', substr($data, $pos + 16, 2))[1];
if ($pos > 0) { $data = substr($data, $pos, $ps) . substr($data, $ps); }
file_put_contents($tmp, $data);
@unlink($dst);
$in = new PDO('sqlite:' . $tmp); $in->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$out = new PDO('sqlite:' . $dst); $out->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$objs = $in->query("select type, name, tbl_name, sql from sqlite_master where sql is not null and name not like 'sqlite_%' order by type = 'table' desc")->fetchAll(PDO::FETCH_ASSOC);
$lost = 0;
foreach ($objs as $o) {
  if ($o['type'] !== 'table') { continue; }
  $out->exec($o['sql']);
  $t = $o['name']; $n = 0;
  $cols = null; $ins = null;
  $copy = function ($row) use (&$cols, &$ins, $out, $t, &$n) {
    if (!$ins) { $cols = array_keys($row); $ins = $out->prepare('insert or ignore into "' . $t . '" ("' . implode('","', $cols) . '") values (' . rtrim(str_repeat('?,', count($cols)), ',') . ')'); }
    $ins->execute(array_values($row)); $n++;
  };
  try {
    foreach ($in->query('select * from "' . $t . '"', PDO::FETCH_ASSOC) as $row) { $copy($row); }
    echo "$t: $n\n";
  } catch (Throwable $e) {
    // Po řádcích podle rowid, poškozené části přeskočit.
    $out->exec('delete from "' . $t . '"'); $n = 0; $ins = null;
    $max = 0; try { $max = (int) $in->query('select max(rowid) from "' . $t . '"')->fetchColumn(); } catch (Throwable $e2) { $max = 200000; }
    $st = $in->prepare('select * from "' . $t . '" where rowid = ?'); $bad = 0;
    for ($r = 1; $r <= max($max, 1000); $r++) {
      try { $st->execute([$r]); $row = $st->fetch(PDO::FETCH_ASSOC); if ($row) { $copy($row); } } catch (Throwable $e3) { $bad++; }
    }
    $lost += $bad;
    echo "$t: $n (po řádcích, nečitelných $bad)\n";
  }
}
foreach ($objs as $o) { if ($o['type'] !== 'table') { try { $out->exec($o['sql']); } catch (Throwable $e) { echo "index {$o['name']}: " . $e->getMessage() . "\n"; } } }
echo 'kontrola nové: ' . $out->query('PRAGMA integrity_check')->fetchColumn() . "\n";
echo 'uživatelé: ' . implode(', ', $out->query('select user_login from bp_users')->fetchAll(PDO::FETCH_COLUMN)) . "\n";
echo 'siteurl: ' . $out->query("select option_value from bp_options where option_name in ('siteurl')")->fetchColumn() . "\n";
unlink($tmp);
