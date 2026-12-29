---
description: Scaffold a new GET page in a module (controller, route, Blade view, feature test, README)
disable-model-invocation: true
argument-hint: "<Context> <page-name>"
---

Створи заготовку нової сторінки. Аргументи: $ARGUMENTS

## 1. Розбір аргументів

- Очікується два слова: `<Context> <page-name>`, наприклад `Auth login` або `Intake invoice-upload`.
- `<Context>` — лише один із: Auth, Intake, Extraction, Matching, Reconciliation, Reporting.
- `<page-name>` — латиницею в kebab-case.
- Якщо аргументів немає або вони не відповідають цим вимогам, зупинись і запитай. Назву не вигадуй.
- Якщо view, контролер або route для цієї сторінки вже є, зупинись і повідом. Нічого не перезаписуй.

## 2. Перед генерацією

Прочитай `app/Modules/<Context>/README.md`, `.claude/rules/frontend.md`, `resources/views/home.blade.php`
і `resources/views/components/layouts/app.blade.php`.

Визнач, публічна сторінка чи захищена. Вхід і реєстрація публічні, решта захищені. Якщо неочевидно, запитай.

Коротко напиши, які файли створиш, який буде URL і чи потрібен `auth`.

## 3. Що згенерувати

Тут `<Page>` — це `<page-name>` у StudlyCase, `<context>` — назва контексту малими літерами.

| Файл | Зміст |
|---|---|
| `app/Modules/<Context>/Http/Show<Page>Controller.php` | invokable-контролер, який лише повертає view |
| `app/Modules/<Context>/Http/routes.php` | `GET /<page-name>` з name `<context>.<page-name>`; створи файл або доповни наявний |
| `resources/views/<context>/<page-name>.blade.php` | `<x-layouts.app>`, заголовок і вміст українською, стилі Tailwind |
| `tests/Feature/Modules/<Context>/<Page>PageTest.php` | PHPUnit: сторінка повертає 200 і показує заголовок |
| `app/Modules/<Context>/README.md` | один рядок про сторінку та її URL у розділі `## Сторінки` |

- `routes.php` підключається автоматично з middleware `web` (`bootstrap/app.php`). `routes/web.php` і
  `bootstrap/app.php` не редагуй.
- Для захищеної сторінки додай middleware `auth`. У тесті перевір 200 через `actingAs()` і те, що гість
  не отримує сторінку. Якщо route з name `login` ще немає, гість отримає помилку замість redirect:
  повідом про це й запитай, як діяти.

## 4. Межі

- Лише `GET`-сторінка. Без обробки `POST`, моделей, міграцій, подій і нових залежностей.
- Якщо на сторінці є форма, вона поки нічого не надсилає: кнопка `type="button"`, і про це сказано у звіті.
- Файли створюй напряму, без `php artisan make:*`: стандартні шляхи не збігаються з модульною структурою.

## 5. Перевірка

1. `make lint`
2. `make test`
3. `make dev`, потім `curl -i http://127.0.0.1:8000/<page-name>`: публічна сторінка повертає 200.

Якщо щось падає, виправляй причину, а не тест. Якщо перевірку запустити не вдалося, прямо напиши це
й не називай сторінку перевіреною.

## 6. Коміт

Запропонуй повідомлення в форматі Conventional Commits англійською:
`feat(<context>): add <page-name> page`.

Коміть лише після мого підтвердження: не в `main` (запропонуй гілку `feat/<context>-<page-name>`),
`git add` за явними шляхами тільки для файлів цієї сторінки, без push.

## 7. Звіт

Українською: створені та змінені файли, URL, результат кожної перевірки, що ще не реалізовано.
