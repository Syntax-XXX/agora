#!/bin/bash
# Start the Agora Forum development server.
# Usage: ./bin/serve.sh [port]
set -e
cd "$(dirname "$0")/.." || exit 1
PORT="${1:-8088}"
echo "Starting Agora dev server on http://127.0.0.1:$PORT"
echo "Press Ctrl+C to stop."
php -S "127.0.0.1:$PORT" "public/serve.php"
