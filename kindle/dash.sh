#!/usr/bin/env sh
DEBUG=${DEBUG:-false}
[ "$DEBUG" = true ] && set -x

DIR="$(dirname "$0")"
DASH_PNG="$DIR/dash.png"
FETCH_DASHBOARD_CMD="$DIR/local/fetch-dashboard.sh"
LOW_BATTERY_CMD="$DIR/local/low-battery.sh"

REFRESH_SCHEDULE=${REFRESH_SCHEDULE:-"2,32 8-17 * * MON-FRI"}
FULL_DISPLAY_REFRESH_RATE=${FULL_DISPLAY_REFRESH_RATE:-0}
SLEEP_SCREEN_INTERVAL=${SLEEP_SCREEN_INTERVAL:-3600}
RTC=/sys/devices/platform/mxc_rtc.0/wakeup_enable

LOW_BATTERY_REPORTING=${LOW_BATTERY_REPORTING:-false}
LOW_BATTERY_THRESHOLD_PERCENT=${LOW_BATTERY_THRESHOLD_PERCENT:-10}

num_refresh=0

init() {
  if [ -z "$TIMEZONE" ] || [ -z "$REFRESH_SCHEDULE" ]; then
    echo "Missing required configuration."
    echo "Timezone: ${TIMEZONE:-(not set)}."
    echo "Schedule: ${REFRESH_SCHEDULE:-(not set)}."
    exit 1
  fi

  echo "Starting dashboard with $REFRESH_SCHEDULE refresh..."

  /etc/init.d/framework stop
  initctl stop webreader >/dev/null 2>&1
  echo powersave >/sys/devices/system/cpu/cpu0/cpufreq/scaling_governor
  lipc-set-prop com.lab126.powerd preventScreenSaver 1
}

prepare_sleep() {
  echo "Preparing sleep"

  /usr/sbin/eips -f -g "$DIR/sleeping.png"

  # Give screen time to refresh
  sleep 2

  # Ensure a full screen refresh is triggered after wake from sleep
  num_refresh=$FULL_DISPLAY_REFRESH_RATE
}

refresh_dashboard() {
  echo "Refreshing dashboard $1"
  "$DIR/wait-for-wifi.sh" "$WIFI_TEST_IP"

  "$FETCH_DASHBOARD_CMD" "$DASH_PNG" "$1"
  fetch_status=$?

  if [ "$fetch_status" -ne 0 ]; then
    echo "Not updating screen, fetch-dashboard returned $fetch_status"
    return 1
  fi

  if [ "$num_refresh" -eq "$FULL_DISPLAY_REFRESH_RATE" ]; then
    num_refresh=0

    # trigger a full refresh once in every 4 refreshes, to keep the screen clean
    echo "Full screen refresh"
    /usr/sbin/eips -f -g "$DASH_PNG"
  else
    echo "Partial screen refresh"
    /usr/sbin/eips -g "$DASH_PNG"
  fi

  num_refresh=$((num_refresh + 1))
}

# --- Blaettern mit dem Steuerkreuz (eigene Ergaenzung) ---
# Wartet hoechstens $1 Sekunden auf einen Tastendruck und gibt dessen Code aus.
# waitforkey meldet je Aufruf ein Ereignis: "<code> 1" = gedrueckt, "<code> 0" = losgelassen.
# Alles, was waitforkey ausgibt (auch Fehlermeldungen), landet im Log (stderr),
# damit man sieht, ob und welche Codes ankommen.
read_key() {
  key_file=/tmp/dash-key
  rm -f "$key_file"
  waitforkey >"$key_file" 2>&1 &
  key_pid=$!
  ticks=0
  while [ "$ticks" -lt $(($1 * 5)) ]; do
    # Gedrueckt (oder unbekanntes Format) -> fertig; nur "<code> 0" = Loslassen ignorieren
    [ -s "$key_file" ] && grep -qv ' 0$' "$key_file" && break
    if ! kill -0 "$key_pid" 2>/dev/null; then
      [ -s "$key_file" ] && echo "$(date) waitforkey (ignoriert): $(cat "$key_file")" >&2
      rm -f "$key_file"
      waitforkey >"$key_file" 2>&1 &
      key_pid=$!
    fi
    usleep 200000 2>/dev/null || sleep 1
    ticks=$((ticks + 1))
  done
  kill "$key_pid" 2>/dev/null
  line=$(grep -v ' 0$' "$key_file" 2>/dev/null | head -n 1)
  [ -n "$line" ] || return 1
  echo "$(date) waitforkey: $line" >&2
  code=$(echo "$line" | cut -d' ' -f1)
  case "$code" in
    '' | *[!0-9]*) echo "$(date) Kein Tastencode erkannt, Blaettern beendet" >&2; return 1 ;;
  esac
  echo "$code"
}

# Kurzer Text unten auf dem Display (sofortige Rueckmeldung, bevor das WLAN da ist).
show_hint() {
  /usr/sbin/eips 1 38 "$1                                        " >/dev/null 2>&1
}

# rechts = naechster Tag, links = Tag zurueck, Mitte = Normalansicht.
# Ohne Tastendruck fuer BROWSE_TIMEOUT Sekunden geht es normal weiter.
browse_days() {
  offset=0
  show_hint "Tasten bereit - Uebersicht wird geladen ..."
  # Bild mit Tasten-Uebersicht (Server: ?tasten=1); verschwindet beim naechsten normalen Abruf.
  refresh_dashboard "?plus=0&tasten=1"
  while key=$(read_key "${BROWSE_TIMEOUT:-60}"); do
    show_hint "Taste $key - lade ..."
    ha_action=""
    case "$key" in
      106) offset=$((offset + 1)) ;;
      105) offset=$((offset - 1)) ;;
      194) offset=0 ;;
      # Home-Assistant-Aktionen: der Server sucht in config.php unter 'aktionen'
      # die Aktion mit dieser 'taste'.
      193) ha_action=links_oben ;;
      104) ha_action=links_unten ;;
      109) ha_action=rechts_oben ;;
      191) ha_action=rechts_unten ;;
      102) ha_action=home ;;
      158) ha_action=zurueck ;;
      *) show_hint "Taste $key ist nicht belegt"; continue ;;
    esac
    [ "$offset" -gt 14 ] && offset=14
    [ "$offset" -lt -14 ] && offset=-14
    if [ -n "$ha_action" ]; then
      echo "$(date) Aktion $ha_action"
      refresh_dashboard "?plus=$offset&tasten=1&aktion=$ha_action"
    else
      refresh_dashboard "?plus=$offset&tasten=1"
    fi
  done
  echo "Browsing ended"
}

log_battery_stats() {
  battery_level=$(gasgauge-info -c)
  echo "$(date) Battery level: $battery_level."

  if [ "$LOW_BATTERY_REPORTING" = true ]; then
    battery_level_numeric=${battery_level%?}
    if [ "$battery_level_numeric" -le "$LOW_BATTERY_THRESHOLD_PERCENT" ]; then
      "$LOW_BATTERY_CMD" "$battery_level_numeric"
    fi
  fi
}

rtc_sleep() {
  duration=$1

  if [ "$DEBUG" = true ]; then
    sleep "$duration"
  else
    # echo -n versteht die BusyBox-Shell des Kindle; so steht es auch im Original von kindle-dash.
    # shellcheck disable=SC2039,SC3037
    [ "$(cat "$RTC")" -eq 0 ] && echo -n "$duration" >"$RTC"
    echo "mem" >/sys/power/state
  fi
}

main_loop() {
  while true; do
    log_battery_stats

    next_wakeup_secs=$("$DIR/next-wakeup" --schedule="$REFRESH_SCHEDULE" --timezone="$TIMEZONE")

    # Nachtruhe (eigene Ergaenzung): liegt NIGHT_END naeher als NIGHT_START,
    # ist gerade Nacht -> Gute-Nacht-Bild zeigen und bis NIGHT_END schlafen.
    night=false
    if [ -n "$NIGHT_START" ] && [ -n "$NIGHT_END" ]; then
      secs_to_start=$("$DIR/next-wakeup" --schedule="$NIGHT_START" --timezone="$TIMEZONE")
      secs_to_end=$("$DIR/next-wakeup" --schedule="$NIGHT_END" --timezone="$TIMEZONE")
      if [ "$secs_to_end" -gt 0 ] && { [ "$secs_to_start" -eq 0 ] || [ "$secs_to_end" -lt "$secs_to_start" ]; }; then
        night=true
        next_wakeup_secs=$secs_to_end
      fi
    fi

    if [ "$night" = true ] || [ "$next_wakeup_secs" -gt "$SLEEP_SCREEN_INTERVAL" ]; then
      action="sleep"
      prepare_sleep
    else
      action="suspend"
      refresh_dashboard
    fi

    # take a bit of time before going to sleep, so this process can be aborted
    sleep 10

    echo "Going to $action, next wakeup in ${next_wakeup_secs}s"

    wake_at=$(($(date +%s) + next_wakeup_secs))
    rtc_sleep "$next_wakeup_secs"

    # Frueher aufgewacht als geplant = Ein-/Ausschalter gedrueckt -> Blaettern
    secs_left=$((wake_at - $(date +%s)))
    echo "$(date) Aufgewacht, ${secs_left}s vor dem geplanten Termin"
    if [ "$secs_left" -gt 60 ]; then
      echo "$(date) Woken by button"
      browse_days
    fi
  done
}

init
main_loop
