# Fehlersuche und häufige Fragen

**Erste Regel:** Erst den Server prüfen, dann den Kindle. Zeigt der Browser unter `http://SERVER-IP:8080/dashboard.php` ein gutes Bild, liegt das Problem beim Kindle oder im WLAN.

---

## Server

| Problem | Ursache und Lösung |
|---|---|
| Browser: „Seite nicht erreichbar“ | Container läuft nicht: im Ordner `server` `docker compose ps` – steht dort nicht „running“, `docker compose logs` lesen. Falsche Adresse oder Port? |
| „403 Zugriff verweigert“ | Der Server läuft, aber deine Adresse steht nicht in `'erlaubte_ips'` (`config.php`). Adresse ergänzen. |
| Bild „Kleine Pause“ | Fehler beim Zeichnen. `docker compose logs` zeigt die Ursache, oft ein Tippfehler in `config.php` (`php -l` prüfen, siehe Schritt 4). |
| „Noch kein Kalender eingetragen“ | Kalender-Liste leer und `'beispieldaten' => false`. |
| „Kalender gerade nicht erreichbar“ | iCal-Adresse falsch oder zurückgesetzt. `dashboard.php?debug` zeigt den Fehler (z. B. „HTTP 404“). Die Adresse selbst zeigt die Seite absichtlich nicht. |
| „Wetter gerade nicht verfügbar“ | `ha_url` oder `ha_token` falsch, oder Home Assistant ist aus. `?debug` zeigt den Grund. |
| Termine fehlen oder stehen am falschen Tag | `?debug&datum=JJJJ-MM-TT` aufrufen und vergleichen. Neue Termine erscheinen erst nach bis zu 15 Minuten (Zwischenspeicher) – bei Google manchmal erst nach einigen Stunden, weil Google die iCal-Adresse selbst verzögert aktualisiert. |
| `config.php` ist ein Ordner | Container wurde gestartet, bevor die Datei existierte. `docker compose down`, Ordner löschen, Datei kopieren (Schritt 2.3), neu starten. |

## Kindle

| Problem | Ursache und Lösung |
|---|---|
| SSH: „Connection timed out“ | Der Kindle schläft. Ein-/Ausschalter kurz drücken, dann innerhalb einer Minute verbinden. |
| SSH: „no matching host key type“ | Die Zusatzoptionen `-o HostKeyAlgorithms=+ssh-rsa -o PubkeyAcceptedAlgorithms=+ssh-rsa` fehlen. |
| SSH fragt nach einem Passwort | Schlüssel liegt nicht richtig: Datei muss genau `usbnet/etc/authorized_keys` heißen (ohne `.pub`, ohne `.txt`). |
| Bild ändert sich nicht | Auf dem Kindle das Protokoll lesen (siehe unten). „Couldn't connect to Wi-Fi“ = WLAN; „fetch-dashboard returned …“ = Server nicht erreichbar oder falsche `SERVER_IP` in `env.sh`. Bei einem Fehler bleibt absichtlich das alte Bild stehen. |
| Nach Neustart kein Dashboard | Autostart fehlt (Schritt 3.5) oder Datei `KEIN_AUTOSTART` liegt noch im Ordner `dashboard`. Es dauert nach dem Hochfahren 90 Sekunden. |
| Skript startet nicht, Meldung mit `\r` | Datei mit Windows-Zeilenenden gespeichert. Im Editor auf „Unix (LF)“ umstellen und neu speichern. |
| Bild zeigt Schlieren / Reste | Normal bei E-Ink. `FULL_DISPLAY_REFRESH_RATE` in `env.sh` kleiner stellen (1 = jedes Mal voll neu zeichnen, blitzt kurz schwarz). |
| Zeilen im Protokoll doppelt | Zwei Schleifen laufen. `sh /mnt/us/dashboard/restart.sh` beendet alle und startet genau eine. Prüfen mit `ps \| grep "[d]ash.sh"` – es darf nur eine Zeile erscheinen. |

## Protokoll auf dem Kindle lesen

Per SSH (Kindle vorher wecken):

```
tail -n 30 /mnt/us/dashboard/logs/dash.log
```

Oder per USB: Datei `dashboard/logs/dash.log` auf dem Kindle-Laufwerk öffnen.

## Akkustand ablesen

Der Kindle schreibt bei jedem Aufwachen eine Zeile wie `Battery level: 84%.` ins Protokoll:

```
grep "Battery level" /mnt/us/dashboard/logs/dash.log | tail -n 24
```

Aktuell: `gasgauge-info -c`. Aus zwei Werten im Abstand einiger Tage lässt sich die Laufzeit hochrechnen.

**Gemessen** (Kindle 4, Originalakku, ein Bild pro Stunde von 6 bis 21 Uhr, Nachtruhe): rund **3 % pro Tag** → etwa **4–5 Wochen** pro Ladung. Die Uhrzeiten im Protokoll stehen in UTC (Winter: eine Stunde früher als die Uhr an der Wand, Sommer: zwei).

---

## Häufige Fragen

**Geht das auch mit einem anderen Kindle?**
Grundsätzlich ja – kindle-dash läuft auf mehreren Modellen. Jailbreak, Tastencodes und Bildgröße unterscheiden sich aber. Getestet ist diese Anleitung nur mit dem Kindle 4 (600 × 800 Pixel). Für andere Modelle sind Anpassungen in `server/lib/zeichnen.php` (Bildgröße) und `kindle/dash.sh` (Tastencodes) nötig.

**Brauche ich Home Assistant?**
Nein. Termine, Erinnerungen und das Gute-Nacht-Bild laufen ohne. Für echtes Wetter, Warnungen und Tasten-Aktionen ja.

**Brauche ich Internet?**
Für Kalender und Wetter ja (der Server holt sie). Fällt das Internet aus, zeigt das Dashboard die letzten bekannten Daten mit dem Hinweis „ohne Netz, Daten von …“.

**Kann ich das Dashboard auch auf dem Tablet oder Handy sehen?**
Im Heimnetz ja: `http://SERVER-IP:8080/dashboard.php?html` – die Seite lädt sich selbst neu.

**Verbraucht der Server viel Strom?**
Der Bild-Generator selbst fast nichts. Ein Raspberry Pi braucht 2–4 Watt, also etwa 20–35 kWh im Jahr. Läuft ohnehin schon ein Server (NAS, Home Assistant), entstehen keine Zusatzkosten.

**Kann ich das Kindle-Original-System zurückbekommen?**
Ja, siehe [Schritt 3.7](03-kindle-verbinden.md#37-zurück-zum-normalen-kindle). Jailbreak und USBNetwork lassen sich mit den mitgelieferten „uninstall“-Dateien wieder entfernen.
