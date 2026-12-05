<?php
// Selbsttest für Parser und Erinnerungen:  php /app/test/ical-test.php
declare(strict_types=1);

require dirname(__DIR__) . '/lib/hilfen.php';
require dirname(__DIR__) . '/lib/ical.php';
require dirname(__DIR__) . '/lib/erinnerungen.php';
require dirname(__DIR__) . '/lib/anziehen.php';

$tz = new DateTimeZone('Europe/Berlin');
$events = ical_lese((string) file_get_contents(__DIR__ . '/test.ics'), $tz);
$fehler = 0;

function am(array $events, string $datum, DateTimeZone $tz): array
{
    return array_map(fn($t) => $t['zeit'] . ' ' . $t['titel'],
        ical_termine_am($events, new DateTimeImmutable($datum, $tz)));
}

function pruefe(string $name, bool $ok, $info = null): void
{
    global $fehler;
    echo ($ok ? '  ok   ' : '  FEHLER ') . $name . ($ok || $info === null ? '' : ' → ' . json_encode($info, JSON_UNESCAPED_UNICODE)) . "\n";
    $fehler += $ok ? 0 : 1;
}

$di = am($events, '2026-12-01', $tz);
echo "Dienstag, 1.12.2026:\n  " . implode("\n  ", $di) . "\n\n";
$soll = [
    'ganztags Adventskalender auffüllen',
    'ganztags Geburtstag Tante Ute',
    'ganztags Oma zu Besuch',
    'ganztags Papiertonne rausstellen',
    '07:30 Miete prüfen',
    '09:00 Telko mit dem Büro',
    '11:30 Wochenmarkt (verschoben)',
    '15:00 Abholung Paket bei der Post und danach noch schnell zum Baumarkt wegen der Lichterkette, Batterien für den Rauchmelder und Vogelfutter',
    '16:30 Kinderturnen KISS',
    '19:30 Elternabend Kita',
];
pruefe('1.12. genau die erwarteten Termine (Serien, UTC, RECURRENCE-ID, gefaltete Zeile)', $di === $soll, $di);
pruefe('keine FEHLER-Termine (COUNT, EXDATE, UNTIL, CANCELLED)', !preg_grep('/FEHLER/', $di));

$t = am($events, '2026-12-08', $tz);
pruefe('8.12.: Wochenmarkt wieder 10:00, Chor wieder da, Papiertonne nicht (INTERVAL=2)',
    in_array('10:00 Wochenmarkt', $t, true) && in_array('20:00 FEHLER: Chor (EXDATE)', $t, true)
    && !in_array('ganztags Papiertonne rausstellen', $t, true), $t);
pruefe('15.12.: Papiertonne (INTERVAL=2)', in_array('ganztags Papiertonne rausstellen', am($events, '2026-12-15', $tz), true));
pruefe('25.12.2026 (Fr): letzter Freitag (-1FR)', in_array('18:00 Spieleabend (letzter Freitag)', am($events, '2026-12-25', $tz), true));
pruefe('18.12.2026 (Fr): kein letzter Freitag', !preg_grep('/Spieleabend/', am($events, '2026-12-18', $tz)));
pruefe('27.3.2026 (letzter Fr, vor Zeitumstellung) 18:00', in_array('18:00 Spieleabend (letzter Freitag)', am($events, '2026-03-27', $tz), true));
pruefe('5.1.2027: Elternabend am 1. Dienstag', in_array('19:30 Elternabend Kita', am($events, '2027-01-05', $tz), true));
pruefe('3.11.2026: COUNT=5 noch aktiv (3. Termin)', in_array('09:00 FEHLER: COUNT abgelaufen', am($events, '2026-11-03', $tz), true));
pruefe('6.11.2026: COUNT=5 vorbei', !preg_grep('/COUNT/', am($events, '2026-11-06', $tz)));
pruefe('24.11.2026: UNTIL-Tag noch drin', (bool) preg_grep('/UNTIL/', am($events, '2026-11-24', $tz)));
pruefe('1.12.2030: Geburtstag jährlich', in_array('ganztags Geburtstag Tante Ute', am($events, '2030-12-01', $tz), true));
pruefe('2.12.: Oma (mehrtägig, letzter Tag)', in_array('ganztags Oma zu Besuch', am($events, '2026-12-02', $tz), true));
pruefe('3.12.: Oma nicht mehr (DTEND exklusiv)', !in_array('ganztags Oma zu Besuch', am($events, '2026-12-03', $tz), true));

// Mehrtägiger Termin mit Uhrzeit, BOM, Windows-Zeilenenden, Zeitzone Windows-Name
$ics = "\xEF\xBB\xBFBEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nUID:x\r\nDTSTART;TZID=\"W. Europe Standard Time\":20261130T200000\r\n"
    . "DTEND;TZID=\"W. Europe Standard Time\":20261202T100000\r\nSUMMARY:Dienstreise\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
$ev2 = ical_lese($ics, $tz);
pruefe('mehrtägig mit Uhrzeit: 30.11. ab 20:00', am($ev2, '2026-11-30', $tz) === ['20:00 Dienstreise']);
pruefe('mehrtägig mit Uhrzeit: 1.12. ganztags', am($ev2, '2026-12-01', $tz) === ['ganztags Dienstreise']);
pruefe('mehrtägig mit Uhrzeit: 2.12. bis 10:00', am($ev2, '2026-12-02', $tz) === ['bis 10:00 Dienstreise']);

// Abgesagter Einzeltermin einer Serie
$ics = "BEGIN:VCALENDAR\nBEGIN:VEVENT\nUID:s\nDTSTART:20261201T090000Z\nRRULE:FREQ=DAILY\nSUMMARY:Täglich\nEND:VEVENT\n"
    . "BEGIN:VEVENT\nUID:s\nRECURRENCE-ID:20261203T090000Z\nDTSTART:20261203T090000Z\nSTATUS:CANCELLED\nSUMMARY:Täglich\nEND:VEVENT\nEND:VCALENDAR\n";
$ev3 = ical_lese($ics, $tz);
pruefe('Serie täglich am 2.12. (UTC 9 Uhr = 10:00)', am($ev3, '2026-12-02', $tz) === ['10:00 Täglich']);
pruefe('abgesagter Einzeltermin am 3.12. fehlt', am($ev3, '2026-12-03', $tz) === []);

// Erinnerungen
$datei = sys_get_temp_dir() . '/erinnerungen-test.txt';
file_put_contents($datei, "\xEF\xBB\xBF# Kommentar\nDi: Sport\nMo,Mi: Brotdose\nMo-Fr: Schule\n2026-12-24: Heiligabend\n24.12.: Jedes Jahr\nQuatsch: kaputt\n");
$e = erinnerungen_laden($datei, new DateTimeImmutable('2026-12-01', $tz));
pruefe('Erinnerung Di (mit BOM)', $e['heute'] === ['Sport', 'Schule'], $e['heute']);
$e = erinnerungen_laden($datei, new DateTimeImmutable('2026-12-24', $tz));
pruefe('Datum ersetzt Wochentag (24.12. ist Do)', $e['heute'] === ['Heiligabend', 'Jedes Jahr'], $e['heute']);
pruefe('Warnung für unverständliche Zeile', count($e['warnungen']) === 1, $e['warnungen']);
$e = erinnerungen_laden($datei, new DateTimeImmutable('2027-12-24', $tz));
pruefe('24.12. jedes Jahr, 2026-12-24 nur einmal', $e['heute'] === ['Jedes Jahr'], $e['heute']);
unlink($datei);

// Anziehen
$regeln = (include dirname(__DIR__) . '/config.php')['anziehen'];
$w = ['da' => true, 'tief' => 2, 'hoch' => 6, 'regen' => 3.0, 'schnee' => false];
pruefe('Anziehen bei 2/6°, 3 mm Regen', anziehen_liste($regeln, $w)
    === ['Mütze', 'Schal', 'Handschuhe', 'Winterstiefel', 'Matschhose', 'Gummistiefel'], anziehen_liste($regeln, $w));
$w = ['da' => true, 'tief' => 12, 'hoch' => 22, 'regen' => 0.2, 'schnee' => false];
pruefe('Anziehen bei 12/22°: leichte Jacke', anziehen_liste($regeln, $w) === ['leichte Jacke'], anziehen_liste($regeln, $w));
$w = ['da' => true, 'tief' => 15, 'hoch' => 23, 'regen' => 0, 'schnee' => false];
pruefe('Anziehen bei 23°: Sonnenhut, Sonnencreme', anziehen_liste($regeln, $w) === ['Sonnenhut', 'Sonnencreme'], anziehen_liste($regeln, $w));
$w = ['da' => true, 'tief' => -3, 'hoch' => 1, 'regen' => 4.0, 'schnee' => true];
pruefe('Anziehen bei Schnee, Hoch 1°: kein Gummistiefel', !in_array('Gummistiefel', anziehen_liste($regeln, $w), true)
    && anziehen_liste($regeln, $w)[0] === 'Schneeanzug', anziehen_liste($regeln, $w));

echo $fehler === 0 ? "\nAlle Tests bestanden.\n" : "\n$fehler Test(s) fehlgeschlagen.\n";
exit($fehler === 0 ? 0 : 1);
