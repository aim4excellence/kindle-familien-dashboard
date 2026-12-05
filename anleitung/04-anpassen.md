# Schritt 4: Eigene Daten eintragen

**Ziel:** Statt der Beispieldaten erscheinen dein Kalender, dein Wetter und deine Erinnerungen.

Alle Einstellungen stehen in **`server/config.php`** (auf dem Server). Jede Einstellung ist dort direkt erklärt. Änderungen wirken beim nächsten Abruf – ein Neustart ist nicht nötig. Kalender und Wetter werden bis zu 15 Minuten zwischengespeichert.

**Nach jeder Änderung prüfen**, ob die Datei noch fehlerfrei ist:

```
docker exec kindle-dashboard php -l /app/config.php
```

„No syntax errors detected“ = alles gut. Sonst nennt die Meldung die Zeile – meist fehlt ein Komma oder ein Hochkomma.

---

## Kalender

1. Die **geheime iCal-Adresse** deines Kalenders besorgen:
   - **Google Kalender** (im Browser am Rechner): Zahnrad → Einstellungen → links unter „Einstellungen für meine Kalender“ den Kalender anklicken → „Kalender integrieren“ → **„Privatadresse im iCal-Format“** kopieren.
   - **Apple iCloud:** in der Kalender-App den Kalender freigeben → „Öffentlicher Kalender“ → Link kopieren, `webcal://` vorne durch `https://` ersetzen. *Achtung:* Wer den Link kennt, kann den Kalender lesen.
   - **Outlook.com:** Einstellungen → Kalender → Freigegebene Kalender → „Kalender veröffentlichen“ → ICS-Link.
2. In `config.php` unter `'kalender'` den Platzhalter ersetzen:

   ```php
   'kalender' => [
       'https://calendar.google.com/calendar/ical/.../basic.ics',
   ],
   ```

   Mehrere Kalender (z. B. Familie und Müllabfuhr) einfach untereinander, jeweils mit Komma am Ende.

> 🔒 **Diese Adresse ist ein Schlüssel zu allen Terminen.** Nicht in Chats, Screenshots oder auf GitHub. Bei Verdacht in Google auf „Zurücksetzen“ klicken – dann gilt eine neue Adresse.

Sobald ein eigener Kalender eingetragen ist, verschwinden die Beispieltermine.

## Wetter (mit Home Assistant)

Das Wetter kommt aus **Home Assistant** – damit zeigen Dashboard, Sprachassistent und Home-Assistant-App dieselbe Vorhersage.

1. In Home Assistant ein Zugriffstoken anlegen: unten links auf deinen Namen → Reiter **„Sicherheit“** → ganz unten **„Langlebige Zugriffstoken“** → „Token erstellen“, Name z. B. „Kindle-Dashboard“. Das Token wird nur einmal angezeigt – sofort kopieren.
2. In `config.php` eintragen:

   ```php
   'ha_url'   => 'http://192.168.178.50:8123',
   'ha_token' => 'eyJhbGciOi...',
   ```

   `ha_url` ist die Adresse, unter der du Home Assistant im Browser öffnest.
3. `'ha_wetter'` passt meistens schon (`weather.forecast_home` ist bei jeder neuen Installation dabei). Andere Wetter-Entitäten findest du unter Einstellungen → Geräte & Dienste → Entitäten, Suche „weather.“.

**Unwetterwarnungen (Deutschland):** In Home Assistant die Integration **„Deutscher Wetterdienst (DWD) Wetterwarnungen“** für deinen Ort hinzufügen. Sie legt zwei Sensoren an (aktuelle Warnstufe, Vorwarnstufe). Deren Namen in `'ha_warnungen'` eintragen. Gilt eine Warnung, erscheint unten ein schwarzer Balken „⚠ Warnung vor Frost“.

**Ohne Home Assistant:** Mit `'beispieldaten' => true` zeigt das Dashboard erfundenes Wetter, mit `false` bleibt der Bereich leer.

### Woher das Wetter kommt – und welche Alternativen es gibt

Das Dashboard fragt **nicht selbst** einen Wetterdienst ab, sondern **Home Assistant**. Home Assistant ist hier nur der Vermittler; welcher Wetterdienst dahinter steckt, entscheidest du dort. Bei einer neuen Installation ist das **Met.no** (norwegischer Wetterdienst, kostenlos).

**Weg 1 – anderer Anbieter in Home Assistant (ohne Programmieren).** Home Assistant bringt Integrationen für viele Wetterdienste mit, z. B. Open-Meteo, OpenWeatherMap, AccuWeather, Pirate Weather oder Tomorrow.io. Manche sind kostenlos ohne Anmeldung, andere brauchen einen kostenlosen oder kostenpflichtigen API-Schlüssel des Anbieters. Vorgehen: in Home Assistant unter Einstellungen → Geräte & Dienste → „Integration hinzufügen“ den Dienst einrichten, dann dessen `weather.…`-Entität in `config.php` bei `'ha_wetter'` eintragen. Mehr ist nicht nötig, solange die Integration eine Tages- und Stundenvorhersage liefert.

**Weg 2 – Wetterdienst direkt abfragen (ohne Home Assistant, mit Programmieren).** Dafür muss `server/lib/wetter.php` um eine zweite Quelle erweitert werden. Geeignete Angebote:

| Anbieter | Kosten | Schlüssel nötig? |
|---|---|---|
| Open-Meteo (open-meteo.com) | kostenlos für private Nutzung | nein |
| Bright Sky (brightsky.dev) – Daten des Deutschen Wetterdienstes | kostenlos | nein |
| OpenWeatherMap, WeatherAPI.com, Tomorrow.io, Pirate Weather | kostenloses Kontingent, darüber kostenpflichtig | ja |

Die Bedingungen ändern sich gelegentlich – vor der Wahl auf der Seite des Anbieters nachlesen. Einen API-Schlüssel behandelst du wie das Home-Assistant-Token: nur in `config.php`, nie ins Repository. Diese Erweiterung ist eine gute Aufgabe für einen KI-Assistenten; was die neue Quelle liefern muss, steht in `AGENTS.md` unter „Wetter aus einer anderen Quelle“.

## Erinnerungen

Datei **`server/erinnerungen.txt`**, eine Erinnerung pro Zeile:

```
Di: Sportbeutel mitnehmen
Mo-Fr: Brotdosen einpacken
Mo,Mi: Klavier üben
2026-12-24: Heiligabend – Oma kommt um 15 Uhr
24.12.: Frohe Weihnachten!
```

Höchstens zwei Balken passen aufs Bild (`'max_erinnerungen'`). Ein Eintrag mit Datum ersetzt an diesem Tag die Wochentagseinträge.

## Anzieh-Tipps

In `config.php` unter `'anziehen'`. Jede Zeile ist eine Regel: Text plus Bedingung. Beispiel „Mütze, wenn es nachts unter 8 Grad wird“:

```php
['text' => 'Mütze', 'min_unter' => 8],
```

Mögliche Bedingungen stehen direkt über der Liste. Mehrere Bedingungen in einer Zeile müssen **alle** zutreffen.

## Tasten mit Home Assistant

Nach dem Wecken per Ein-/Ausschalter kann der Kindle eine Minute lang schalten. Unter `'aktionen'` gehört jede Aktion zu einer Taste:

| `'taste'` | Taste am Kindle 4 |
|---|---|
| `links_oben` / `links_unten` | Blättertasten am linken Rand |
| `rechts_oben` / `rechts_unten` | Blättertasten am rechten Rand |
| `zurueck` | Zurück-Taste |
| `home` | Home-Taste |

Beispiel – Rollo hoch:

```php
'rollo_hoch' => ['taste' => 'links_oben', 'kurz' => 'Rollo hoch', 'text' => 'Rollo fährt hoch',
    'dienst' => 'cover/open_cover', 'daten' => ['entity_id' => 'cover.wohnzimmer_rollo']],
```

- `'kurz'` steht als Schild neben der Taste, `'text'` erscheint als Bestätigung.
- `'dienst'` und `'daten'`: Was Home Assistant tun soll. Ausprobieren kannst du das vorher in Home Assistant unter **Entwicklerwerkzeuge → Aktionen**. Der Dienst `cover.open_cover` wird hier als `cover/open_cover` geschrieben.
- Für eine ganze Abfolge („Gute Nacht“: Lichter aus, Rollos runter) in Home Assistant ein **Skript** anlegen und hier `script/turn_on` mit dessen Namen eintragen.
- Keine Tasten gewünscht: `'aktionen' => [],`

Das Token aus dem Wetter-Abschnitt wird dafür mitbenutzt.

## Takt und Nachtruhe

Auf dem **Kindle** in `dashboard/local/env.sh` (siehe [Schritt 3.3](03-kindle-verbinden.md#33-server-adresse-eintragen)): `REFRESH_SCHEDULE`, `NIGHT_START`, `NIGHT_END`. Danach per SSH `sh /mnt/us/dashboard/restart.sh`.

Ab wann der Server schon „Morgen“ zeigt, steht in `config.php` unter `'morgen_ab_stunde'` (Standard 19 Uhr).

## Aussehen

Das Bild entsteht in `server/lib/zeichnen.php` (Schriftgrößen, Abstände, Reihenfolge). Das ist Programmcode – hier hilft am besten ein KI-Assistent: „Mach die Termine größer“ oder „Zeig das Wetter für morgen zusätzlich an“. Im Browser unter `http://SERVER-IP:8080/dashboard.php` siehst du das Ergebnis sofort, nachdem du den Container mit `docker compose up -d --build` neu gebaut hast.

---

**Weiter:** [Schritt 5 – Sicherheit](05-sicherheit.md)
