#!/usr/bin/env sh
# Holt das Dashboard-Bild vom Server und speichert es nach "$1".
# "$2" ist optional ein Zusatz wie "?plus=2" (Blättern, 2 Tage weiter).
# Die Adresse steht in local/env.sh (DASHBOARD_URL).
# shellcheck source=SCRIPTDIR/env.sh
[ -z "$DASHBOARD_URL" ] && . "$(dirname "$0")/env.sh"
# --check-status: bei 403/500 Fehlercode zurückgeben, damit das alte Bild stehen bleibt.
"$(dirname "$0")/../xh" -d -q --check-status -o "$1" get "$DASHBOARD_URL$2"
