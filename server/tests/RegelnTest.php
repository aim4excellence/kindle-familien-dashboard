<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Erinnerungen, Anzieh-Regeln, Anzeige-Tag und IP-Freigabe.
final class RegelnTest extends TestCase
{
    private static string $datei;

    public static function setUpBeforeClass(): void
    {
        self::$datei = sys_get_temp_dir() . '/erinnerungen-test-' . getmypid() . '.txt';
        file_put_contents(self::$datei, "\xEF\xBB\xBF# Kommentar\r\nDi: Sport\nMo,Mi: Brotdose\nMo-Fr: Schule\nFr-Mo: Wochenende\n"
            . "2026-12-24: Heiligabend\n24.12.: Jedes Jahr\n1.1.2027: Neujahr\nQuatsch: kaputt\nohne Doppelpunkt\n");
    }

    public static function tearDownAfterClass(): void
    {
        @unlink(self::$datei);
    }

    public static function erinnerungsFaelle(): array
    {
        return [
            'Dienstag, BOM und CRLF' => ['2026-12-01', ['Sport', 'Schule']],
            'Mittwoch: Liste und Bereich' => ['2026-12-02', ['Brotdose', 'Schule']],
            'Samstag: Bereich über das Wochenende' => ['2026-12-05', ['Wochenende']],
            'Datum ersetzt Wochentage' => ['2026-12-24', ['Heiligabend', 'Jedes Jahr']],
            'jährlich ohne Jahreszahl' => ['2027-12-24', ['Jedes Jahr']],
            'Datum mit Jahreszahl' => ['2027-01-01', ['Neujahr']],
        ];
    }

    #[DataProvider('erinnerungsFaelle')]
    public function testErinnerungen(string $datum, array $erwartet): void
    {
        $this->assertSame($erwartet, erinnerungen_laden(self::$datei, test_tag($datum))['heute']);
    }

    public function testFehlerhafteZeilenWerdenGemeldetStattIgnoriert(): void
    {
        $w = erinnerungen_laden(self::$datei, test_tag('2026-12-01'))['warnungen'];
        $this->assertCount(2, $w);
        $this->assertStringContainsString('nicht verstanden', $w[0]);
        $this->assertStringContainsString('kein Doppelpunkt', $w[1]);
    }

    public function testFehlendeErinnerungsdatei(): void
    {
        $e = erinnerungen_laden('/gibt/es/nicht', test_tag('2026-12-01'));
        $this->assertFalse($e['datei_da']);
    }

    public static function anziehFaelle(): array
    {
        $w = fn(int $hoch, int $tief, float $regen = 0, bool $schnee = false) =>
            ['da' => true, 'hoch' => $hoch, 'tief' => $tief, 'regen' => $regen, 'schnee' => $schnee];
        return [
            'kalt und trocken' => [$w(3, -2), ['Mütze', 'Handschuhe']],
            'mild' => [$w(18, 9), ['leichte Jacke']],
            'heiß' => [$w(28, 16), ['Sonnencreme']],
            'Regen, kühl' => [$w(10, 6, 4.5), ['Mütze', 'Matschhose', 'Gummistiefel']],
            'Schnee bei 1 Grad: keine Gummistiefel' => [$w(1, -3, 3, true), ['Schneeanzug', 'Mütze', 'Handschuhe', 'Matschhose']],
            'genau auf der Grenze zählt nicht' => [$w(22, 8), ['leichte Jacke']],
            'kein Wetter: keine Tipps' => [['da' => false], []],
        ];
    }

    #[DataProvider('anziehFaelle')]
    public function testAnziehRegeln(array $wetter, array $erwartet): void
    {
        $regeln = [
            ['text' => 'Schneeanzug', 'schnee' => true],
            ['text' => 'Mütze', 'min_unter' => 8],
            ['text' => 'Handschuhe', 'min_unter' => 5],
            ['text' => 'Matschhose', 'regen_ab' => 1],
            ['text' => 'Gummistiefel', 'regen_ab' => 1, 'max_ueber' => 4],
            ['text' => 'leichte Jacke', 'max_ueber' => 14, 'max_unter' => 23],
            ['text' => 'Sonnencreme', 'max_ueber' => 22],
            ['text' => ''],
        ];
        $this->assertSame($erwartet, anziehen_liste($regeln, $wetter));
    }

    public static function anzeigeTagFaelle(): array
    {
        return [
            'vormittags heute' => ['2026-12-01 08:00', [], '2026-12-01', 'heute'],
            'abends schon morgen' => ['2026-12-01 19:00', [], '2026-12-02', 'morgen'],
            'erzwungen heute' => ['2026-12-01 20:00', ['tag' => 'heute'], '2026-12-01', 'heute'],
            'Datum' => ['2026-12-01 08:00', ['datum' => '2026-12-24'], '2026-12-24', 'datum'],
            'blättern vor' => ['2026-12-01 08:00', ['plus' => '3'], '2026-12-04', 'datum'],
            'blättern zurück' => ['2026-12-01 08:00', ['plus' => '-1'], '2026-11-30', 'datum'],
            'blättern auf morgen' => ['2026-12-01 08:00', ['plus' => '1'], '2026-12-02', 'morgen'],
            'höchstens 14 Tage' => ['2026-12-01 08:00', ['plus' => '99'], '2026-12-15', 'datum'],
            'Unsinn im Datum wird ignoriert' => ['2026-12-01 08:00', ['datum' => '24.12.'], '2026-12-01', 'heute'],
        ];
    }

    #[DataProvider('anzeigeTagFaelle')]
    public function testAnzeigeTag(string $jetzt, array $parameter, string $tag, string $modus): void
    {
        [$t, $m] = anzeige_tag(test_config(), test_tag($jetzt), $parameter);
        $this->assertSame([$tag, $modus], [$t->format('Y-m-d'), $m]);
    }

    public static function ipFaelle(): array
    {
        $heimnetze = ['192.168.0.0/16', '10.0.0.0/8', '172.16.0.0/12', '127.0.0.1'];
        return [
            'FRITZ!Box-Heimnetz' => ['192.168.178.60', $heimnetze, true],
            'Docker-Netz' => ['172.18.0.1', $heimnetze, true],
            'IPv4 in IPv6-Schreibweise' => ['::ffff:192.168.178.60', $heimnetze, true],
            'Internet-Adresse' => ['203.0.113.7', $heimnetze, false],
            'knapp außerhalb von 172.16/12' => ['172.32.0.1', $heimnetze, false],
            'einzelne Adresse passt' => ['192.168.178.60', ['192.168.178.60'], true],
            'einzelne Adresse, Nachbar nicht' => ['192.168.178.61', ['192.168.178.60'], false],
            'IPv6 gegen IPv4-Liste' => ['2001:db8::1', $heimnetze, false],
            'leere Adresse' => ['', $heimnetze, false],
            'Unsinn' => ['kein-ip', $heimnetze, false],
        ];
    }

    #[DataProvider('ipFaelle')]
    public function testIpFreigabe(string $ip, array $liste, bool $erwartet): void
    {
        $this->assertSame($erwartet, ip_erlaubt($ip, $liste));
    }
}
