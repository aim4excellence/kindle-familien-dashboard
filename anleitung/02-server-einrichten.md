# Schritt 2: Server einrichten

**Ziel:** Auf einem dauerhaft laufenden Rechner im Heimnetz läuft der Bild-Generator. Du siehst das Dashboard-Bild im Browser – zunächst mit Beispieldaten.

**Dauer:** ca. 30 Minuten · **Du brauchst:** einen Rechner mit Docker, der immer an ist.

---

## 2.1 Welcher Rechner?

Der Bild-Generator ist klein (ein Webserver mit PHP). Geeignet ist alles, was **Docker** kann und rund um die Uhr läuft:

| Gerät | Docker installieren |
|---|---|
| Raspberry Pi (ab 3) mit Raspberry Pi OS | `curl -fsSL https://get.docker.com \| sh` – Anleitung: <https://docs.docker.com/engine/install/debian/> |
| Synology-NAS | Paketzentrum → „Container Manager“ |
| Mini-PC / alter Laptop mit Linux | <https://docs.docker.com/engine/install/> |
| Rechner mit Home Assistant OS | Nicht direkt – Home Assistant OS erlaubt keine eigenen Docker-Container. Ein zweites Gerät nehmen. |
| Windows- oder Mac-Rechner | Docker Desktop. Geht zum Ausprobieren gut; für den Dauerbetrieb muss der Rechner aber immer laufen. |

Gib dem Server im Router ebenfalls eine **feste Adresse** (wie in Schritt 1.5). Sie heißt hier **SERVER-IP**, z. B. `192.168.178.50`.

## 2.2 Dateien auf den Server bringen

**Variante A – mit git** (auf dem Server im Terminal):

```
git clone https://github.com/locorida/kindle-familien-dashboard.git
cd kindle-familien-dashboard/server
```

**Variante B – ohne git:** Auf GitHub oben rechts „Code“ → „Download ZIP“, entpacken und den Ordner auf den Server kopieren (z. B. über die Dateifreigabe des NAS).

## 2.3 Eigene Einstellungsdateien anlegen

Im Ordner `server` liegen Vorlagen mit der Endung `.beispiel`. Kopiere sie – **die Kopien sind deine**, die Vorlagen bleiben unverändert:

```
cp config.beispiel.php config.php
cp erinnerungen.beispiel.txt erinnerungen.txt
```

*Warum Kopien?* `config.php` wird später Geheimnisse enthalten (Kalender-Adresse, Zugangsschlüssel). Sie ist so eingestellt, dass git sie nie hochlädt (`.gitignore`).

> **Wichtig:** Beide Dateien müssen existieren, **bevor** du den Container startest. Fehlen sie, legt Docker stattdessen leere Ordner mit diesem Namen an – dann diese Ordner löschen und die Dateien kopieren.

## 2.4 Starten

Im Ordner `server`:

```
docker compose pull
docker compose up -d
```

`pull` lädt das **fertige Programm** von GitHub (es gibt es für normale PCs, NAS und Raspberry Pi). `-d` heißt: läuft im Hintergrund weiter, auch nach einem Neustart des Servers.

*Lieber selbst bauen?* Statt der beiden Zeilen `docker compose up -d --build` – dann baut Docker das Programm aus den Dateien in diesem Ordner. Das dauert beim ersten Mal einige Minuten.

## 2.5 Im Browser prüfen

Auf einem Rechner im Heimnetz den Browser öffnen:

| Adresse | Zeigt |
|---|---|
| `http://SERVER-IP:8080/` | Startseite mit Links |
| `http://SERVER-IP:8080/dashboard.php` | **Das Bild, wie es der Kindle bekommt** |
| `http://SERVER-IP:8080/dashboard.php?debug` | Alle Daten als Text – ideal zur Fehlersuche |
| `http://SERVER-IP:8080/dashboard.php?datum=2026-12-24` | Ein bestimmter Tag |

✅ **Geklappt, wenn** ein schwarz-weißes Bild mit Datum, Beispielwetter, Beispielterminen („Kinderturnen“, „Wochenmarkt“ …) und Musterstadt in der Fußzeile erscheint.

Selbsttest des Kalender-Moduls (optional):

```
docker exec kindle-dashboard php /app/test/ical-test.php
```

Endet mit „Alle Tests bestanden.“

## Nützliche Befehle

| Befehl (im Ordner `server`) | Wirkung |
|---|---|
| `docker compose logs -f` | Meldungen des Servers ansehen (Ende mit Strg+C) |
| `docker compose restart` | Neu starten |
| `docker compose pull && docker compose up -d` | Auf die neueste Version aktualisieren |
| `docker compose up -d --build` | Selbst gebaute Fassung nach einer Änderung neu bauen |
| `docker compose down` | Anhalten und entfernen (deine Einstellungen bleiben) |
| `docker exec kindle-dashboard php -l /app/config.php` | Prüft `config.php` auf Tippfehler |

---

**Weiter:** [Schritt 3 – Kindle verbinden](03-kindle-verbinden.md)
