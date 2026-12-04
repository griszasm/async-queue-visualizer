#!/bin/sh
set -eu

cd "$(dirname "$0")"

if [ ! -f .env ]; then
    cp .env.example .env
    echo "Utworzono .env z .env.example"
fi

docker compose up -d --build --wait

echo
echo "Aplikacja:      http://localhost:8000"
echo "Panel RabbitMQ: http://localhost:15673 (guest / guest)"
echo "Logi:           docker compose logs -f app worker"
