# RabbitMQ + Symfony Messenger — wizualizacja

Edukacyjna aplikacja symuluje wysyłkę maili. Kwadraty pokazują stan zadań zapisany w SQLite, a RabbitMQ przechowuje wiadomości asynchroniczne. Worker jest osobnym procesem PHP.

## Wymagania

- PHP 8.4+ z `pdo_sqlite`, `sqlite3` i `amqp`
- Composer 2
- Node.js 20+ i npm
- Docker z Docker Compose

Transport AMQP Symfony korzysta z rozszerzenia PHP `amqp`. Zainstaluj je i włącz w CLI PHP przed uruchomieniem aplikacji. Rozszerzenie `pdo_sqlite` jest potrzebne do bazy aplikacji. PHP 8.4+ jest zgodne z Symfony 8.

## Uruchomienie całego stacka w Dockerze

```sh
cp .env.example .env
docker compose up -d --build
```

Compose uruchamia RabbitMQ, aplikację Symfony i osobny worker. Kontener aplikacji wykonuje migracje przy starcie. Otwórz `http://localhost:8000`; panel RabbitMQ jest dostępny pod `http://localhost:15673` (login i hasło: `guest`). Aplikacja i worker łączą się z brokerem po wewnętrznej sieci Compose, a SQLite jest współdzielony przez named volume.

```sh
docker compose logs -f app worker
docker compose stop worker
docker compose start worker
```

Po zatrzymaniu workera nowe wiadomości dalej trafiają do RabbitMQ. Ponowne uruchomienie go wznawia konsumpcję. Zatrzymanie wszystkich usług: `docker compose down`; named volumes zostają zachowane.

## Uruchomienie lokalne

Lokalny PHP musi mieć rozszerzenie `amqp` dla transportu Symfony.

```sh
cp .env.example .env.local
composer install
npm install
docker compose up -d rabbitmq
php bin/console doctrine:migrations:migrate --no-interaction
npm run build
```

Domyślna konfiguracja łączy się z RabbitMQ na `localhost:5673`, panelem zarządzania na `http://localhost:15673` (login i hasło: `guest`), a SQLite zapisuje w `var/app.db`. W razie potrzeby ustaw `MESSENGER_TRANSPORT_DSN` i `DATABASE_URL` w `.env.local`.

Uruchom serwer w pierwszym terminalu:

```sh
php -S 127.0.0.1:8000 -t public
```

Uruchom niezależny worker w drugim terminalu:

```sh
php bin/console messenger:consume async -vv
```

Otwórz `http://127.0.0.1:8000`. Bez workera wiadomości pozostaną w RabbitMQ. Po uruchomieniu workera zobaczysz ich przetwarzanie, kontrolowane błędy, retry i rezultaty. Kompilację podczas zmian TypeScript/CSS można śledzić poleceniem `npm run watch`.

## Symulacja

Zmienne w `.env.local`:

| Zmienna | Domyślnie | Znaczenie |
|---|---:|---|
| `PUBLISH_FAILURE_RATE` | `0.03` | Prawdopodobieństwo błędu publikacji (0–1); w tym przypadku wiadomość nie trafia do RabbitMQ |
| `PROCESS_FAILURE_RATE` | `0.25` | Prawdopodobieństwo błędu pojedynczej próby workera |
| `MAX_RETRIES` | `3` | Maksymalna liczba ponowień Messengera po pierwszej próbie |
| `PROCESSING_DELAY_MS` | `900` | Czas symulowanej pracy handlera |
| `RETRY_DELAY_MS` | `1200` | Początkowe opóźnienie retry |
| `RETRY_MULTIPLIER` | `2` | Mnożnik opóźnienia pomiędzy retry |

Transport AMQP używa publisher confirms z `confirm_timeout=1`, trwałych kolejek i wiadomości. Błąd potwierdzenia albo połączenia jest raportowany jako błąd publikacji. `queued` jest stanem aplikacji po potwierdzonym wysłaniu. Liczba oczekujących w interfejsie jest przybliżeniem wyliczonym ze stanów SQLite, nie odczytem dokładnej głębokości kolejki RabbitMQ. Stan procesu workera nie jest wykrywany.

## Reset rundy

Reset tworzy nowy identyfikator rundy i czyści widok bez usuwania wiadomości z brokera. Wiadomości poprzedniej rundy nadal są obsługiwane i aktualizują wyłącznie swoje rekordy. Nowa runda może wystartować od razu.

## Testy

```sh
composer install
vendor/bin/phpunit
```

Testy jednostkowe i funkcjonalne używają testowego transportu in-memory i nie wymagają brokera. Test przepływu z RabbitMQ: uruchom RabbitMQ i migracje jak wyżej, w osobnych terminalach uruchom serwer oraz `php bin/console messenger:consume async -vv`, następnie opublikuj zadania w przeglądarce. W panelu RabbitMQ można sprawdzić kolejkę `messages`; transport `failed` Messengera zapisuje wyczerpane wiadomości w tabeli Doctrine `messenger_messages` o kolejce `failed`.

## Typowe problemy

- `Class "AMQPConnection" not found`: zainstaluj i włącz rozszerzenie `amqp` w tej samej wersji PHP, z której korzysta CLI.
- Błąd połączenia do RabbitMQ: sprawdź `docker compose ps`, `docker compose logs rabbitmq` i port 5672.
- Brak tabeli SQLite: wykonaj migrację po instalacji zależności.
- Kwadraty nie odświeżają się po zmianach assetów: wykonaj `npm run build` lub uruchom `npm run watch`.
- Błędy przetwarzania trafiły do failure transport: sprawdź `php bin/console messenger:failed:show`.

## Ograniczenia demonstracji

Stan `completed` oznacza, że handler zakończył się poprawnie; worker wykonuje ACK po zakończeniu obsługi. Awaria procesu pomiędzy zapisem `completed` i ACK może spowodować redelivery. Handler jest idempotentny dla zakończonych zadań i nie nadpisuje ich stanów nowszą, starszą próbą.
