#!/bin/sh
# =========================================================================
#  7FC - 7alteta Fried Chicken : portable launcher for Linux / macOS
#  Run:  ./start-7fc.sh        (macOS: double-click start-7fc.command)
#  Starts the PHP server, opens the site, and prints the address to open
#  on your phone (same Wi-Fi). Press Ctrl+C to stop.
# =========================================================================
set -eu

SCRIPT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
if [ -f "$SCRIPT_DIR/app/index.html" ]; then
    APP_DIR="$SCRIPT_DIR/app"
elif [ -f "$SCRIPT_DIR/index.html" ]; then
    APP_DIR="$SCRIPT_DIR"
else
    echo "[ERROR] Could not find the 7FC app files next to this launcher." >&2
    echo "Extract the whole zip first, then run this from the extracted folder." >&2
    exit 1
fi

if ! command -v php >/dev/null 2>&1; then
    echo "[ERROR] PHP is not installed on this computer." >&2
    echo "  Ubuntu/Debian:  sudo apt install php-cli php-sqlite3 php-mysql" >&2
    echo "  macOS (Homebrew):  brew install php" >&2
    echo "  Or use the Windows portable package / XAMPP (see START-HERE.txt)." >&2
    exit 1
fi

# First free port from 8000 upwards (checked with PHP itself).
PORT=$(php -r '
foreach (range(8000, 8005) as $p) {
    $s = @stream_socket_server("tcp://0.0.0.0:$p", $e, $m);
    if ($s) { fclose($s); echo $p; exit; }
}
echo 8000;')

# LAN address for phone access (same Wi-Fi).
LAN_IP=""
if command -v hostname >/dev/null 2>&1; then
    LAN_IP=$(hostname -I 2>/dev/null | awk '{print $1}') || LAN_IP=""
fi
if [ -z "$LAN_IP" ] && command -v ipconfig >/dev/null 2>&1; then
    LAN_IP=$(ipconfig getifaddr en0 2>/dev/null || ipconfig getifaddr en1 2>/dev/null || echo "")
fi

mkdir -p "$SCRIPT_DIR/data"
export DB_DRIVER=sqlite
export SQLITE_PATH="$SCRIPT_DIR/data/7fc.sqlite"

echo ""
echo "============================================================"
echo "  7FC - 7alteta Fried Chicken is starting..."
echo ""
echo "  On this computer:  http://localhost:$PORT/"
if [ -n "$LAN_IP" ]; then
    echo "  On your phone (same Wi-Fi):  http://$LAN_IP:$PORT/"
fi
echo ""
echo "  Staff login:  admin  /  7fc-admin-2026"
echo "  Keep this window open. Press Ctrl+C to stop the server."
echo "============================================================"
echo ""

# Open the browser shortly after the server starts (best effort).
( sleep 2
  if command -v xdg-open >/dev/null 2>&1; then xdg-open "http://localhost:$PORT/" >/dev/null 2>&1 || true;
  elif command -v open >/dev/null 2>&1; then open "http://localhost:$PORT/" >/dev/null 2>&1 || true; fi
) &

exec php -S "0.0.0.0:$PORT" -t "$APP_DIR"
