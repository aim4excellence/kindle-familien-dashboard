<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Zeichnet echte Bilder und prüft das PNG-Format, das der Kindle braucht.
// Die Bilder landen in build/ – in der CI als Download am Testlauf.
final class BildTest extends TestCase
{
    private static function daten(array $ueberschreiben = []): array
    {
        $config = test_config([
            'beispieldaten' => true,
            'kalender' => [dirname(__DIR__) . '/test/test.ics'],
            'aktionen' => [
                'a' => ['taste' => 'links_oben', 'kurz' => 'Rollo hoch'],
                'b' => ['taste' => 'rechts_unten', 'kurz' => 'Rollo runter'],
                'c' => ['taste' => 'zurueck', 'kurz' => 'Lampen aus'],
                'd' => ['taste' => 'home', 'kurz' => 'Gute Nacht'],
            ],
        ]);
        $jetzt = test_tag('2026-12-01 07:15');
        $tag = test_tag('2026-12-01');
        $wetter = wetter_laden($config, $tag->modify('+1 day'));
        return array_replace([
            'config' => $config,
            'jetzt' => $jetzt,
            'tag' => $tag,
            'modus' => 'heute',
            'wetter' => $wetter,
            'kalender' => kalender_laden($config, $tag),
            'anziehen' => ['Mütze', 'Schal', 'Handschuhe', 'Winterstiefel'],
            'erinnerungen' => ['Sportbeutel mitnehmen'],
            'warnungen' => [],
            'meldung' => '',
            'offline_seit' => null,
            'tasten' => false,
        ], $ueberschreiben);
    }

    public static function faelle(): array
    {
        return [
            'normal' => [[]],
            'tasten' => [['tasten' => true]],
            'voll' => [[
                'erinnerungen' => [str_repeat('Eine sehr lange Erinnerung, die umbrechen muss ', 4)],
                'warnungen' => ['Warnung vor Frost', 'Warnung vor Glätte'],
                'meldung' => 'Alle Lampen aus',
                'offline_seit' => 1764566100,
            ]],
            'leer' => [[
                'kalender' => ['termine' => [], 'quellen' => [], 'kein_kalender' => true, 'nicht_erreichbar' => false],
                'wetter' => ['da' => false, 'ausserhalb' => false],
                'erinnerungen' => [],
            ]],
            'morgen' => [['modus' => 'morgen']],
            'blaettern' => [['modus' => 'datum', 'tag' => test_tag('2026-12-08')]],
        ];
    }

    #[DataProvider('faelle')]
    public function testBildIstEinKindleTauglichesPng(array $aenderungen): void
    {
        $png = png_graustufen(dashboard_zeichnen(self::daten($aenderungen)));

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($png, 0, 8));
        $ihdr = unpack('Nbreite/Nhoehe/Cbittiefe/Cfarbtyp', substr($png, 16, 10));
        $this->assertSame(['breite' => 600, 'hoehe' => 800, 'bittiefe' => 8, 'farbtyp' => 0], $ihdr,
            '8-Bit-Graustufen ohne Palette – nur das zeigt der Kindle zuverlässig an');

        $bild = imagecreatefromstring($png);
        $this->assertInstanceOf(GdImage::class, $bild, 'GD kann das eigene PNG wieder lesen');
        $this->assertGreaterThan(5000, strlen($png), 'Bild ist nicht leer');

        $ordner = dirname(__DIR__) . '/build';
        @mkdir($ordner, 0775, true);
        file_put_contents($ordner . '/bild-' . $this->dataName() . '.png', $png);
    }

    public function testFehlerbild(): void
    {
        $png = png_graustufen(fehlerbild('12:00'));
        $this->assertSame([600, 800], array_values(array_slice(unpack('N2', substr($png, 16, 8)), 0, 2)));
    }

    public function testNurSechzehnGraustufen(): void
    {
        $bild = imagecreatefromstring(png_graustufen(dashboard_zeichnen(self::daten())));
        $stufen = [];
        for ($y = 0; $y < 800; $y += 7) {
            for ($x = 0; $x < 600; $x += 7) {
                $farbe = imagecolorat($bild, $x, $y);
                $stufen[imageistruecolor($bild) ? $farbe & 0xFF : imagecolorsforindex($bild, $farbe)['blue']] = true;
            }
        }
        foreach (array_keys($stufen) as $g) {
            $this->assertSame(0, $g % 17, "Grauwert $g ist keine der 16 E-Ink-Stufen");
        }
    }
}
