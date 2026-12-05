<?php
/*
 * dashboard.php          → 600x800 Graustufen-PNG
 * dashboard.php?html     → HTML-Seite für den Kindle-Browser (lädt sich selbst neu)
 * dashboard.php?debug    → alle gesammelten Daten als Text
 * ?tag=heute|morgen      → Anzeige-Tag erzwingen
 * ?datum=2026-12-24      → beliebigen Tag testen
 * ?tasten=1              → Tasten-Übersicht einblenden (Kindle nach dem Aufwecken)
 */
declare(strict_types=1);

require (getenv('APP_DIR') ?: dirname(__DIR__)) . '/lib/bootstrap.php';

$jetzt = new DateTimeImmutable('now', new DateTimeZone($CONFIG['zeitzone']));

// ----- HTML-Seite für den Kindle-Browser -----
if (isset($_GET['html'])) {
    $weiter = array_intersect_key($_GET, ['tag' => 1, 'datum' => 1]);
    $bild = 'dashboard.php?' . http_build_query($weiter + ['t' => $jetzt->getTimestamp()]);
    $sekunden = max(60, (int) $CONFIG['html_neuladen_minuten'] * 60);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo '<!DOCTYPE html><html><head><meta charset="utf-8">'
        . '<meta http-equiv="refresh" content="' . $sekunden . '">'
        . '<title>Dashboard</title>'
        . '<style>html,body{margin:0;padding:0;background:#fff}img{display:block;border:0}</style>'
        . '</head><body><img src="' . htmlspecialchars($bild) . '" width="600" height="800" alt="Dashboard"></body></html>';
    exit;
}

// ----- Daten sammeln -----
function daten_sammeln(array $config, DateTimeImmutable $jetzt): array
{
    [$tag, $modus] = anzeige_tag($config, $jetzt, $_GET);
    $wetter = wetter_laden($config, $tag);
    $kalender = kalender_laden($config, $tag);
    $erinnerungen = erinnerungen_laden($config['erinnerungen_datei'], $tag);

    // Wenn Daten nur aus dem alten Zwischenspeicher kommen: ältesten Stand merken.
    $staende = [];
    foreach (array_merge([$wetter], $kalender['quellen']) as $q) {
        if ($q['status'] === 'veraltet') {
            $staende[] = $q['stand'];
        }
    }
    return [
        'config' => $config,
        'jetzt' => $jetzt,
        'tag' => $tag,
        'modus' => $modus,
        'wetter' => $wetter,
        'kalender' => $kalender,
        'anziehen' => anziehen_liste($config['anziehen'], $wetter),
        'erinnerungen_roh' => $erinnerungen,
        'erinnerungen' => $erinnerungen['heute'] ?? [],
        'warnungen' => dwd_warnungen($config, $tag),
        // Tasten-Aktion zuerst ausführen, die Bestätigung erscheint als Balken.
        'meldung' => aktion_ausfuehren($config, (string) ($_GET['aktion'] ?? '')),
        'offline_seit' => $staende ? min($staende) : null,
        // Tasten-Übersicht nach dem Aufwecken per Ein-/Ausschalter
        'tasten' => isset($_GET['tasten']),
    ];
}

// ----- Maschinenlesbar, z. B. für Home Assistant / Alexa-Ansage -----
if (isset($_GET['json'])) {
    $d = daten_sammeln($CONFIG, $jetzt);
    $w = $d['wetter'];
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'datum' => $d['tag']->format('Y-m-d'),
        'modus' => $d['modus'],
        'wetter' => $w['da'] ? [
            'hoch' => $w['hoch'], 'tief' => $w['tief'], 'beschreibung' => $w['beschreibung'],
            'regen_mm' => $w['regen'], 'schnee' => $w['schnee'], 'hinweis' => $w['hinweis'],
        ] : null,
        'anziehen' => $d['anziehen'],
        'anziehen_text' => implode(', ', $d['anziehen']),
        'termine' => array_map(fn($t) => ['zeit' => $t['zeit'], 'titel' => $t['titel']], $d['kalender']['termine']),
        'erinnerungen' => $d['erinnerungen'],
        'warnungen' => $d['warnungen'],
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// ----- Textausgabe zum Prüfen -----
if (isset($_GET['debug'])) {
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    $d = daten_sammeln($CONFIG, $jetzt);
    $zeit = fn($ts) => $ts ? date('d.m. H:i', $ts) : '-';
    $o = [];
    $o[] = 'Serverzeit:   ' . $jetzt->format('d.m.Y H:i:s T');
    $o[] = 'Anzeige-Tag:  ' . datum_deutsch($d['tag']) . ' ' . $d['tag']->format('Y') . ' (' . $d['modus'] . ')';
    $o[] = 'GD/FreeType:  ' . (function_exists('imagettftext') ? 'ja' : 'NEIN');
    $o[] = '';
    $w = $d['wetter'];
    $o[] = '== WETTER (Home Assistant, ' . $CONFIG['ort_name'] . ') ==';
    $o[] = 'Abruf:        ' . $w['status'] . ($w['fehler'] ? ' – ' . $w['fehler'] : '') . ', Stand ' . $zeit($w['stand']);
    if ($w['da']) {
        $o[] = 'Hoch/Tief:    ' . $w['hoch'] . '° / ' . $w['tief'] . '°';
        $o[] = 'Beschreibung: ' . $w['beschreibung'] . ' (Code ' . $w['code'] . ', Symbol ' . $w['symbol'] . ')';
        $o[] = 'Regen:        ' . $w['regen'] . ' mm   Schnee: ' . ($w['schnee'] ? 'ja' : 'nein');
        $o[] = 'Hinweis:      ' . ($w['hinweis'] ?: '(keiner)');
        $stunden = [];
        foreach ($w['stunden'] as $h => $s) {
            if ($h >= 6 && $h <= 21) {
                $stunden[] = sprintf('%02d:%.1f%s', $h, $s['regen'], $s['schnee'] ? '*' : '');
            }
        }
        $o[] = 'Regen mm/h:   ' . implode('  ', $stunden) . '   (* = Schnee)';
        $o[] = 'DWD:          ' . ($d['warnungen'] ? implode(' | ', $d['warnungen']) : '(keine Warnung)');
    }
    $o[] = '';
    $o[] = '== KALENDER ==';
    if (!$d['kalender']['quellen']) {
        $o[] = 'Kein Kalender in config.php eingetragen.';
    }
    foreach ($d['kalender']['quellen'] as $q) {
        // Die Adresse wird absichtlich NICHT ausgegeben (geheim).
        $o[] = 'Kalender ' . $q['nr'] . ':   ' . $q['status'] . ($q['fehler'] ? ' – ' . $q['fehler'] : '')
            . ', ' . $q['events'] . ' Einträge, Stand ' . $zeit($q['stand']);
    }
    $o[] = 'Termine am Anzeige-Tag: ' . count($d['kalender']['termine']);
    foreach ($d['kalender']['termine'] as $t) {
        $o[] = sprintf('  %-10s %s', $t['zeit'], $t['titel']);
    }
    $o[] = '';
    $o[] = '== ANZIEHEN ==';
    $o[] = $d['anziehen'] ? '  ' . implode(', ', $d['anziehen']) : '  (nichts)';
    $o[] = '';
    $o[] = '== ERINNERUNGEN ==';
    $e = $d['erinnerungen_roh'];
    $o[] = 'Datei:        ' . ($e['datei_da'] ? 'gefunden' : 'FEHLT');
    $o[] = 'Datumseinträge heute: ' . count($e['datum']) . ', Wochentagseinträge: ' . count($e['wochentag']);
    foreach ($d['erinnerungen'] as $i => $text) {
        $o[] = '  ' . ($i < $CONFIG['max_erinnerungen'] ? '' : '(nicht gezeigt) ') . $text;
    }
    foreach ($e['warnungen'] as $warn) {
        $o[] = '  Warnung: ' . $warn;
    }
    $o[] = '';
    $o[] = 'Offline-Hinweis: ' . ($d['offline_seit'] ? 'ja, Daten von ' . $zeit($d['offline_seit']) : 'nein');
    echo implode("\n", $o) . "\n";
    exit;
}

// ----- PNG -----
try {
    $bild = dashboard_zeichnen(daten_sammeln($CONFIG, $jetzt));
} catch (Throwable $e) {
    error_log('Dashboard-Fehler: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $bild = fehlerbild($jetzt->format('H:i'));
}
$png = png_graustufen($bild);
header('Content-Type: image/png');
header('Content-Length: ' . strlen($png));
header('Cache-Control: no-store');
echo $png;
