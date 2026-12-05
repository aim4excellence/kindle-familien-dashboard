<?php
declare(strict_types=1);

require (getenv('APP_DIR') ?: dirname(__DIR__)) . '/lib/bootstrap.php';

$gd = function_exists('gd_info') ? gd_info() : null;
$freetype = $gd && !empty($gd['FreeType Support']);
header('Content-Type: text/html; charset=utf-8');
?><!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Hallo Kindle!</title>
<style>
  body { font-family: serif; font-size: 28px; margin: 30px; color: #000; background: #fff; }
  h1 { font-size: 48px; margin: 0 0 20px 0; }
  p { margin: 12px 0; }
  a { color: #000; }
  .gross { font-size: 34px; }
</style>
</head>
<body>
<h1>Hallo Kindle!</h1>
<p>Serverzeit: <?= htmlspecialchars(date('d.m.Y H:i:s')) ?></p>
<p>GD: <?= $gd ? 'verfügbar (' . htmlspecialchars($gd['GD Version']) . ')' : 'NICHT verfügbar' ?></p>
<p>FreeType (Schriften): <?= $freetype ? 'ja' : 'NEIN' ?></p>
<p>Deine Adresse: <?= htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? '?') ?></p>
<hr>
<p class="gross"><a href="dashboard.php?html">Dashboard anzeigen</a></p>
<p><a href="dashboard.php">Nur das Bild (PNG)</a></p>
<p><a href="dashboard.php?debug">Daten prüfen (debug)</a></p>
<p><a href="dashboard.php?html&amp;tag=heute">Heute</a> &middot;
   <a href="dashboard.php?html&amp;tag=morgen">Morgen</a></p>
</body>
</html>
