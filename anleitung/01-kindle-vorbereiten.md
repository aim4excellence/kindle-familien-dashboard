# Schritt 1: Kindle vorbereiten

**Ziel:** Der Kindle lässt fremde Programme zu (Jailbreak) und ist im Heimnetz per SSH erreichbar – das ist eine Fernsteuerung über die Kommandozeile, mit der du später Dateien und Einstellungen prüfen kannst.

**Dauer:** ca. 45 Minuten · **Du brauchst:** Kindle 4, Micro-USB-**Datenkabel** (ein reines Ladekabel reicht nicht), einen Rechner.

> **Kindle erscheint nicht als Laufwerk?** Fast immer liegt es am Kabel: Es kann nur laden. Ein anderes Kabel probieren, z. B. eines, mit dem schon einmal Fotos vom Handy kopiert wurden.

> **Prüfe zuerst die Firmware:** Kindle → Menü → Einstellungen → Menü → „Geräteinformationen“. Dort muss **4.1.x** stehen (z. B. 4.1.4). Bei anderen Versionen funktioniert dieser Jailbreak nicht.

---

## 1.1 Downloads besorgen

Beide Pakete stammen aus der Kindle-Community im MobileRead-Forum (Thread „Kindle Hacks Information“, Bereich *Kindle 4*). Sie werden hier **nicht** mitgeliefert, weil sie nicht von uns stammen.

| Paket | Dateiname (ungefähr) | Wofür |
|---|---|---|
| Jailbreak für Kindle 4 | `kindle-k4-jailbreak-1.8.N.zip` | Erlaubt fremde Programme |
| USBNetwork für Kindle 4 | `kindle-usbnetwork-0.57.N-k4.zip` | SSH-Zugang über WLAN |

Beide ZIP-Dateien auf dem Rechner entpacken.

## 1.2 Jailbreak

1. Kindle per USB anschließen. Er erscheint als Laufwerk „Kindle“.
2. Aus dem entpackten Jailbreak-Ordner ins **Hauptverzeichnis** des Kindle-Laufwerks kopieren:
   - `data.tar.gz`
   - `ENABLE_DIAGS`
   - den Ordner `diagnostic_logs`
3. Kindle sicher auswerfen und USB-Kabel ziehen.
4. Neu starten: Menü → Einstellungen → Menü → „Neu starten“. Der Kindle startet im **Diagnose-Modus** (schlichtes Textmenü).
5. Mit der 5-Wege-Taste wählen: **D)** „Exit, Reboot or Disable Diags“ → **R)** „Reboot System“ → **Q)** „To continue“.
6. Etwa 20 Sekunden warten. Kurz erscheint ein Jailbreak-Bild, dann startet der Kindle normal.

✅ **Geklappt, wenn** in der Bibliothek ein neues Buch „You are Jailbroken“ liegt.

## 1.3 USBNetwork (SSH über WLAN) installieren

1. Kindle wieder per USB anschließen.
2. Aus dem USBNetwork-Ordner die Datei `Update_usbnetwork_0.57.N_k4_install.bin` ins Hauptverzeichnis kopieren. **Nur diese eine `.bin`-Datei**, nicht die „uninstall“-Datei.
3. Auswerfen, Kabel ziehen.
4. Menü → Einstellungen → Menü → **„Kindle aktualisieren“**. Die Installation dauert eine Minute, danach startet der Kindle neu.
5. Wieder per USB anschließen. Auf dem Laufwerk gibt es jetzt den Ordner `usbnet`.
6. Die Datei `usbnet/etc/config` mit einem Texteditor öffnen (Windows: Editor/Notepad, Mac: TextEdit im Modus „Reiner Text“) und diese zwei Zeilen auf `true` setzen:

   ```
   K3_WIFI="true"
   K3_WIFI_SSHD_ONLY="true"
   ```

   *Was das bewirkt:* SSH läuft über das WLAN, und nur SSH – keine weiteren Netzdienste.
7. Im Ordner `usbnet` eine **leere Datei namens `auto`** anlegen (ohne Endung!). Sie sorgt dafür, dass SSH bei jedem Start automatisch läuft.
   *Windows-Tipp:* Im Explorer unter „Ansicht“ die Dateinamenerweiterungen einblenden, sonst heißt die Datei unbemerkt `auto.txt`.

## 1.4 SSH-Schlüssel anlegen

Statt eines Passworts nutzt du einen **Schlüssel**: eine Datei auf deinem Rechner, die zu einem „Schloss“ auf dem Kindle passt. Der alte Kindle versteht nur den Schlüsseltyp **RSA**.

Auf deinem Rechner ein Terminal öffnen (Windows: „PowerShell“, Mac: „Terminal“) und eingeben:

```
ssh-keygen -t rsa -b 2048 -f ~/.ssh/kindle_rsa
```

Bei der Frage nach einer Passphrase zweimal Enter drücken (oder eine Passphrase vergeben, wenn du sie dir merken willst).

Es entstehen zwei Dateien im Ordner `.ssh` in deinem Benutzerordner:

- `kindle_rsa` – **dein geheimer Schlüssel. Niemals weitergeben, niemals hochladen.**
- `kindle_rsa.pub` – das passende Schloss, darf auf den Kindle.

Den **Inhalt** von `kindle_rsa.pub` auf den Kindle kopieren, als Datei `usbnet/etc/authorized_keys`. Am einfachsten: `kindle_rsa.pub` aufs Kindle-Laufwerk nach `usbnet/etc/` kopieren und dort in `authorized_keys` umbenennen (ohne Endung).

## 1.5 Feste Adresse im Router vergeben

Damit der Kindle immer unter derselben Adresse erreichbar ist:

1. Kindle auswerfen, neu starten, mit dem WLAN verbinden (Menü → Einstellungen → WLAN).
2. Im Router das Gerät suchen. **FRITZ!Box:** `http://fritz.box` → Heimnetz → Netzwerk → den Kindle suchen (heißt oft „kindle“ oder hat einen Fantasienamen) → Bearbeiten (Stift) → **„Diesem Netzwerkgerät immer die gleiche IPv4-Adresse zuweisen“** anhaken → OK.
3. Die Adresse notieren, z. B. `192.168.178.60`. Sie heißt in dieser Anleitung **KINDLE-IP**.

## 1.6 SSH testen

Der Kindle ist nur erreichbar, solange er **wach** ist (Bildschirm zeigt keinen Bildschirmschoner). Im Terminal:

```
ssh -i ~/.ssh/kindle_rsa -o IdentitiesOnly=yes -o HostKeyAlgorithms=+ssh-rsa -o PubkeyAcceptedAlgorithms=+ssh-rsa root@KINDLE-IP
```

(`KINDLE-IP` durch die notierte Adresse ersetzen.) Beim ersten Mal fragt SSH, ob du dem Gerät vertraust: `yes` eingeben.

✅ **Geklappt, wenn** „Welcome to Kindle!“ erscheint. Mit `exit` beendest du die Verbindung.

**Tipp:** Damit du den langen Befehl nicht jedes Mal tippen musst, kannst du eine Abkürzung anlegen. Datei `~/.ssh/config` öffnen (oder neu anlegen) und ergänzen:

```
Host kindle
    HostName KINDLE-IP
    User root
    IdentityFile ~/.ssh/kindle_rsa
    IdentitiesOnly yes
    HostKeyAlgorithms +ssh-rsa
    PubkeyAcceptedAlgorithms +ssh-rsa
```

Danach genügt `ssh kindle`.

---

**Weiter:** [Schritt 2 – Server einrichten](02-server-einrichten.md)
