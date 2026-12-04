#!/bin/sh
set -eu

case "${1:-server}" in
    server)
        php bin/console doctrine:migrations:migrate --no-interaction
        exec php -S 0.0.0.0:8000 -t public
        ;;
    worker)
        exec php bin/console messenger:consume async -vv
        ;;
    *)
        exec "$@"
        ;;
esac
