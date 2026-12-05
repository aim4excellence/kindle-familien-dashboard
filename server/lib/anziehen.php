<?php
declare(strict_types=1);

// Wendet die Anzieh-Regeln aus config.php auf das Wetter an.
function anziehen_liste(array $regeln, array $wetter): array
{
    if (empty($wetter['da'])) {
        return [];
    }
    $liste = [];
    foreach ($regeln as $r) {
        if (empty($r['text'])) {
            continue;
        }
        $ok = true;
        if (isset($r['min_unter'])) {
            $ok = $ok && $wetter['tief'] < $r['min_unter'];
        }
        if (isset($r['max_unter'])) {
            $ok = $ok && $wetter['hoch'] < $r['max_unter'];
        }
        if (isset($r['max_ueber'])) {
            $ok = $ok && $wetter['hoch'] > $r['max_ueber'];
        }
        if (isset($r['regen_ab'])) {
            $ok = $ok && $wetter['regen'] >= $r['regen_ab'];
        }
        if (isset($r['schnee'])) {
            $ok = $ok && $wetter['schnee'] === (bool) $r['schnee'];
        }
        if ($ok && !in_array($r['text'], $liste, true)) {
            $liste[] = $r['text'];
        }
    }
    return $liste;
}
