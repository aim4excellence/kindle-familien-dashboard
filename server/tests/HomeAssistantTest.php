<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// Wetter und Tasten-Aktionen – ohne echtes Home Assistant.
final class HomeAssistantTest extends TestCase
{
    private const AKTIONEN = [
        'rollo_hoch' => ['taste' => 'links_oben', 'kurz' => 'Rollo hoch', 'text' => 'Rollo fährt hoch',
            'dienst' => 'cover/open_cover', 'daten' => ['entity_id' => 'cover.test']],
        'kaputt' => ['taste' => 'rechts_oben', 'text' => 'x', 'dienst' => 'cover/open_cover; rm -rf /'],
    ];

    public function testOhneHomeAssistantUndOhneBeispieldatenKeinWetter(): void
    {
        $w = wetter_laden(test_config(), test_tag('2026-12-01'));
        $this->assertFalse($w['da']);
        $this->assertSame('Home Assistant nicht eingerichtet', $w['fehler']);
    }

    public function testBeispielwetterHatAlleFelderDesVertrags(): void
    {
        $config = test_config(['beispieldaten' => true]);
        $morgen = (new DateTimeImmutable('tomorrow', new DateTimeZone(TEST_ZEITZONE)));
        $w = wetter_laden($config, $morgen);
        $this->assertTrue($w['da']);
        foreach (['code', 'beschreibung', 'symbol', 'hoch', 'tief', 'regen', 'schnee', 'hinweis', 'stunden'] as $feld) {
            $this->assertArrayHasKey($feld, $w);
        }
        $this->assertContains($w['symbol'], ['sonne', 'teilweise', 'wolke', 'regen', 'schnee', 'gewitter', 'nebel']);
        $this->assertGreaterThanOrEqual($w['tief'], $w['hoch']);
        $this->assertNull($w['jetzt'], 'aktuelle Temperatur nur für heute');
    }

    public function testBeispielwetterLiefertHeuteEineAktuelleTemperatur(): void
    {
        $w = wetter_laden(test_config(['beispieldaten' => true]), new DateTimeImmutable('today', new DateTimeZone(TEST_ZEITZONE)));
        $this->assertIsInt($w['jetzt']);
    }

    public function testBeispielwetterIstJeDatumGleich(): void
    {
        $config = test_config(['beispieldaten' => true]);
        $tag = (new DateTimeImmutable('today', new DateTimeZone(TEST_ZEITZONE)))->modify('+3 days');
        $this->assertSame(wetter_laden($config, $tag)['code'], wetter_laden($config, $tag)['code']);
    }

    public function testTokenAusConfigVorDatei(): void
    {
        $datei = tempnam(sys_get_temp_dir(), 'token');
        file_put_contents($datei, " aus-datei \n");
        $this->assertSame('aus-config', ha_token(test_config(['ha_token' => 'aus-config', 'ha_token_datei' => $datei])));
        $this->assertSame('aus-datei', ha_token(test_config(['ha_token_datei' => $datei])));
        $this->assertSame('', ha_token(test_config()));
        unlink($datei);
    }

    public function testOhneAktionKeineMeldung(): void
    {
        $this->assertSame('', aktion_ausfuehren(test_config(), ''));
    }

    public function testUnbelegteTaste(): void
    {
        $this->assertSame('Diese Taste ist nicht belegt',
            aktion_ausfuehren(test_config(['aktionen' => self::AKTIONEN]), 'home'));
    }

    // Der Kindle schickt die Tastenposition; gefunden wird die Aktion, die diese 'taste' trägt.
    // Ohne Home Assistant endet sie vor dem Netzwerkaufruf – das belegt, dass sie gefunden wurde.
    public function testAktionWirdUeberDieTastenpositionGefunden(): void
    {
        $config = test_config(['aktionen' => self::AKTIONEN]);
        $this->assertSame('Home Assistant ist noch nicht eingerichtet', aktion_ausfuehren($config, 'links_oben'));
        $this->assertSame('Home Assistant ist noch nicht eingerichtet', aktion_ausfuehren($config, 'rollo_hoch'));
    }

    public function testUngueltigerDienstWirdNichtAufgerufen(): void
    {
        $config = test_config(['aktionen' => self::AKTIONEN, 'ha_url' => 'http://127.0.0.1:9', 'ha_token' => 't']);
        $this->assertSame('Falsch eingerichtet: rechts_oben', aktion_ausfuehren($config, 'rechts_oben'));
    }

    public function testNichtErreichbaresHomeAssistantWirdGemeldet(): void
    {
        // Port 9 (discard) ist lokal geschlossen: Verbindung wird sofort abgelehnt.
        $config = test_config(['aktionen' => self::AKTIONEN, 'ha_url' => 'http://127.0.0.1:9', 'ha_token' => 't']);
        $this->assertSame('Hat nicht geklappt: Rollo fährt hoch (HA nicht erreichbar)', aktion_ausfuehren($config, 'links_oben'));
    }
}
