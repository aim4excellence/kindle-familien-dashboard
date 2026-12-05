<?php
// Lädt die Programmteile für die Tests. Läuft im Docker-Image (GD mit FreeType und DejaVu-Schriften).
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

putenv('APP_DIR=' . dirname(__DIR__));
require dirname(__DIR__) . '/lib/bootstrap.php';

const TEST_ZEITZONE = 'Europe/Berlin';

// Eine Konfiguration wie aus config.php, mit eigenem Zwischenspeicher je Testlauf.
function test_config(array $eigene = []): array
{
    static $cache = null;
    $cache ??= sys_get_temp_dir() . '/kindle-dashboard-test-' . getmypid();
    return array_replace([
        'ort_name' => 'Teststadt',
        'zeitzone' => TEST_ZEITZONE,
        'erlaubte_ips' => ['127.0.0.1'],
        'kalender' => [],
        'beispieldaten' => false,
        'morgen_ab_stunde' => 19,
        'max_termine' => 9,
        'max_erinnerungen' => 2,
        'regen_hinweis' => ['schwelle' => 0.3, 'von' => 6, 'bis' => 21],
        'ha_url' => '',
        'ha_token' => '',
        'ha_token_datei' => '/gibt/es/nicht',
        'ha_wetter' => 'weather.forecast_home',
        'ha_warnungen' => [],
        'cache_minuten' => 15,
        'anziehen' => [],
        'aktionen' => [],
        'cache_ordner' => $cache,
        'erinnerungen_datei' => '/gibt/es/nicht',
    ], $eigene);
}

function test_tag(string $datum): DateTimeImmutable
{
    return new DateTimeImmutable($datum, new DateTimeZone(TEST_ZEITZONE));
}
