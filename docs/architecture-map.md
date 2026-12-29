---
status: current
mode: greenfield-bootstrap
updated_at: "2026-12-29"
reflects_commit: "75dbb6a"
---

# Architecture map: invoice-reconciler

> **Каркас зібрано, бізнес-логіки ще немає.** Карта описує наявну структуру та цільові правила для фіч.
> Контексти, словник, події та будова модулів визначені в [bc-map.md](bc-map.md) і тут не переписуються.
> Якщо карти розходяться щодо контекстів, правильним є `bc-map.md`.

## Stack

| Шар | Вибір | Рішення |
|---|---|---|
| Backend і оркестрація | PHP 8.5, Laravel 13 | [ADR-0001](adr/0001-stack.md) |
| Розрахунки | Python 3.13, FastAPI, внутрішній HTTP, без стану | [ADR-0001](adr/0001-stack.md) |
| База даних | PostgreSQL | [ADR-0003](adr/0003-persistence.md) |
| Черга | Laravel `database` queue (без Redis) | [ADR-0003](adr/0003-persistence.md) |
| LLM | Gemini API (Vision, Tool Calling) за інтерфейсом у `Shared/` | [ADR-0001](adr/0001-stack.md) |
| Frontend | Blade, vanilla JavaScript, Tailwind (Vite) | [ADR-0001](adr/0001-stack.md) |
| Deploy | VPS, Docker Compose | [ADR-0001](adr/0001-stack.md) |

Команди виконуються в контейнерах через `make`: `make dev` (запуск), `make test` (PHPUnit і unittest), `make lint` (Pint, межі модулів, ruff, mypy).

Те саме без `make` (так запускає CI):

- PHP: `composer test` (PHPUnit), `vendor/bin/pint --test`
- Python, з кореня репозиторію: `python3 -m unittest discover -s calc-service/tests -t calc-service`, `ruff check calc-service`, `mypy calc-service/app`
- Frontend: `npm run build`

## C4: цільова система

```mermaid
C4Container
    title Target containers - invoice-reconciler
    Person(user, "Користувач", "Закупівлі, бухгалтерія, власник бізнесу")
    System_Ext(llm, "Gemini API", "Vision і Tool Calling")
    System_Boundary(sys, "invoice-reconciler") {
        Container(web, "Web", "PHP, Laravel, Blade", "HTTP, UI, модулі")
        Container(worker, "Queue worker", "PHP, Laravel", "Listeners і виклики LLM")
        Container(calc, "calc-service", "Python, FastAPI", "Детермінований перерахунок")
        ContainerDb(db, "База даних", "PostgreSQL", "Дані модулів, черга, трасування")
        ContainerDb(files, "Сховище файлів", "Приватний диск", "PDF, фото, CSV")
    }
    Rel(user, web, "Завантажує файли, переглядає акт", "HTTPS")
    Rel(web, db, "Читає і пише", "SQL")
    Rel(web, files, "Зберігає завантаження")
    Rel(worker, db, "Бере завдання, пише результати", "SQL")
    Rel(worker, files, "Читає документи")
    Rel(worker, llm, "Розпізнає і зіставляє", "HTTPS")
    Rel(worker, calc, "Передає позиції на перерахунок", "HTTP")
```

`Web` і `Queue worker` — один Laravel-застосунок, запущений двома процесами.

## Module inventory

| Модуль | Шлях | Шари | Дані |
|---|---|---|---|
| Auth | `app/Modules/Auth/` | `Actions/`, `Models/`, `Http/` | `User` |
| Intake | `app/Modules/Intake/` | `Actions/`, `Models/`, `Events/`, `Listeners/`, `Http/` | `Invoice`, `PurchaseOrder`, статус сверки |
| Extraction | `app/Modules/Extraction/` | `Actions/`, `Models/`, `Events/`, `Listeners/` | `InvoiceLine` |
| Matching | `app/Modules/Matching/` | `Actions/`, `Models/`, `Events/`, `Listeners/`, `Http/` | `Match`, копія позицій замовлення |
| Reconciliation | `app/Modules/Reconciliation/` | `Actions/`, `Models/`, `Events/`, `Listeners/` | `Discrepancy` |
| Reporting | `app/Modules/Reporting/` | `Actions/`, `Models/`, `Events/`, `Listeners/`, `Http/` | `DiscrepancyReport`, `ClaimLetter` |
| Shared | `app/Shared/` | cross-cutting | помилки, клієнт LLM, трасування, `ProcessingStepFailed`, базові типи |
| calc-service | `calc-service/app/` | Python | не зберігає |

`Match` є зарезервованим словом у PHP 8, тому клас з такою назвою неможливий. Термін у домені лишається `Match`, ім’я класу — `LineMatch`.

## Conventions

Каркас дає лише структуру та перевірки; приклади дій, подій і listeners з’являться з першими фічами.

- **Підключення модулів:** `bootstrap/app.php` вмикає event discovery для `app/Modules/*/Listeners` і підключає `app/Modules/*/Http/routes.php`.
- **Межі модулів:** з іншого модуля можна імпортувати лише `Events`; `Actions`, `Models`, `Listeners` та `Http` заборонені. `app/Shared/` не імпортує модулі. Зв’язок лише через Laravel Events. Правило перевіряє `tests/Architecture/ModuleBoundariesTest.php`.
- **Події:** лише 8 подій з `bc-map.md`. Payload містить ID та DTO, не Eloquent-модель.
- **Асинхронність:** listeners, що викликають LLM або `calc-service`, реалізують `ShouldQueue`. У `failed()` надсилають `ProcessingStepFailed`.
- **Помилки:** доменні винятки успадковують базовий виняток із `Shared/`. JSON-відповіді мають вигляд `{"error": {"code": "...", "message": "..."}}`. Чужий запис повертає 404.
- **Доступ:** ID користувача береться з `auth()->id()`, модель `User` поза Auth не використовується.
- **IDs:** ULID (`HasUlids`), зокрема для `User`; зовнішні ключі `foreignUlid`.
- **Гроші та кількість:** `NUMERIC` у БД, decimal-рядки в DTO та JSON, `Decimal` у Python. `float` заборонений.
- **LLM:** виклики лише через інтерфейс у `Shared/`. Відповідь перевіряється за схемою. Математику LLM не рахує.
- **Трасування:** `Shared/Tracing/AgentTracer.php` → `record()`; викликають Extraction і Matching.
- **Persistence:** Eloquent усередині свого модуля. БД зберігає дані, бізнес-логіка живе в коді.
- **Міграції:** Laravel migrations у `database/migrations/`, з робочим `down()`. Таблиця належить одному модулю; зовнішні ключі між модулями не створюються, крім `user_id`.
- **Тести:** `tests/Unit/Modules/<Context>/`, `tests/Feature/Modules/<Context>/` (PHPUnit, справжній PostgreSQL), `calc-service/tests/` (unittest). LLM у тестах завжди підмінений.
- **CI:** GitHub Actions: збірка, тести, Pint, ruff, mypy.

## Datastores

| Сховище | Engine | Доступ | Примітки |
|---|---|---|---|
| Основна БД | PostgreSQL | Eloquent | також черга, сесії, трасування |
| Файли | приватний диск Laravel (Docker volume) | `Storage` | не віддаються напряму з `public/` |

## Frontend / UI foundation

- **Component library / design system:** сторонньої бібліотеки немає; Blade components у `resources/views/components/`.
- **Design tokens:** Tailwind theme у `resources/css/app.css`.
- **Styling approach:** Tailwind.
- **Shared primitives:** layout створює каркас; решта компонентів з’являється разом із фічами.
- **State / data-fetching:** серверний рендеринг; статус сверки й трасування оновлюються polling через `fetch`.
- **Views:** `resources/views/<context>/`, щоб не додавати папок у модулі.
- **Closest UI precedent:** `resources/views/home.blade.php` з layout `<x-layouts.app>`.

## Where things live

- Нова дія → `app/Modules/<Context>/Actions/`.
- Реакція на чужу подію → `app/Modules/<Context>/Listeners/`.
- Новий розрахунок → `calc-service/app/` (`reconcile.py` → `find_discrepancies()`).
- Новий екран → `resources/views/<context>/` + `app/Modules/<Context>/Http/`.

## Constraints & open questions

- Межі першої версії: без ролей, команд, відновлення пароля, соцмереж, інтеграцій та автонадсилання листів.
- `calc-service` не публікує подій і не пише в БД.
- `MatchingCompleted` публікується лише коли немає позицій `needs_review`.
- **Відкрите (для PRD Matching):** `bc-map.md` описує старт матчингу після `LineItemsExtracted`, якщо замовлення вже імпортоване. Що запускає матчинг, коли замовлення імпортоване пізніше, треба визначити.
- **Відкрите (для PRD трасування):** який модуль показує трасування в UI.
- `generate-data-model` за замовчуванням пише SQL-міграції; тут вони мають бути Laravel migrations.

## Reconciliation with authored docs

`docs/bc-map.md` — джерело правди щодо контекстів, словника, подій і будови. `README.md` — щодо ідеї та меж. README залишав вибір SQLite/PostgreSQL і Gemini/OpenRouter; тут обрано PostgreSQL і Gemini API.
