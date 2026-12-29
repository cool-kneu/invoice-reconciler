---
paths:
  - "tests/**"
  - "calc-service/tests/**"
---

# Тести

- PHP: PHPUnit (не Pest), `tests/Unit/Modules/<Context>/` і `tests/Feature/Modules/<Context>/`, справжній PostgreSQL (база `app_test`).
- Python: `unittest` у `calc-service/tests/`, не pytest.
- Без мережі та справжніх ключів: LLM завжди підмінений, HTTP до `calc-service` у PHP-тестах — через `Http::fake()`.
- Фікстури вигадані: без справжніх постачальників, IBAN, податкових номерів і адрес.
- `tests/Architecture/ModuleBoundariesTest.php` не послаблюй.
- Тест падає — виправляй причину, а не assert.
- Запуск: `make test`, `make lint`.
