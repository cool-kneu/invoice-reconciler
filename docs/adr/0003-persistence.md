# ADR-0003: PostgreSQL, ULID, черга в БД

- **Статус:** Accepted
- **Дата:** 2026-12-29

## Контекст
README допускає SQLite або PostgreSQL. Web і queue worker пишуть у БД одночасно.

## Рішення
PostgreSQL; ULID як первинні ключі; Laravel `database` queue; Laravel migrations.

## Розглянуті варіанти
- **SQLite:** простіший запуск, але конкурентний запис може давати `database is locked`.
- **Redis для черги:** ще один сервіс без потреби на цьому навантаженні.
- **Автоінкрементні ID:** коротші, але передбачувані в URL.

## Наслідки
Для розробки й тестів потрібен запущений PostgreSQL (Docker).
