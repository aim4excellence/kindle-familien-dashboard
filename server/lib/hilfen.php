<?php
declare(strict_types=1);

const WOCHENTAGE = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
const MONATE = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli',
    'August', 'September', 'Oktober', 'November', 'Dezember'];

// "Dienstag, 1. Dezember"
function datum_deutsch(DateTimeInterface $d): string
{
    return WOCHENTAGE[(int) $d->format('w')] . ', ' . (int) $d->format('j') . '. ' . MONATE[(int) $d->format('n')];
}

// Text sicher als UTF-8 lesen: BOM entfernen, Windows-Zeichensatz umwandeln.
function als_utf8(string $text): string
{
    if (str_starts_with($text, "\xEF\xBB\xBF")) {
        $text = substr($text, 3);
    }
    if (!mb_check_encoding($text, 'UTF-8')) {
        $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }
    return $text;
}

// Welcher Tag wird gezeigt? ?datum=JJJJ-MM-TT > ?tag=heute|morgen > Uhrzeit.
function anzeige_tag(array $config, DateTimeImmutable $jetzt, array $parameter): array
{
    $heute = $jetzt->setTime(0, 0);
    if (!empty($parameter['datum']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $parameter['datum'])) {
        $tag = new DateTimeImmutable($parameter['datum'] . ' 00:00', $jetzt->getTimezone());
        $diff = (int) $heute->diff($tag)->format('%r%a');
        return [$tag, $diff === 1 ? 'morgen' : ($diff === 0 ? 'heute' : 'datum')];
    }
    $wahl = strtolower((string) ($parameter['tag'] ?? ''));
    if ($wahl !== 'heute' && $wahl !== 'morgen') {
        $wahl = ((int) $jetzt->format('G') >= (int) $config['morgen_ab_stunde']) ? 'morgen' : 'heute';
    }
    $tag = $wahl === 'morgen' ? $heute->modify('+1 day') : $heute;

    // ?plus=N: N Tage weiter (oder zurück) als der normale Anzeige-Tag –
    // zum Blättern mit dem Steuerkreuz am Kindle.
    $plus = max(-14, min(14, (int) ($parameter['plus'] ?? 0)));
    if ($plus !== 0) {
        $tag = $tag->modify(sprintf('%+d day', $plus));
        $diff = (int) $heute->diff($tag)->format('%r%a');
        $wahl = $diff === 0 ? 'heute' : ($diff === 1 ? 'morgen' : 'datum');
    }
    return [$tag, $wahl];
}

// Kurzer Hinweis über dem Tagesnamen beim Blättern: "in 3 Tagen", "gestern" …
function abstand_text(DateTimeImmutable $heute, DateTimeImmutable $tag): string
{
    $diff = (int) $heute->setTime(0, 0)->diff($tag)->format('%r%a');
    return match (true) {
        $diff === -1 => 'gestern',
        $diff < -1 => 'vor ' . -$diff . ' Tagen',
        default => 'in ' . $diff . ' Tagen',
    };
}
