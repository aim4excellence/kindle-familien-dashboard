<?php
declare(strict_types=1);

// Schreibt ein GD-Bild als echtes 8-Bit-Graustufen-PNG (Farbtyp 0) mit
// 16 Graustufen. Das verstehen der Kindle-Browser und "eips" von kindle-dash
// zuverlässig; ein Paletten-PNG von GD dagegen nicht immer.
function png_graustufen(GdImage $bild): string
{
    $b = imagesx($bild);
    $h = imagesy($bild);
    // Nachschlagetabelle: Grauwert 0..255 → nächste der 16 Stufen (Vielfache von 17)
    $stufe = [];
    for ($g = 0; $g < 256; $g++) {
        $stufe[$g] = chr((int) round($g / 17) * 17);
    }
    $roh = '';
    for ($y = 0; $y < $h; $y++) {
        $zeile = "\0";   // Filtertyp "keiner"
        for ($x = 0; $x < $b; $x++) {
            $c = imagecolorat($bild, $x, $y);
            $grau = (int) ((($c >> 16) & 0xFF) * 0.299 + (($c >> 8) & 0xFF) * 0.587 + ($c & 0xFF) * 0.114);
            $zeile .= $stufe[$grau];
        }
        $roh .= $zeile;
    }
    $chunk = fn(string $typ, string $daten) => pack('N', strlen($daten)) . $typ . $daten
        . pack('N', crc32($typ . $daten));
    return "\x89PNG\r\n\x1a\n"
        . $chunk('IHDR', pack('NNCCCCC', $b, $h, 8, 0, 0, 0, 0))
        . $chunk('IDAT', gzcompress($roh, 9))
        . $chunk('IEND', '');
}
