<?php
declare(strict_types=1);

// Wetter und DWD-Warnungen kommen aus Home Assistant – dieselbe Quelle wie die
// Alexa-Ansage (weather.forecast_home = met.no, DWD-Warnwetter-Integration).

// HA-Wetterzustände → [Beschreibung, Symbol]
const WETTER_ZUSTAENDE = [
    'sunny' => ['Sonnig', 'sonne'],
    'clear-night' => ['Klar', 'sonne'],
    'partlycloudy' => ['Teils bewölkt', 'teilweise'],
    'cloudy' => ['Bedeckt', 'wolke'],
    'fog' => ['Nebel', 'nebel'],
    'rainy' => ['Regen', 'regen'],
    'pouring' => ['Starker Regen', 'regen'],
    'snowy' => ['Schnee', 'schnee'],
    'snowy-rainy' => ['Schneeregen', 'schnee'],
    'hail' => ['Hagel', 'gewitter'],
    'lightning' => ['Gewitter', 'gewitter'],
    'lightning-rainy' => ['Gewitter mit Regen', 'gewitter'],
    'windy' => ['Windig', 'wolke'],
    'windy-variant' => ['Windig und bewölkt', 'wolke'],
    'exceptional' => ['Unwetter', 'gewitter'],
];
const SCHNEE_ZUSTAENDE = ['snowy', 'snowy-rainy'];

function grad(float $t): int
{
    $r = (int) round($t);
    return $r === 0 ? 0 : $r;   // kein "-0°"
}

// Home-Assistant-Token: aus config.php ('ha_token') oder aus der Datei ha-token.txt.
function ha_token(array $config): string
{
    $token = trim((string) ($config['ha_token'] ?? ''));
    if ($token === '' && is_file($config['ha_token_datei'])) {
        $token = trim((string) @file_get_contents($config['ha_token_datei']));
    }
    return $token;
}

// Eine Abfrage an die HA-REST-API, mit Zwischenspeicher. $body = null → GET.
function ha_holen(array $config, string $pfad, ?array $body = null): array
{
    $token = ha_token($config);
    if ($token === '' || trim((string) $config['ha_url']) === '') {
        if (!empty($config['beispieldaten'])) {
            return ['inhalt' => beispielwetter($config, $pfad, $body), 'stand' => time(), 'status' => 'frisch', 'fehler' => ''];
        }
        return ['inhalt' => null, 'stand' => null, 'status' => 'fehler', 'fehler' => 'Home Assistant nicht eingerichtet'];
    }
    $curl = [CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Content-Type: application/json']];
    if ($body !== null) {
        $curl[CURLOPT_POST] = true;
        $curl[CURLOPT_POSTFIELDS] = json_encode($body);
    }
    return hole_mit_cache(rtrim($config['ha_url'], '/') . $pfad, $config['cache_ordner'], (int) $config['cache_minuten'],
        fn($inhalt) => is_array(json_decode($inhalt, true)), $curl);
}

// Erfundenes Wetter im Format der Home-Assistant-Antworten ('beispieldaten' => true
// und kein Home Assistant eingetragen). Je Datum immer gleich, damit man es wiedererkennt.
function beispielwetter(array $config, string $pfad, ?array $body): string
{
    $tz = new DateTimeZone($config['zeitzone']);
    $heute = new DateTimeImmutable('today', $tz);
    // [Zustand, Höchstwert, Tiefstwert, Regen mm, Regenstunden]
    $muster = [
        ['partlycloudy', 6, 1, 0.0, []],
        ['rainy', 9, 4, 6.5, [15, 16, 17]],
        ['cloudy', 4, -1, 0.0, []],
        ['snowy', 1, -4, 3.0, [8, 9, 10]],
        ['sunny', 3, -3, 0.0, []],
        ['rainy', 11, 6, 2.0, [7, 8]],
        ['fog', 2, -2, 0.0, []],
    ];
    $fuer = fn(DateTimeImmutable $d) => $muster[(int) $d->format('z') % count($muster)];

    if (str_starts_with($pfad, '/api/states/')) {
        $m = $fuer($heute);
        $stunde = (int) (new DateTimeImmutable('now', $tz))->format('G');
        $jetzt = $m[2] + ($m[1] - $m[2]) * max(0, 1 - abs($stunde - 14) / 8);
        return json_encode(['state' => $m[0], 'attributes' => ['temperature' => round($jetzt, 1)]]);
    }
    $liste = [];
    if (($body['type'] ?? '') === 'hourly') {
        $start = new DateTimeImmutable(date('Y-m-d H:00'), $tz);
        for ($h = 0; $h < 48; $h++) {
            $zeit = $start->modify("+$h hours");
            $m = $fuer($zeit->setTime(0, 0));
            $regen = in_array((int) $zeit->format('G'), $m[4], true) ? round($m[3] / max(1, count($m[4])), 1) : 0.0;
            $liste[] = ['datetime' => $zeit->format(DATE_ATOM), 'condition' => $regen > 0 ? $m[0] : 'cloudy',
                'precipitation' => $regen, 'temperature' => $m[1]];
        }
    } else {
        for ($t = -14; $t <= 14; $t++) {
            $d = $heute->modify(sprintf('%+d day', $t));
            $m = $fuer($d);
            $liste[] = ['datetime' => $d->format(DATE_ATOM), 'condition' => $m[0], 'temperature' => $m[1],
                'templow' => $m[2], 'precipitation' => $m[3]];
        }
    }
    return json_encode(['service_response' => [$config['ha_wetter'] => ['forecast' => $liste]]]);
}

// Vorhersageliste (daily|hourly) aus weather.get_forecasts
function ha_vorhersage(array $config, string $typ): array
{
    $a = ha_holen($config, '/api/services/weather/get_forecasts?return_response',
        ['entity_id' => $config['ha_wetter'], 'type' => $typ]);
    $json = $a['inhalt'] !== null ? json_decode($a['inhalt'], true) : null;
    $a['liste'] = $json['service_response'][$config['ha_wetter']]['forecast'] ?? [];
    return $a;
}

// Wetter für einen Tag. 'da' = false, wenn nichts verfügbar ist.
function wetter_laden(array $config, DateTimeImmutable $tag): array
{
    $tz = $tag->getTimezone();
    $lokal = fn(string $zeit) => (new DateTimeImmutable($zeit))->setTimezone($tz);
    $datum = $tag->format('Y-m-d');

    $tage = ha_vorhersage($config, 'daily');
    $w = ['status' => $tage['status'], 'fehler' => $tage['fehler'], 'stand' => $tage['stand'],
        'da' => false, 'stunden' => [], 'ausserhalb' => false];
    $eintrag = null;
    foreach ($tage['liste'] as $e) {
        if ($lokal($e['datetime'])->format('Y-m-d') === $datum) {
            $eintrag = $e;
            break;
        }
    }
    if ($eintrag === null) {
        if ($w['status'] !== 'fehler') {
            $w['fehler'] = 'keine Vorhersage für ' . $datum;
            $w['ausserhalb'] = true;
        }
        return $w;
    }

    $zustand = (string) ($eintrag['condition'] ?? 'cloudy');
    $w['da'] = true;
    $w['code'] = $zustand;
    [$w['beschreibung'], $w['symbol']] = WETTER_ZUSTAENDE[$zustand] ?? ['Wechselhaft', 'wolke'];
    $w['hoch'] = grad((float) $eintrag['temperature']);
    $w['tief'] = grad((float) ($eintrag['templow'] ?? $eintrag['temperature']));
    $w['regen'] = round((float) ($eintrag['precipitation'] ?? 0), 1);   // mm am Tag
    $w['schnee'] = in_array($zustand, SCHNEE_ZUSTAENDE, true);

    // Aktuelle Temperatur nur für heute
    $w['jetzt'] = null;
    if ($datum === date('Y-m-d')) {
        $s = ha_holen($config, '/api/states/' . $config['ha_wetter']);
        $t = $s['inhalt'] !== null ? (json_decode($s['inhalt'], true)['attributes']['temperature'] ?? null) : null;
        $w['jetzt'] = is_numeric($t) ? grad((float) $t) : null;
    }

    // Stundenwerte (HA liefert 48 Stunden) und Hinweis "Regen ab X Uhr"
    $rh = $config['regen_hinweis'];
    $w['hinweis'] = '';
    $abStunde = $datum === date('Y-m-d') ? (int) date('G') : 0;
    foreach (ha_vorhersage($config, 'hourly')['liste'] as $e) {
        $zeit = $lokal($e['datetime']);
        if ($zeit->format('Y-m-d') !== $datum) {
            continue;
        }
        $stunde = (int) $zeit->format('G');
        $mm = (float) ($e['precipitation'] ?? 0);
        $schnee = in_array($e['condition'] ?? '', SCHNEE_ZUSTAENDE, true);
        $w['stunden'][$stunde] = ['regen' => $mm, 'code' => $e['condition'] ?? '', 'schnee' => $schnee];
        if ($w['hinweis'] === '' && $stunde >= max($rh['von'], $abStunde) && $stunde <= $rh['bis'] && $mm >= $rh['schwelle']) {
            $w['hinweis'] = ($schnee ? 'Schnee' : 'Regen') . " ab $stunde Uhr";
        }
    }
    // Liegen Stundenwerte für den Tag vor, zählen für Regen und Schnee nur die Stunden 'von'–'bis'.
    $tagsueber = array_filter($w['stunden'], fn($s, $h) => $h >= $rh['von'] && $h <= $rh['bis'], ARRAY_FILTER_USE_BOTH);
    if (count($tagsueber) >= 6) {
        $w['regen'] = round(array_sum(array_column($tagsueber, 'regen')), 1);
        $w['schnee'] = $w['schnee'] || in_array(true, array_column($tagsueber, 'schnee'), true);
    }
    return $w;
}

// Amtliche DWD-Warnungen, die den Tag berühren, schwerste zuerst.
// Rückgabe: Liste von Texten wie "Warnung vor Frost" (Balken steht, solange sie gilt).
function dwd_warnungen(array $config, DateTimeImmutable $tag): array
{
    $tz = $tag->getTimezone();
    $tagAnfang = $tag->setTime(0, 0);
    $tagEnde = $tagAnfang->modify('+1 day');
    $liste = [];
    foreach ((array) $config['ha_warnungen'] as $sensor) {
        $a = ha_holen($config, '/api/states/' . $sensor);
        $attr = $a['inhalt'] !== null ? (json_decode($a['inhalt'], true)['attributes'] ?? []) : [];
        for ($n = 1; $n <= (int) ($attr['warning_count'] ?? 0); $n++) {
            $titel = trim((string) ($attr["warning_{$n}_headline"] ?? ''));
            if ($titel === '' || isset($liste[$titel])) {
                continue;
            }
            $start = !empty($attr["warning_{$n}_start"]) ? (new DateTimeImmutable($attr["warning_{$n}_start"]))->setTimezone($tz) : null;
            $ende = !empty($attr["warning_{$n}_end"]) ? (new DateTimeImmutable($attr["warning_{$n}_end"]))->setTimezone($tz) : null;
            if (($start !== null && $start >= $tagEnde) || ($ende !== null && $ende <= $tagAnfang)) {
                continue;
            }
            // "Amtliche WARNUNG vor STARKEM REGEN" → "Warnung vor Starkem Regen"
            $kurz = preg_match('/^Amtliche\s+(\S+)\s+vor\s+(.+)$/u', $titel, $m)
                ? mb_convert_case($m[1], MB_CASE_TITLE) . ' vor ' . mb_convert_case($m[2], MB_CASE_TITLE) : $titel;
            $liste[$titel] = ['text' => $kurz, 'stufe' => (int) ($attr["warning_{$n}_level"] ?? 0)];
        }
    }
    uasort($liste, fn($a, $b) => $b['stufe'] <=> $a['stufe']);
    return array_values(array_column($liste, 'text'));
}
