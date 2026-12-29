# Архітектура

Повна карта: [docs/architecture-map.md](docs/architecture-map.md). Контексти й події: [docs/bc-map.md](docs/bc-map.md).

## Стиль

Модульний моноліт на Laravel із шістьма bounded contexts у `app/Modules/`: Auth, Intake, Extraction, Matching, Reconciliation, Reporting. Модулі спілкуються через Laravel Events. Окремо — `calc-service` (Python, без стану) за внутрішнім HTTP.

Процеси: `web` і `worker` (один Laravel-застосунок), `calc-service`, PostgreSQL (дані, черга, сесії).

## Правило залежностей

Модуль імпортує з іншого модуля лише `Events`. `app/Shared/` не залежить від модулів. `calc-service` не публікує подій і не пише в БД.

## Де яка логіка

| Що | Де |
|---|---|
| Дія (use case) | `app/Modules/<Context>/Actions/` |
| Реакція на чужу подію | `app/Modules/<Context>/Listeners/` |
| HTTP і маршрути | `app/Modules/<Context>/Http/` (`routes.php` підключається автоматично) |
| Дані | `app/Modules/<Context>/Models/` |
| Екрани | `resources/views/<context>/` |
| Розрахунки | `calc-service/app/` |
| Наскрізне: помилки, клієнт LLM, трасування, `ProcessingStepFailed` | `app/Shared/` |

**Принцип:** LLM розпізнає та зіставляє, а всі обчислення виконує звичайний код.
