<?php
/*
 * ============================================================
 *  Kindle-Dashboard – Einstellungen
 * ============================================================
 *  So geht's: Diese Datei kopieren und die Kopie "config.php" nennen.
 *  Nur in config.php eintragen – sie enthält Geheimnisse
 *  (Kalender-Adresse, Home-Assistant-Token) und gehört nie ins Internet.
 *
 *  Änderungen wirken beim nächsten Abruf des Bildes – ohne Neustart.
 *  (Kalender- und Wetterdaten bleiben bis zu 15 Minuten zwischengespeichert.)
 *
 *  Achtung Schreibweise: Texte stehen in 'Hochkommas', jede Zeile in einer
 *  Liste endet mit einem Komma. Nach dem Ändern prüfen (zeigt "No syntax errors"):
 *    docker exec kindle-dashboard php -l /app/config.php
 * ============================================================
 */

return [

    // ---------- Beispieldaten ----------

    // true = solange kein eigener Kalender bzw. kein Home Assistant eingetragen ist,
    // zeigt das Dashboard erfundene Termine und erfundenes Wetter. So sieht man sofort,
    // ob alles läuft. Sobald eigene Daten eingetragen sind, werden diese genutzt.
    // false = ohne eigene Daten bleiben die Bereiche leer.
    'beispieldaten' => true,


    // ---------- Ort ----------

    // Steht unten links in der Fußzeile.
    'ort_name' => 'Musterstadt',

    // Zeitzone für Uhrzeiten, Kalender und den Wechsel auf "Morgen".
    'zeitzone' => 'Europe/Berlin',


    // ---------- Zugriff ----------

    // Nur Geräte aus diesen Netzen bekommen ein Bild, alle anderen "403 Zugriff verweigert".
    // Der Startwert erlaubt alle üblichen Heimnetze. Wer es enger möchte, trägt nur
    // die Adresse des Kindle und des eigenen Rechners ein, z. B. '192.168.178.60'.
    'erlaubte_ips' => [
        '192.168.0.0/16',
        '10.0.0.0/8',
        '172.16.0.0/12',
        '127.0.0.1',
    ],


    // ---------- Kalender ----------

    // Eine oder mehrere iCal-Adressen.
    // Google: Kalender im Browser öffnen → Zahnrad → Einstellungen → links den
    //   Kalender anklicken → "Kalender integrieren" → "Privatadresse im iCal-Format".
    // Apple iCloud: Kalender freigeben → "Öffentlicher Kalender" → Link kopieren
    //   (beginnt mit webcal:// – das durch https:// ersetzen).
    // Outlook.com: Einstellungen → Kalender → Freigegebene Kalender → "Kalender veröffentlichen" → ICS-Link.
    //
    // GEHEIM halten – wer die Adresse kennt, sieht alle Termine.
    // Solange hier nichts eingetragen ist, gelten die Beispieltermine (siehe 'beispieldaten').
    'kalender' => [
        'HIER_DIE_GEHEIME_ICAL_ADRESSE_EINTRAGEN',
        // 'https://calendar.google.com/calendar/ical/.../basic.ics',  // zweiter Kalender
    ],


    // ---------- Wetter und Unwetterwarnungen (über Home Assistant) ----------

    // Adresse von Home Assistant, so wie der Server sie erreicht, z. B. 'http://192.168.178.50:8123'.
    // Leer lassen, wenn es kein Home Assistant gibt – dann gilt das Beispielwetter
    // (siehe 'beispieldaten') oder der Wetterbereich bleibt leer.
    'ha_url' => '',

    // Langlebiges Zugriffstoken: Home Assistant → unten links auf den eigenen Namen →
    // Reiter "Sicherheit" → ganz unten "Langlebige Zugriffstoken" → "Token erstellen".
    // GEHEIM halten.
    'ha_token' => '',

    // Die Wetter-Entität (Standard bei einer neuen Home-Assistant-Installation).
    'ha_wetter' => 'weather.forecast_home',

    // Optional: Sensoren der Integration "Deutscher Wetterdienst (DWD) Wetterwarnungen".
    // Die Namen stehen in Home Assistant unter Einstellungen → Geräte & Dienste → Entitäten.
    'ha_warnungen' => [
        // 'sensor.musterstadt_aktuelle_warnstufe',
        // 'sensor.musterstadt_vorwarnstufe',
    ],


    // ---------- Anzeige ----------

    // Ab dieser Stunde wird schon der nächste Tag gezeigt ("Vorschau · Morgen").
    'morgen_ab_stunde' => 19,

    // Höchstens so viele Termine; der Rest erscheint als "+ N weitere".
    'max_termine' => 9,

    // Höchstens so viele Erinnerungen und Warnungen (schwarze Balken unten).
    'max_erinnerungen' => 2,

    // Regenhinweis: erste Stunde zwischen 'von' und 'bis' Uhr, in der mindestens
    // 'schwelle' Millimeter Niederschlag angesagt sind ("Regen ab 15 Uhr").
    'regen_hinweis' => [
        'schwelle' => 0.3,
        'von'      => 6,
        'bis'      => 21,
    ],

    // Wie oft sich die HTML-Seite (dashboard.php?html) im Kindle-Browser neu lädt.
    'html_neuladen_minuten' => 15,

    // Wie lange Kalender und Wetter zwischengespeichert werden.
    // Ist das Netz weg, werden die letzten Daten weiter gezeigt.
    'cache_minuten' => 15,


    // ---------- Anziehen ----------
    //
    // Jede Regel: 'text' plus eine oder mehrere Bedingungen. Eine Regel gilt,
    // wenn ALLE ihre Bedingungen zutreffen.
    //
    //   'min_unter' => 8     Tiefsttemperatur unter 8 °C
    //   'max_unter' => 23    Höchsttemperatur unter 23 °C
    //   'max_ueber' => 22    Höchsttemperatur über 22 °C
    //   'regen_ab'  => 1     mindestens 1 mm Niederschlag tagsüber
    //   'schnee'    => true  Schnee ist tagsüber angesagt
    //
    // Die Reihenfolge hier ist die Reihenfolge auf dem Display.
    'anziehen' => [
        ['text' => 'Schneeanzug',      'schnee'    => true],
        ['text' => 'Mütze',            'min_unter' => 8],
        ['text' => 'Schal',            'min_unter' => 5],
        ['text' => 'Handschuhe',       'min_unter' => 5],
        ['text' => 'Winterstiefel',    'min_unter' => 3],
        ['text' => 'Matschhose',       'regen_ab'  => 1],
        ['text' => 'Gummistiefel',     'regen_ab'  => 1, 'max_ueber' => 4],
        ['text' => 'leichte Jacke',    'max_ueber' => 14, 'max_unter' => 23],
        ['text' => 'Sonnenhut',        'max_ueber' => 22],
        ['text' => 'Sonnencreme',      'max_ueber' => 22],
    ],


    // ---------- Tasten am Kindle → Home Assistant (optional) ----------
    //
    // Wird der Kindle mit dem Ein-/Ausschalter geweckt, kann man eine Minute lang
    // mit den Tasten Dinge schalten. Jede Aktion gehört zu genau einer Taste:
    //   'taste' = links_oben, links_unten, rechts_oben, rechts_unten, zurueck oder home
    //   'kurz'  = Beschriftung neben der Taste
    //   'text'  = Bestätigung, die nach dem Drücken erscheint
    //   'dienst' und 'daten' = der Home-Assistant-Dienst und seine Angaben.
    //     Ausprobieren lässt sich das in Home Assistant unter
    //     Entwicklerwerkzeuge → Aktionen; die Entitäts-Namen stehen unter
    //     Einstellungen → Geräte & Dienste → Entitäten.
    //
    // Ohne Home Assistant: die Liste einfach leer lassen ('aktionen' => [],).
    'aktionen' => [
        'rollo_hoch' => ['taste' => 'links_oben', 'kurz' => 'Rollo hoch', 'text' => 'Rollo fährt hoch',
            'dienst' => 'cover/open_cover', 'daten' => ['entity_id' => 'cover.wohnzimmer_rollo']],
        'rollo_runter' => ['taste' => 'links_unten', 'kurz' => 'Rollo runter', 'text' => 'Rollo fährt runter',
            'dienst' => 'cover/close_cover', 'daten' => ['entity_id' => 'cover.wohnzimmer_rollo']],
        'lampen_aus' => ['taste' => 'zurueck', 'kurz' => 'Lampen aus', 'text' => 'Alle Lampen aus',
            'dienst' => 'light/turn_off', 'daten' => ['entity_id' => 'all']],
        'gute_nacht' => ['taste' => 'home', 'kurz' => 'Gute Nacht', 'text' => 'Gute Nacht!',
            'dienst' => 'script/turn_on', 'daten' => ['entity_id' => 'script.gute_nacht']],
    ],

];
