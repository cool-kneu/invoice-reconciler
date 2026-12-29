# invoice-reconciler

AI-агент звірки накладних постачальників із замовленнями: Laravel 13 (PHP 8.5), Python 3.13 (FastAPI, `calc-service`), PostgreSQL, Blade + Tailwind, Docker Compose.

Відповідай і пиши документацію українською; технічні терміни та ідентифікатори — в оригіналі.

## Команди

Усе виконується в контейнерах; на хості потрібні лише Docker і `make`.

| Команда | Що робить |
|---|---|
| `make dev` | збирає й піднімає всі сервіси, чекає на healthcheck; застосунок на http://127.0.0.1:8000 |
| `make down` / `make logs` | зупинити / дивитися логи |
| `make test` | PHPUnit (база `app_test`) і unittest `calc-service` |
| `make lint` | Pint, межі модулів, ruff, mypy |

## Architecture

@ARCHITECTURE.md

### Правило залежностей

| Звідки | Можна імпортувати | Заборонено |
|---|---|---|
| `app/Modules/<A>/` | свій модуль, `app/Shared/`, `App\Modules\<B>\Events\*`, фреймворк | будь-що інше з модуля `<B>`: `Actions`, `Models`, `Listeners`, `Http` |
| `app/Shared/` | фреймворк і сам `Shared` | будь-який модуль |
| `calc-service/` | Python-бібліотеки | БД і PHP-застосунок |

Перевіряє `tests/Architecture/ModuleBoundariesTest.php` (входить у `make lint` і `composer test`). Тест не послаблюй: потрібні дані передавай у події.

`config/`, `database/factories/` і `database/seeders/` лежать поза модулями й можуть посилатися на їхні моделі.

## Конвенції

- **Події:** лише 8 подій з `docs/bc-map.md`. Payload містить ID та DTO, не Eloquent-модель.
- **Асинхронність:** listeners, що викликають LLM або `calc-service`, реалізують `ShouldQueue`; у `failed()` надсилають `ProcessingStepFailed`.
- **Помилки:** доменні винятки успадковують базовий виняток із `Shared/`. JSON: `{"error": {"code": "...", "message": "..."}}`. Чужий запис повертає 404.
- **Доступ:** ID користувача беруть з `auth()->id()`; модель `User` поза Auth не використовується.
- **IDs:** ULID (`HasUlids`), зовнішні ключі `foreignUlid`.
- **Гроші та кількість:** `NUMERIC` у БД, decimal-рядки в DTO та JSON, `Decimal` у Python. `float` заборонений.
- **LLM:** виклики лише через інтерфейс у `Shared/`, відповідь перевіряється за схемою. Математику LLM не рахує.
- **Трасування:** `Shared/Tracing/AgentTracer.php` → `record()`; викликають Extraction і Matching.
- **Persistence:** Eloquent лише всередині свого модуля; бізнес-логіка в коді, не в БД.
- **Міграції:** Laravel migrations у `database/migrations/` з робочим `down()`. Таблиця належить одному модулю; зовнішні ключі між модулями не створюються, крім `user_id`.
- **Views:** `resources/views/<context>/`, спільні компоненти в `resources/views/components/`, layout — `<x-layouts.app>`.
- **Тести:** `tests/Unit/Modules/<Context>/`, `tests/Feature/Modules/<Context>/` (PHPUnit, справжній PostgreSQL), `calc-service/tests/` (unittest). LLM у тестах завжди підмінений.
- **Клас `Match`:** `match` зарезервоване в PHP, тому клас називається `LineMatch`.

## Документи

| Файл | Зміст |
|---|---|
| `SPEC.md` | goals, non-goals, ключові рішення, acceptance criteria v1 |
| `ARCHITECTURE.md` | коротка архітектура |
| `docs/architecture-map.md` | повна карта: стек, контейнери, конвенції, відкриті питання |
| `docs/bc-map.md` | bounded contexts, словник, події; джерело правди щодо контекстів |
| `docs/adr/` | архітектурні рішення |
| `docs/features/_scaffold/tasks/tasks.json` | план каркаса |
| `app/Modules/<Context>/README.md` | призначення, терміни й події контексту |
| `README.md` | ідея та межі продукту |
