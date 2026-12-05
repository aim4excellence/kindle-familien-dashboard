# Schritt 5: Sicherheit

**Kurz gesagt:** Das Dashboard gehört **ins Heimnetz und nur dorthin**. Es ist so gebaut, dass es von außen nicht erreichbar ist – und das soll so bleiben. Du musst dafür nichts einschalten, nur ein paar Dinge **nicht** tun.

Warum das wichtig ist: Auf dem Bild stehen eure Termine, also wann ihr zu Hause seid und wann nicht. Der Server kennt die Schlüssel zu eurem Kalender und zu Home Assistant – und damit womöglich zu Licht, Rollos und Türen.

---

## Die fünf Regeln

### 1. Keine Freigabe im Router

Der Kindle holt sein Bild **im Heimnetz** ab. Dafür muss nichts aus dem Internet hereinkommen.

**FRITZ!Box:** Unter **Internet → Freigaben** darf es **keine** Portfreigabe für den Server (Port 8080) und keine für den Kindle (Port 22) geben. Prüfe dort auch den Reiter **„Portfreigaben“** auf alte Einträge zum Server-Gerät, und lass beim Server **„Selbstständige Portfreigaben für dieses Gerät erlauben“** (UPnP) **aus**. Das gilt auch für **IPv6**: Beim Gerät darf kein Haken bei „IPv6-Freigaben“ / „Firewall für delegierte IPv6-Präfixe dieses Gerätes öffnen“ stehen.

Bei anderen Routern heißt das „Port Forwarding“, „NAT“ oder „Virtueller Server“ – auch dort: nichts für Server und Kindle eintragen.

> Wer das Dashboard unterwegs sehen will: nicht freigeben, sondern über ein **VPN** ins Heimnetz gehen (FRITZ!Box: „VPN (WireGuard)“). Dann gilt alles wie zu Hause.

**Prüfen:** Mit dem Handy **im Mobilfunknetz** (WLAN aus) `http://<deine-öffentliche-IP>:8080/` aufrufen. Es darf nichts laden. Die öffentliche IP zeigt die FRITZ!Box unter Übersicht → „Internet“.

### 2. Nur das Heimnetz darf fragen

`config.php` → `'erlaubte_ips'` legt fest, wer ein Bild bekommt. Alle anderen erhalten „403 Zugriff verweigert“. Der Startwert lässt nur private Heimnetz-Adressen zu. Wer es enger will, trägt nur den Kindle und den eigenen Rechner ein:

```php
'erlaubte_ips' => [
    '192.168.178.60',   // Kindle
    '192.168.178.20',   // eigener Rechner zum Testen
    '127.0.0.1',
],
```

Das ist eine **zweite Schicht** – sie ersetzt Regel 1 nicht.

### 3. Geheimnisse bleiben auf dem Server

Geheim sind: die **iCal-Adresse**, das **Home-Assistant-Token** und der **SSH-Schlüssel** `kindle_rsa`.

- Sie stehen nur in `server/config.php` bzw. in deinem `.ssh`-Ordner.
- `config.php` ist per `.gitignore` von git ausgeschlossen. Wer das Projekt selbst auf GitHub stellt oder einen Fork anlegt: vor jedem Hochladen prüfen, dass `config.php` **nicht** dabei ist (`git status` darf sie nicht zeigen).
- Nicht in Chats, Foren, Screenshots oder in eine KI kopieren. Einer KI kannst du statt des echten Werts `XXX` geben.
- **Wenn doch etwas rausgerutscht ist:** iCal-Adresse in Google zurücksetzen; Token in Home Assistant löschen und neu anlegen; SSH-Schlüssel neu erzeugen (Schritt 1.4).

### 4. Ein eigenes Token mit klarem Namen

Lege für das Dashboard ein **eigenes** Home-Assistant-Token an („Kindle-Dashboard“), nicht dein Hauptkonto-Token. So kannst du es jederzeit einzeln löschen, ohne andere Geräte zu stören. Noch vorsichtiger: in Home Assistant einen eigenen Benutzer ohne Admin-Rechte anlegen und das Token unter diesem Benutzer erzeugen.

Bei den Tasten-Aktionen nur das eintragen, was du auch einem Gast an der Wand zutrauen würdest – Licht und Rollos ja, Türschloss und Alarmanlage nein.

### 5. Kindle: nur mit Schlüssel

Der SSH-Zugang des Kindle läuft nur im WLAN und nur mit deinem Schlüssel (Schritt 1.4). Der Kindle bekommt keine Updates mehr; deshalb gilt für ihn besonders: keine Portfreigabe (Regel 1).

---

## Und das Gäste-WLAN?

Ein Kindle im **Gäste-WLAN** der FRITZ!Box erreicht den Server im Heimnetz **nicht** – das Gästenetz ist absichtlich abgetrennt. Der Kindle gehört deshalb ins normale Heimnetz.

## Was der Server nach außen tut

Der Server baut selbst nur Verbindungen **nach außen** auf: zum Kalender-Anbieter (iCal-Adresse) und zu Home Assistant. Er schickt keine Daten an Dritte, es gibt keine Statistik und keine Cloud.

---

**Fertig!** Bei Problemen: [Fehlersuche und häufige Fragen](06-fehlersuche.md)
