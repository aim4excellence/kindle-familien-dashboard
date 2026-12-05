#!/usr/bin/env sh
# ============================================================
#  Einstellungen auf dem Kindle
# ============================================================

# HIER ANPASSEN: Adresse des Rechners, auf dem der Dashboard-Server läuft.
export SERVER_IP="${SERVER_IP:-192.168.178.50}"

# Von dort holt der Kindle das Bild.
export DASHBOARD_URL="${DASHBOARD_URL:-http://$SERVER_IP:8080/dashboard.php}"

# WLAN-Test: der Server im Heimnetz (funktioniert auch, wenn das Internet weg ist).
export WIFI_TEST_IP="${WIFI_TEST_IP:-$SERVER_IP}"

# Jede volle Stunde von 6 bis 21 Uhr ein neues Bild.
# Schreibweise wie bei cron: Minute Stunde Tag Monat Wochentag.
#   "0,30 6-21 * * *"  = alle halbe Stunde (kostet mehr Akku)
export REFRESH_SCHEDULE="${REFRESH_SCHEDULE:-0 6-21 * * *}"

# Nachtruhe: zwischen NIGHT_START und NIGHT_END zeigt der Kindle das
# Gute-Nacht-Bild (sleeping.png) und schläft durch.
export NIGHT_START="${NIGHT_START:-0 21 * * *}"
export NIGHT_END="${NIGHT_END:-0 6 * * *}"
export TIMEZONE="${TIMEZONE:-Europe/Berlin}"

# Nach so vielen Teil-Aktualisierungen einmal voll neu zeichnen (gegen Schlieren).
export FULL_DISPLAY_REFRESH_RATE="${FULL_DISPLAY_REFRESH_RATE:-3}"

# Die Nachtruhe steuern NIGHT_START/NIGHT_END; dieser Wert greift nur als Rückfall.
export SLEEP_SCREEN_INTERVAL=86400

# Blättern: so viele Sekunden nach dem letzten Tastendruck geht es zurück zur Normalansicht.
export BROWSE_TIMEOUT="${BROWSE_TIMEOUT:-60}"

export LOW_BATTERY_REPORTING="${LOW_BATTERY_REPORTING:-false}"
export LOW_BATTERY_THRESHOLD_PERCENT=10
