<?php
declare(strict_types=1);

// Zeichnet das 600x800-Dashboard mit GD.

const BREITE = 600;
const HOEHE = 800;
const RAND = 30;
const SCHRIFT_ORDNER = '/usr/share/fonts/truetype/dejavu/';

function schrift(string $art): string
{
    $dateien = [
        'normal' => 'DejaVuSans.ttf',
        'fett' => 'DejaVuSans-Bold.ttf',
        'leicht' => 'DejaVuSans-ExtraLight.ttf',
    ];
    $ordner = getenv('SCHRIFT_ORDNER') ?: SCHRIFT_ORDNER;
    $pfad = $ordner . ($dateien[$art] ?? $dateien['normal']);
    return is_file($pfad) ? $pfad : $ordner . $dateien['normal'];
}

function grau(GdImage $im, int $g): int
{
    return imagecolorallocate($im, $g, $g, $g);
}

function textbreite(string $text, float $groesse, string $art): int
{
    $box = imagettfbbox($groesse, 0, schrift($art), $text);
    return $box[2] - $box[0];
}

function text(GdImage $im, string $text, float $groesse, string $art, int $x, int $y, int $farbe): int
{
    imagettftext($im, $groesse, 0, $x, $y, $farbe, schrift($art), $text);
    return textbreite($text, $groesse, $art);
}

function text_rechts(GdImage $im, string $text, float $groesse, string $art, int $xRechts, int $y, int $farbe): int
{
    $b = textbreite($text, $groesse, $art);
    imagettftext($im, $groesse, 0, $xRechts - $b, $y, $farbe, schrift($art), $text);
    return $b;
}

// Überschrift mit Buchstabenabstand, z. B. "T E R M I N E"
function ueberschrift(GdImage $im, string $text, int $x, int $y, int $farbe): void
{
    foreach (mb_str_split($text) as $z) {
        $x += text($im, $z, 13, 'fett', $x, $y, $farbe) + 3;
    }
}

// Bricht Text auf höchstens $maxZeilen Zeilen um; Rest wird mit "…" gekürzt.
function umbrechen(string $text, float $groesse, string $art, int $maxBreite, int $maxZeilen): array
{
    $woerter = preg_split('/\s+/u', trim($text)) ?: [];
    $zeilen = [];
    $zeile = '';
    while ($woerter) {
        $wort = array_shift($woerter);
        $probe = $zeile === '' ? $wort : "$zeile $wort";
        if (textbreite($probe, $groesse, $art) <= $maxBreite) {
            $zeile = $probe;
            continue;
        }
        if ($zeile === '') {
            // einzelnes überlanges Wort zeichenweise teilen
            $teil = '';
            foreach (mb_str_split($wort) as $i => $z) {
                if (textbreite($teil . $z, $groesse, $art) > $maxBreite) {
                    array_unshift($woerter, mb_substr($wort, $i));
                    break;
                }
                $teil .= $z;
            }
            $zeile = $teil;
        } else {
            array_unshift($woerter, $wort);
        }
        $zeilen[] = $zeile;
        $zeile = '';
        if (count($zeilen) === $maxZeilen) {
            break;
        }
    }
    if ($zeile !== '' && count($zeilen) < $maxZeilen) {
        $zeilen[] = $zeile;
        $zeile = '';
    }
    if ($woerter || $zeile !== '') {
        $letzte = array_pop($zeilen);
        while ($letzte !== '' && textbreite($letzte . '…', $groesse, $art) > $maxBreite) {
            $letzte = mb_substr($letzte, 0, -1);
        }
        $zeilen[] = rtrim($letzte, " ,.;:-–") . '…';
    }
    return $zeilen;
}

// ---------- Wettersymbole (vierfach gezeichnet, dann verkleinert = glatte Kanten) ----------

function dicke_linie(GdImage $im, float $x1, float $y1, float $x2, float $y2, float $d, int $farbe): void
{
    $len = max(0.001, hypot($x2 - $x1, $y2 - $y1));
    $nx = -($y2 - $y1) / $len * $d / 2;
    $ny = ($x2 - $x1) / $len * $d / 2;
    imagefilledpolygon($im, [
        (int) round($x1 + $nx), (int) round($y1 + $ny), (int) round($x2 + $nx), (int) round($y2 + $ny),
        (int) round($x2 - $nx), (int) round($y2 - $ny), (int) round($x1 - $nx), (int) round($y1 - $ny),
    ], $farbe);
    imagefilledellipse($im, (int) round($x1), (int) round($y1), (int) round($d), (int) round($d), $farbe);
    imagefilledellipse($im, (int) round($x2), (int) round($y2), (int) round($d), (int) round($d), $farbe);
}

function wetter_symbol(GdImage $ziel, string $art, int $x, int $y, int $groesse): void
{
    $n = $groesse * 4;
    $im = imagecreatetruecolor($n, $n);
    $weiss = grau($im, 255);
    $schwarz = grau($im, 0);
    imagefilledrectangle($im, 0, 0, $n, $n, $weiss);
    $u = $n / 100;          // Koordinaten 0..100
    $s = 6.5 * $u;          // Strichstärke

    $sonne = function (float $cx, float $cy, float $r) use ($im, $u, $s, $schwarz, $weiss) {
        imagefilledellipse($im, (int) ($cx * $u), (int) ($cy * $u), (int) (2 * $r * $u + $s), (int) (2 * $r * $u + $s), $schwarz);
        imagefilledellipse($im, (int) ($cx * $u), (int) ($cy * $u), (int) (2 * $r * $u - $s), (int) (2 * $r * $u - $s), $weiss);
        for ($i = 0; $i < 8; $i++) {
            $w = $i * M_PI / 4;
            $a = $r + 9;
            $b = $r + 17;
            dicke_linie($im, ($cx + cos($w) * $a) * $u, ($cy + sin($w) * $a) * $u,
                ($cx + cos($w) * $b) * $u, ($cy + sin($w) * $b) * $u, $s, $schwarz);
        }
    };
    $wolke = function (float $dx, float $dy) use ($im, $u, $s, $schwarz, $weiss) {
        $kreise = [[30, 60, 16], [52, 47, 23], [72, 62, 14]];
        foreach ([[$schwarz, $s / 2], [$weiss, -$s / 2]] as [$farbe, $plus]) {
            foreach ($kreise as [$cx, $cy, $r]) {
                $d = (int) (2 * $r * $u + 2 * $plus);
                imagefilledellipse($im, (int) (($cx + $dx) * $u), (int) (($cy + $dy) * $u), $d, $d, $farbe);
            }
            imagefilledrectangle($im, (int) ((30 + $dx) * $u), (int) ((60 + $dy) * $u),
                (int) ((72 + $dx) * $u), (int) ((76 + $dy) * $u + $plus), $farbe);
        }
    };

    switch ($art) {
        case 'sonne':
            $sonne(50, 50, 20);
            break;
        case 'teilweise':
            $sonne(62, 36, 14);
            $wolke(-6, 10);
            break;
        case 'wolke':
            $wolke(0, 0);
            break;
        case 'regen':
            $wolke(0, -14);
            foreach ([34, 51, 68] as $tx) {
                dicke_linie($im, $tx * $u, 74 * $u, ($tx - 5) * $u, 88 * $u, $s, $schwarz);
            }
            break;
        case 'schnee':
            $wolke(0, -14);
            foreach ([[33, 80], [52, 88], [70, 79]] as [$fx, $fy]) {
                for ($i = 0; $i < 3; $i++) {
                    $w = $i * M_PI / 3 + M_PI / 2;
                    dicke_linie($im, ($fx + cos($w) * 6) * $u, ($fy + sin($w) * 6) * $u,
                        ($fx - cos($w) * 6) * $u, ($fy - sin($w) * 6) * $u, $s * 0.6, $schwarz);
                }
            }
            break;
        case 'gewitter':
            $wolke(0, -14);
            $blitz = [55, 60, 41, 80, 51, 80, 44, 98, 64, 74, 54, 74, 61, 60];
            imagefilledpolygon($im, array_map(fn($v) => (int) ($v * $u), $blitz), $schwarz);
            break;
        case 'nebel':
            foreach ([[36, 18, 82], [50, 10, 72], [64, 24, 90], [78, 14, 66]] as [$ly, $l, $r]) {
                dicke_linie($im, $l * $u, $ly * $u, $r * $u, $ly * $u, $s, $schwarz);
            }
            break;
    }
    imagecopyresampled($ziel, $im, $x, $y, 0, 0, $groesse, $groesse, $n, $n);
}

// ---------- Gesamtbild ----------

function dashboard_zeichnen(array $d): GdImage
{
    $config = $d['config'];
    $im = imagecreatetruecolor(BREITE, HOEHE);
    imagealphablending($im, true);
    $weiss = grau($im, 255);
    $schwarz = grau($im, 0);
    $dunkel = grau($im, 0x33);
    $mittel = grau($im, 0x66);
    $linie = grau($im, 0xAA);
    imagefilledrectangle($im, 0, 0, BREITE, HOEHE, $weiss);
    $rechts = BREITE - RAND;

    // Raster: alles linksbündig. Spalte 1 bei RAND (Uhrzeit, Symbol, Überschriften),
    // Spalte 2 bei SPALTE2 (Termintitel, Wettertext).
    $spalte2 = RAND + 120;

    // ----- Kopf: Tag und Datum -----
    $wort = ['heute' => 'Heute', 'morgen' => 'Morgen'][$d['modus']] ?? $d['tag']->format('j.n.');
    $kicker = datum_deutsch($d['tag']);
    if ($d['modus'] === 'morgen') {
        $kicker = 'Vorschau · ' . $kicker;
    } elseif ($d['modus'] === 'datum') {
        $kicker = abstand_text($d['jetzt'], $d['tag']) . ' · ' . $kicker;
    }
    ueberschrift($im, mb_strtoupper($kicker), RAND, 44, $mittel);
    text($im, $wort, 56, 'leicht', RAND, 110, $schwarz);

    // ----- Wetter: Symbol in Spalte 1, Werte in Spalte 2 -----
    $w = $d['wetter'];
    if ($w['da']) {
        wetter_symbol($im, $w['symbol'], RAND - 6, 128, 96);
        // Heute: aktuelle Temperatur groß, Tageshöchstwert klein daneben.
        // Andere Tage (keine aktuelle Temperatur): der Höchstwert groß.
        $jetzt = $w['jetzt'] ?? null;
        $gross = $jetzt ?? $w['hoch'];
        $klein = $jetzt !== null ? '  max. ' . $w['hoch'] . '°' : '  max.';
        $x = $spalte2 + text($im, $gross . '°', 46, 'leicht', $spalte2, 180, $schwarz);
        text($im, $klein, 22, 'normal', $x, 180, $mittel);
        text($im, $w['beschreibung'], 19, 'normal', $spalte2, 212, $dunkel);
        if ($w['hinweis'] !== '') {
            text($im, $w['hinweis'], 18, 'fett', $spalte2, 240, $schwarz);
        }
    } else {
        $grund = !empty($w['ausserhalb']) ? 'Keine Wettervorhersage für diesen Tag' : 'Wetter gerade nicht verfügbar';
        text($im, $grund, 19, 'normal', $spalte2, 190, $mittel);
    }
    imagefilledrectangle($im, RAND, 258, $rechts, 259, $linie);

    // ----- unten: Fußzeile (linksbündig) -----
    $fussY = 786;
    $fuss = $config['ort_name'] . ' · aktualisiert ' . $d['jetzt']->format('H:i');
    $x = RAND + text($im, $fuss, 13, 'normal', RAND, $fussY, $mittel);
    if ($d['offline_seit'] !== null) {
        text($im, ' · ohne Netz, Daten von ' . date('H:i', $d['offline_seit']), 13, 'fett', $x, $fussY, $dunkel);
    }

    // ----- unten: DWD-Warnungen (ganz unten) und Erinnerungen als schwarze Balken -----
    $unten = $fussY - 26;
    $max = (int) $config['max_erinnerungen'];
    $warnungen = array_map(fn($t) => '⚠ ' . $t, array_slice($d['warnungen'] ?? [], 0, $max));
    $balken = array_merge(array_slice($d['erinnerungen'], 0, max(0, $max - count($warnungen))), $warnungen);
    if (($d['meldung'] ?? '') !== '') {
        array_unshift($balken, '✓ ' . $d['meldung']);   // Bestätigung einer Tasten-Aktion
    }
    foreach (array_reverse($balken) as $e) {
        $zeilen = umbrechen($e, 20, 'fett', $rechts - RAND - 32, 2);
        $hoehe = 22 + count($zeilen) * 28;
        $oben = $unten - $hoehe;
        imagefilledrectangle($im, RAND, $oben, $rechts, $unten, $schwarz);
        foreach ($zeilen as $i => $z) {
            text($im, $z, 20, 'fett', RAND + 16, $oben + 36 + $i * 28, $weiss);
        }
        $unten = $oben - 10;
    }

    // ----- Anziehen -----
    if ($w['da']) {
        $liste = $d['anziehen'];
        // Umbruch nur zwischen den Teilen, nie mitten in "dicke Handschuhe"
        $zeilen = [];
        foreach ($liste as $teil) {
            $letzte = end($zeilen);
            if ($letzte !== false && textbreite($letzte . '  ·  ' . $teil, 20, 'normal') <= $rechts - RAND) {
                $zeilen[count($zeilen) - 1] = $letzte . '  ·  ' . $teil;
            } else {
                $zeilen[] = $teil;
            }
        }
        $zeilen = $zeilen ? array_slice($zeilen, 0, 3) : ['Nichts Besonderes'];
        $oben = $unten - 10 - 30 - count($zeilen) * 28;
        imagefilledrectangle($im, RAND, $oben, $rechts, $oben + 1, $linie);
        ueberschrift($im, 'ANZIEHEN', RAND, $oben + 28, $mittel);
        foreach ($zeilen as $i => $z) {
            text($im, $z, 20, 'normal', RAND, $oben + 58 + $i * 28, $liste ? $schwarz : $mittel);
        }
        $unten = $oben;
    }

    // ----- Termine -----
    ueberschrift($im, 'TERMINE', RAND, 292, $mittel);
    $y = 304;
    $grenze = $unten - 6;
    $k = $d['kalender'];
    $termine = $k['termine'];
    $textX = $spalte2;
    $textBreite = $rechts - $textX;

    if (!$termine) {
        $meldung = $k['kein_kalender'] ? 'Noch kein Kalender eingetragen'
            : ($k['nicht_erreichbar'] ? 'Kalender gerade nicht erreichbar' : 'Keine Termine');
        text($im, $meldung, 20, 'normal', RAND, $y + 26, $mittel);
    } else {
        $max = min(count($termine), (int) $config['max_termine']);
        $zeilenJe = [];
        $gesamt = 0;
        for ($i = 0; $i < $max; $i++) {
            $zeilenJe[$i] = umbrechen($termine[$i]['titel'], 20, 'normal', $textBreite, 2);
            $gesamt += count($zeilenJe[$i]) * 26 + 7;
        }
        $passtAlles = $max === count($termine) && $y + $gesamt <= $grenze;
        $gezeigt = 0;
        for ($i = 0; $i < $max; $i++) {
            $h = count($zeilenJe[$i]) * 26 + 7;
            if (!$passtAlles && $y + $h > $grenze - 26) {
                break;
            }
            $t = $termine[$i];
            if ($t['ganztags']) {
                text($im, 'ganztags', 15, 'normal', RAND, $y + 24, $mittel);
            } else {
                text($im, $t['zeit'], 18, 'fett', RAND, $y + 25, $schwarz);
            }
            foreach ($zeilenJe[$i] as $j => $z) {
                text($im, $z, 20, 'normal', $textX, $y + 24 + $j * 26, $schwarz);
            }
            $y += $h;
            $gezeigt++;
        }
        if ($gezeigt < count($termine)) {
            text($im, '+ ' . (count($termine) - $gezeigt) . ' weitere', 17, 'normal', $textX, $y + 22, $mittel);
        }
    }

    if (!empty($d['tasten'])) {
        tasten_legende($im, $config['aktionen'] ?? []);
    }
    return $im;
}

// ---------- Tasten-Übersicht ----------
// Nach dem Aufwecken per Ein-/Ausschalter (dashboard.php?tasten=1): kleine Schilder
// am Bildrand, jeweils neben der Taste, die die Aktion auslöst.
// Senkrechte Mitte der Blättertasten in Bildpunkten – bei Bedarf hier nachjustieren.
const TASTE_OBEN_Y = 330;
const TASTE_UNTEN_Y = 480;

function tasten_legende(GdImage $im, array $aktionen): void
{
    $schwarz = grau($im, 0);
    $weiss = grau($im, 255);
    $groesse = 17;
    $hoehe = 44;
    // Fußzeile freiräumen, dort stehen die Schilder für Zurück und Home.
    imagefilledrectangle($im, 0, HOEHE - $hoehe - 6, BREITE, HOEHE, $weiss);
    foreach ($aktionen as $a) {
        $ort = (string) ($a['taste'] ?? '');
        $kurz = (string) ($a['kurz'] ?? '');
        if ($kurz === '') {
            continue;
        }
        [$text, $seite, $mitteY] = match ($ort) {
            'links_oben' => ['◀ ' . $kurz, 'links', TASTE_OBEN_Y],
            'links_unten' => ['◀ ' . $kurz, 'links', TASTE_UNTEN_Y],
            'rechts_oben' => [$kurz . ' ▶', 'rechts', TASTE_OBEN_Y],
            'rechts_unten' => [$kurz . ' ▶', 'rechts', TASTE_UNTEN_Y],
            'zurueck' => ['▼ Zurück: ' . $kurz, 'links', HOEHE - $hoehe / 2],
            'home' => ['Home: ' . $kurz . ' ▼', 'rechts', HOEHE - $hoehe / 2],
            default => ['', '', 0],
        };
        if ($text === '') {
            continue;
        }
        // Unten stehen zwei Schilder nebeneinander – dort etwas kleinere Schrift.
        $g = in_array($ort, ['zurueck', 'home'], true) ? $groesse - 2 : $groesse;
        $breite = textbreite($text, $g, 'fett') + 28;
        $x1 = $seite === 'links' ? 0 : BREITE - $breite;
        $y1 = (int) ($mitteY - $hoehe / 2);
        imagefilledrectangle($im, $x1, $y1, $x1 + $breite - 1, $y1 + $hoehe - 1, $schwarz);
        imagefilledrectangle($im, $x1 + 3, $y1 + 3, $x1 + $breite - 4, $y1 + $hoehe - 4, $weiss);
        text($im, $text, $g, 'fett', $x1 + 14, $y1 + 30, $schwarz);
    }
}

// Ersatzbild, falls etwas Unerwartetes schiefgeht – lieber ein Hinweis als ein leeres Display.
function fehlerbild(string $zeit): GdImage
{
    $im = imagecreatetruecolor(BREITE, HOEHE);
    imagefilledrectangle($im, 0, 0, BREITE, HOEHE, grau($im, 255));
    text($im, 'Kleine Pause', 40, 'leicht', RAND, 360, grau($im, 0));
    text($im, 'Das Dashboard konnte gerade nicht erstellt werden.', 16, 'normal', RAND, 410, grau($im, 0x33));
    text($im, 'Es versucht es beim nächsten Abruf erneut.', 16, 'normal', RAND, 438, grau($im, 0x33));
    text($im, 'Stand ' . $zeit, 13, 'normal', RAND, 786, grau($im, 0x66));
    return $im;
}
