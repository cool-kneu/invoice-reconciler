---
paths:
  - "database/**"
  - "app/Modules/*/Models/**"
---

# База даних (PostgreSQL)

- Закомічену міграцію не редагуй, додавай нову. Кожна має робочий `down()`.
- Первинні ключі — ULID (`HasUlids`), зовнішні — `foreignUlid`.
- Гроші та кількість — `NUMERIC` з явними precision і scale (`$table->decimal(...)`), ніколи не `float`/`double`. У моделі cast `decimal:<scale>`.
- Таблиця належить одному модулю. Зовнішні ключі між модулями не створюються, крім `user_id`.
- Моделі: mass assignment обмежений явно (`#[Fillable]`, як у `User`), без бізнес-логіки.
- `migrate:fresh`, `db:wipe` та інші деструктивні операції — лише на локальній базі й після попередження.
- Factories і seeders містять тільки вигадані дані.
