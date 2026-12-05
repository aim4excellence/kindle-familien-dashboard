# Schritt 3: Kindle verbinden

**Ziel:** Der Kindle holt jede Stunde das Bild vom Server, zeigt es an, schläft dazwischen und startet nach einem Neustart von selbst wieder.

**Dauer:** ca. 45 Minuten · **Voraussetzung:** Schritt 1 und 2 sind fertig, du kennst **KINDLE-IP** und **SERVER-IP**.

---

## 3.1 kindle-dash herunterladen

*kindle-dash* ist das kleine Programm auf dem Kindle, das das Bild abholt und den Schlaf steuert. Wir nutzen das Original und ersetzen einige Dateien durch erweiterte Fassungen aus diesem Repository.

1. Auf <https://github.com/pascalw/kindle-dash/releases> die Version **v1.0.0-beta.4** öffnen und `kindle-dash-v1.0.0-beta.4.tgz` herunterladen.
2. Entpacken. Windows 10/11: im Download-Ordner PowerShell öffnen und `tar -xzf kindle-dash-v1.0.0-beta.4.tgz` eingeben (oder 7-Zip nutzen). Mac: Doppelklick.
3. Im entpackten Ordner liegen u. a. `dash.sh`, `start.sh`, `stop.sh`, `xh`, `next-wakeup` und der Ordner `local`.

## 3.2 Auf den Kindle kopieren

1. Kindle per USB anschließen.
2. Im Hauptverzeichnis des Kindle-Laufwerks einen Ordner **`dashboard`** anlegen.
3. **Den Inhalt** des entpackten kindle-dash-Ordners in `dashboard` kopieren.
4. Danach **aus diesem Repository** die Dateien aus dem Ordner `kindle/` darüberkopieren und vorhandene ersetzen:

   | Datei aus `kindle/` | Ziel auf dem Kindle-Laufwerk |
   |---|---|
   | `dash.sh` | `dashboard/dash.sh` |
   | `restart.sh` | `dashboard/restart.sh` |
   | `sleeping.png` | `dashboard/sleeping.png` |
   | `dashboard-autostart` | `dashboard/dashboard-autostart` |
   | `local/env.sh` | `dashboard/local/env.sh` |
   | `local/fetch-dashboard.sh` | `dashboard/local/fetch-dashboard.sh` |

## 3.3 Server-Adresse eintragen

`dashboard/local/env.sh` auf dem Kindle-Laufwerk im Texteditor öffnen und in dieser Zeile die Beispieladresse durch deine **SERVER-IP** ersetzen:

```
export SERVER_IP=${SERVER_IP:-192.168.178.50}
```

Wenn du magst, passt du hier auch Takt und Nachtruhe an (Erklärungen stehen in der Datei).

> **Achtung, Zeilenenden:** Der Kindle ist ein Linux-Gerät. Speichere Dateien mit **Unix-Zeilenenden (LF)**. Der Windows-Editor behält sie bei; bei Notepad++ unten rechts „Unix (LF)“ prüfen. Mit Windows-Zeilenenden (CRLF) startet das Skript nicht.

Kindle auswerfen, Kabel ziehen.

## 3.4 Erster Start (von Hand)

Kindle wecken, dann per SSH verbinden (siehe Schritt 1.6) und eingeben:

```
/mnt/us/dashboard/start.sh
```

*Was passiert:* Die normale Kindle-Oberfläche wird beendet, der Kindle holt das Bild und zeigt es an. Ab jetzt wacht er nach Plan auf (Standard: jede volle Stunde von 6 bis 21 Uhr) und schläft dazwischen. Nachts zeigt er das Gute-Nacht-Bild.

✅ **Geklappt, wenn** nach etwa einer halben Minute das Dashboard auf dem Kindle erscheint.

Die SSH-Verbindung bricht ab, sobald der Kindle einschläft – das ist normal.

## 3.5 Autostart einrichten

Damit das Dashboard nach einem Neustart (z. B. nach leerem Akku) von selbst wieder läuft. Kindle wecken (Ein-/Ausschalter kurz drücken), per SSH verbinden und diese Zeilen **einzeln** eingeben:

```
/usr/sbin/mntroot rw
cp /mnt/us/dashboard/dashboard-autostart /etc/init.d/dashboard-autostart
chmod +x /etc/init.d/dashboard-autostart
ln -sf /etc/init.d/dashboard-autostart /etc/rc5.d/S99dashboard-autostart
/usr/sbin/mntroot ro
```

*Was das bewirkt:* Das Systemlaufwerk des Kindle ist schreibgeschützt. `mntroot rw` hebt den Schutz kurz auf, dann wird das Startskript eingetragen, `mntroot ro` schützt wieder. Das Skript wartet nach dem Hochfahren 90 Sekunden (damit das WLAN da ist) und startet dann das Dashboard.

**Autostart wieder abschalten:** auf dem Kindle-Laufwerk eine leere Datei `dashboard/KEIN_AUTOSTART` anlegen.

## 3.6 Bedienung

- **Nichts tun:** Der Kindle zeigt immer das aktuelle Bild.
- **Ein-/Ausschalter kurz drücken:** Der Kindle wacht auf und zeigt eine Tasten-Übersicht. Eine Minute lang kannst du
  - mit **rechts / links** auf der 5-Wege-Taste durch die Tage blättern (bis 14 Tage vor und zurück),
  - mit der **Mitte** zurück zu heute springen,
  - mit den **Blättertasten am Rand**, **Zurück** und **Home** Dinge in Home Assistant schalten (siehe [Schritt 4](04-anpassen.md#tasten-mit-home-assistant)).
  Nach einer Minute ohne Taste geht er zurück in den normalen Rhythmus.
- **Laden:** einfach per USB-Kabel, auch im laufenden Betrieb.

## 3.7 Zurück zum normalen Kindle

Per SSH: `/mnt/us/dashboard/stop.sh`, dann Kindle neu starten (Ein-/Ausschalter 20 Sekunden halten). Vorher `KEIN_AUTOSTART` anlegen, sonst startet das Dashboard wieder.

Die Schleife neu starten (z. B. nach einer Änderung an `env.sh`): `sh /mnt/us/dashboard/restart.sh`

---

**Weiter:** [Schritt 4 – Eigene Daten eintragen](04-anpassen.md)
