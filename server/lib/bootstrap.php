<?php
// Gemeinsamer Start für index.php und dashboard.php:
// Konfiguration laden, Zeitzone setzen, Zugriff prüfen.

declare(strict_types=1);

define('APP_DIR', getenv('APP_DIR') ?: dirname(__DIR__));

require_once APP_DIR . '/lib/hilfen.php';
require_once APP_DIR . '/lib/http.php';
require_once APP_DIR . '/lib/ical.php';
require_once APP_DIR . '/lib/wetter.php';
require_once APP_DIR . '/lib/erinnerungen.php';
require_once APP_DIR . '/lib/anziehen.php';
require_once APP_DIR . '/lib/aktionen.php';
require_once APP_DIR . '/lib/zeichnen.php';
require_once APP_DIR . '/lib/png.php';

function lade_config(): array
{
    $standard = [
        'ort_name' => 'Zuhause',
        'zeitzone' => 'Europe/Berlin',
        'erlaubte_ips' => ['192.168.0.0/16', '10.0.0.0/8', '172.16.0.0/12', '127.0.0.1'],
        'kalender' => [],
        'morgen_ab_stunde' => 17,
        'max_termine' => 9,
        'max_erinnerungen' => 2,
        'regen_hinweis' => ['schwelle' => 0.3, 'von' => 6, 'bis' => 21],
        'beispieldaten' => false,
        'ha_url' => '',
        'ha_token' => '',
        'ha_token_datei' => APP_DIR . '/ha-token.txt',
        'ha_wetter' => 'weather.forecast_home',
        'ha_warnungen' => [],
        'html_neuladen_minuten' => 15,
        'cache_minuten' => 15,
        'anziehen' => [],
        'aktionen' => [],
        'cache_ordner' => APP_DIR . '/cache',
        'erinnerungen_datei' => APP_DIR . '/erinnerungen.txt',
    ];
    $datei = APP_DIR . '/config.php';
    $eigene = is_file($datei) ? (include $datei) : [];
    if (!is_array($eigene)) {
        $eigene = [];
    }
    $config = array_replace($standard, $eigene);
    $config['regen_hinweis'] = array_replace($standard['regen_hinweis'], (array) $config['regen_hinweis']);
    // Platzhalter und leere Einträge ignorieren.
    $config['kalender'] = array_values(array_filter(
        (array) $config['kalender'],
        fn($k) => is_string($k) && trim($k) !== '' && !str_starts_with($k, 'HIER_')
    ));
    // Beispieldaten: ohne eigenen Kalender erfundene Termine zeigen (Wetter: lib/wetter.php).
    if (!$config['kalender'] && !empty($config['beispieldaten'])) {
        $config['kalender'] = [APP_DIR . '/beispiel/beispiel-kalender.ics'];
    }
    return $config;
}

function ip_erlaubt(string $ip, array $liste): bool
{
    // IPv4-Adresse in IPv6-Schreibweise (::ffff:192.168.178.5) vereinheitlichen.
    if (str_starts_with($ip, '::ffff:')) {
        $ip = substr($ip, 7);
    }
    $ipBin = @inet_pton($ip);
    if ($ipBin === false) {
        return false;
    }
    foreach ($liste as $eintrag) {
        [$netz, $bits] = array_pad(explode('/', trim((string) $eintrag), 2), 2, null);
        $netzBin = @inet_pton($netz);
        if ($netzBin === false || strlen($netzBin) !== strlen($ipBin)) {
            continue;
        }
        $bits = $bits === null ? strlen($netzBin) * 8 : (int) $bits;
        $ganz = intdiv($bits, 8);
        $rest = $bits % 8;
        if (substr($ipBin, 0, $ganz) !== substr($netzBin, 0, $ganz)) {
            continue;
        }
        if ($rest === 0) {
            return true;
        }
        $maske = (0xFF << (8 - $rest)) & 0xFF;
        if ((ord($ipBin[$ganz]) & $maske) === (ord($netzBin[$ganz]) & $maske)) {
            return true;
        }
    }
    return false;
}

$CONFIG = lade_config();
date_default_timezone_set($CONFIG['zeitzone']);

if (PHP_SAPI !== 'cli' && !ip_erlaubt($_SERVER['REMOTE_ADDR'] ?? '', (array) $CONFIG['erlaubte_ips'])) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "403 Zugriff verweigert\n";
    exit;
}
