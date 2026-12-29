#!/bin/sh
set -e

# Без APP_KEY генеруємо локальний ключ один раз; web і worker читають той самий файл.
if [ -z "$APP_KEY" ]; then
    key_file=storage/app/dev-app-key
    [ -s "$key_file" ] || php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$key_file"
    APP_KEY=$(cat "$key_file")
    export APP_KEY
fi

exec "$@"
