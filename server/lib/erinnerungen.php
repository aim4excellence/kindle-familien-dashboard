<?php
declare(strict_types=1);

/*
 * erinnerungen.txt – eine Erinnerung pro Zeile:
 *   Di: Sportsachen einpacken          (Wochentag)
 *   Mo,Mi: ...   /   Mo-Fr: ...         (mehrere Wochentage, Bereich)
 *   2026-12-24: ...  /  24.12.2026: ... (genau dieses Datum)
 *   24.12.: ...                         (jedes Jahr)
 * Gibt es für einen Tag einen Datumseintrag, ersetzt er die Wochentagseinträge.
 */

const ERINNERUNG_WOCHENTAGE = ['so' => 0, 'mo' => 1, 'di' => 2, 'mi' => 3, 'do' => 4, 'fr' => 5, 'sa' => 6];

function erinnerungen_laden(string $datei, DateTimeImmutable $tag): array
{
    $ergebnis = ['datum' => [], 'wochentag' => [], 'warnungen' => [], 'datei_da' => is_file($datei)];
    if (!$ergebnis['datei_da']) {
        return $ergebnis;
    }
    $text = str_replace(["\r\n", "\r"], "\n", als_utf8((string) file_get_contents($datei)));
    $wt = (int) $tag->format('w');

    foreach (explode("\n", $text) as $nr => $zeile) {
        $zeile = trim($zeile);
        if ($zeile === '' || str_starts_with($zeile, '#')) {
            continue;
        }
        if (!preg_match('/^([^:]+?)\s*:\s*(.+)$/u', $zeile, $m)) {
            $ergebnis['warnungen'][] = 'Zeile ' . ($nr + 1) . ': kein Doppelpunkt';
            continue;
        }
        $text = trim($m[2]);
        $passtDatum = false;
        $passtWt = false;
        $verstanden = true;
        foreach (preg_split('/\s*,\s*/', mb_strtolower(trim($m[1]))) as $teil) {
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $teil, $d)) {
                $passtDatum = $passtDatum || $tag->format('Y-m-d') === "$d[1]-$d[2]-$d[3]";
            } elseif (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})?$/', $teil, $d)) {
                $gleich = (int) $d[1] === (int) $tag->format('j') && (int) $d[2] === (int) $tag->format('n');
                if (!empty($d[3])) {
                    $gleich = $gleich && (int) $d[3] === (int) $tag->format('Y');
                }
                $passtDatum = $passtDatum || $gleich;
            } elseif (preg_match('/^([a-zä]{2})[a-zä]*\s*-\s*([a-zä]{2})[a-zä]*$/u', $teil, $d)
                && isset(ERINNERUNG_WOCHENTAGE[$d[1]], ERINNERUNG_WOCHENTAGE[$d[2]])) {
                // Bereich wie Mo-Fr (auch über das Wochenende, z. B. Fr-Mo)
                $von = ERINNERUNG_WOCHENTAGE[$d[1]];
                $bis = ERINNERUNG_WOCHENTAGE[$d[2]];
                $passtWt = $passtWt || ((($wt - $von + 7) % 7) <= (($bis - $von + 7) % 7));
            } elseif (preg_match('/^([a-zä]{2})[a-zä]*$/u', $teil, $d) && isset(ERINNERUNG_WOCHENTAGE[$d[1]])) {
                $passtWt = $passtWt || ERINNERUNG_WOCHENTAGE[$d[1]] === $wt;
            } else {
                $verstanden = false;
            }
        }
        if (!$verstanden) {
            $ergebnis['warnungen'][] = 'Zeile ' . ($nr + 1) . ': "' . $m[1] . '" nicht verstanden';
        }
        if ($passtDatum) {
            $ergebnis['datum'][] = $text;
        } elseif ($passtWt) {
            $ergebnis['wochentag'][] = $text;
        }
    }
    $ergebnis['heute'] = $ergebnis['datum'] ?: $ergebnis['wochentag'];
    return $ergebnis;
}
