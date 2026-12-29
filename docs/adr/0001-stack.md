# ADR-0001: Стек

- **Статус:** Accepted
- **Дата:** 2026-12-29

## Контекст
README задає PHP/Laravel для backend, Python для розрахунків, LLM з Vision і Tool Calling та HTML/JavaScript.

## Рішення
PHP 8.5 + Laravel 13; Python 3.13 + FastAPI як stateless-сервіс за внутрішнім HTTP; Gemini API за інтерфейсом у `Shared/`; Blade + vanilla JavaScript + Tailwind; Docker Compose.

## Розглянуті варіанти
- **OpenRouter:** легше міняти моделі, але є посередник, а можливості залежать від моделі.
- **SPA:** окремий API та збірка, що для цих екранів зайве.
- **Розрахунки в PHP або Python CLI:** менше інфраструктури, але README і `bc-map.md` описують мікросервіс.

## Наслідки
Дві мови та два набори тестів. Заміна постачальника LLM обмежується реалізацією інтерфейсу. Дані накладних надсилаються в Gemini API.
