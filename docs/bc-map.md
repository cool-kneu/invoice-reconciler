# BC Map: AI-агент звірки накладних із замовленнями

> Цільова архітектура: шляхи файлів і назви функцій уточнюються під час розробки.

## Bounded Contexts

6 BC:

- **Auth**: `User`. Реєстрація, вхід, вихід
- **Intake**: `Invoice`, `PurchaseOrder`. Завантаження PDF/фото накладної та CSV замовлення
- **Extraction**: `InvoiceLine`. Vision LLM перетворює документ на структурований JSON
- **Matching**: `Match`. Агентський матчинг позицій і Human-in-the-Loop (`needs_review`)
- **Reconciliation**: `Discrepancy`. Детермінований перерахунок (Python)
- **Reporting**: `DiscrepancyReport`, `ClaimLetter`. Акт розбіжностей і чернетка листа-претензії

## Словник

| Термін | Значення | Контекст |
|---|---|---|
| `User` | Зареєстрований користувач, власник своїх сверок | Auth |
| Сверка | Повний цикл перевірки однієї накладної проти замовлення. Має статус: обробляється, завершена, помилка | Intake |
| `Invoice` | Накладна постачальника: файл PDF або фото | Intake |
| `PurchaseOrder` | Еталонне замовлення або прайс у CSV | Intake |
| `InvoiceLine` | Позиція, витягнута з накладної: назва, кількість, одиниця, ціна, сума | Extraction |
| `Match` | Пара «позиція накладної та позиція замовлення» з оцінкою впевненості | Matching |
| `needs_review` | Неоднозначний збіг, який має підтвердити людина | Matching |
| `Discrepancy` | Розбіжність: завищена ціна, недопоставка, зайва позиція, помилка в математиці | Reconciliation |
| `DiscrepancyReport` | Акт із переліком розбіжностей (може бути порожнім) | Reporting |
| `ClaimLetter` | Чернетка листа-претензії постачальнику | Reporting |
| Трасування | Журнал кроків агента: виклики інструментів і відповіді | Shared |

## Карта

```mermaid
graph LR
    Auth["Auth<br/>(User)"]
    Intake["Intake<br/>(Invoice, PurchaseOrder)"]
    Extraction["Extraction<br/>(InvoiceLine)"]
    Matching["Matching<br/>(Match)"]
    Reconciliation["Reconciliation<br/>(Discrepancy)"]
    Reporting["Reporting<br/>(Report, ClaimLetter)"]

    Auth -.->|user_id| Intake
    Intake -->|InvoiceUploaded| Extraction
    Intake -->|PurchaseOrderImported| Matching
    Extraction -->|LineItemsExtracted| Matching
    Matching -->|MatchingCompleted| Reconciliation
    Reconciliation -->|ReconciliationCompleted| Reporting
    Reporting -->|DiscrepancyReportGenerated| Intake
    Extraction -.->|ProcessingStepFailed| Intake
    Matching -.->|ProcessingStepFailed| Intake
    Reconciliation -.->|ProcessingStepFailed| Intake
    Reporting -.->|ProcessingStepFailed| Intake
```

Суцільні стрілки показують доменні події. Пунктирні показують інші звʼязки: `user_id` та технічний сигнал помилки `ProcessingStepFailed`.

## Події (8)

`M/` означає `app/Modules/`.

| # | Подія | Файл і функція | Відповідає | Хто слухає |
|---|---|---|---|---|
| 1 | `PurchaseOrderImported` | `M/Intake/Actions/ImportPurchaseOrder.php` → `handle()` | Intake | Matching |
| 2 | `InvoiceUploaded` | `M/Intake/Actions/UploadInvoice.php` → `handle()` | Intake | Extraction |
| 3 | `LineItemsExtracted` | `M/Extraction/Actions/ExtractInvoiceLines.php` → `handle()` | Extraction | Matching |
| 4 | `MatchFlaggedForReview` | `M/Matching/Actions/MatchLineItems.php` → `flagForReview()` | Matching | UI |
| 5 | `MatchingCompleted` | `M/Matching/Actions/CompleteMatching.php` → `handle()` | Matching | Reconciliation |
| 6 | `ReconciliationCompleted` | `M/Reconciliation/Actions/ReconcileInvoice.php` → `handle()` | Reconciliation | Reporting |
| 7 | `DiscrepancyReportGenerated` | `M/Reporting/Actions/GenerateReport.php` → `handle()` | Reporting | Intake, UI |
| 8 | `InvoiceProcessingFailed` | `M/Intake/Listeners/MarkInvoiceFailed.php` → `handle()` | Intake | UI |

Внутрішні кроки модулів (реєстрація, підтвердження збігу, запис розбіжності, створення листа) є звичайними викликами, а не подіями.

## Користувачі та історія

- Кожна накладна й замовлення мають `user_id`. Матчі, розбіжності, акти та листи належать користувачу через накладну
- Користувач бачить лише свої дані. Доступ до чужого запису повертає 404
- Історія сверок: список накладних поточного користувача зі статусом і посиланням на акт. Це запит на читання, окремої події не потрібно
- Для входу використовуються стандартні засоби Laravel (сесії, хешування паролів)

## Статус сверки та трасування

- **Статус сверки належить Intake.** Після `DiscrepancyReportGenerated` сверка отримує статус «завершена»
- **Помилки:** Extraction, Matching, Reconciliation і Reporting у своєму `failed()` надсилають технічний сигнал `ProcessingStepFailed` (ID накладної, крок, причина). Intake ставить статус «помилка» і публікує `InvoiceProcessingFailed`
- **Трасування кроків агента** (`AgentStepRecorded`) є технічним логом, а не доменною подією. Записує `Shared/Tracing/AgentTracer.php` → `record()`, його викликають Extraction і Matching

## Правила взаємодії

- BC спілкуються через Laravel Events. Прямі виклики чужих `Actions` і моделей заборонені
- Подія несе ID та потрібні дані (DTO), а не Eloquent-модель
- Matching стартує після `LineItemsExtracted`, якщо замовлення вже імпортоване
- `MatchingCompleted` публікується лише тоді, коли не лишилося позицій `needs_review`
- Python-сервіс (`calc-service/app/reconcile.py` → `find_discrepancies()`) тільки рахує: не публікує подій і не пише в БД
- Лист-претензія створюється лише за наявності розбіжностей і не впливає на статус «завершена»
- Виклики LLM виконуються в черзі, щоб не блокувати HTTP-запит
- `Shared/` містить лише cross-cutting код: помилки, клієнт LLM, трасування, сигнал `ProcessingStepFailed`, базові типи

## Будова контекстів

PHP-модулі лежать в `app/Modules/<Context>/`.

### Auth

- **Дані:** `User`
- **Дії:** реєстрація, вхід, вихід
- **Отримує:** запити користувача
- **Публікує:** подій немає
- **Папки:** `Actions/`, `Models/`, `Http/`

### Intake

- **Дані:** `Invoice`, `PurchaseOrder`, статус сверки
- **Дії:** завантажити накладну, імпортувати замовлення, показати історію, позначити результат
- **Отримує:** файли від користувача, `DiscrepancyReportGenerated`, `ProcessingStepFailed`
- **Публікує:** `PurchaseOrderImported`, `InvoiceUploaded`, `InvoiceProcessingFailed`
- **Папки:** `Actions/`, `Models/`, `Events/`, `Listeners/`, `Http/`

### Extraction

- **Дані:** `InvoiceLine`
- **Дії:** розпізнати документ, перевірити структуру JSON
- **Отримує:** `InvoiceUploaded`
- **Публікує:** `LineItemsExtracted`, `ProcessingStepFailed`
- **Папки:** `Actions/`, `Models/`, `Events/`, `Listeners/`

### Matching

- **Дані:** `Match`, копія позицій замовлення
- **Дії:** зіставити позиції, прийняти рішення людини, завершити матчинг
- **Отримує:** `PurchaseOrderImported`, `LineItemsExtracted`
- **Публікує:** `MatchFlaggedForReview`, `MatchingCompleted`, `ProcessingStepFailed`
- **Папки:** `Actions/`, `Models/`, `Events/`, `Listeners/`, `Http/`

### Reconciliation

- **Дані:** `Discrepancy`
- **Дії:** викликати Python-сервіс, зберегти розбіжності
- **Отримує:** `MatchingCompleted`
- **Публікує:** `ReconciliationCompleted`, `ProcessingStepFailed`
- **Папки:** `Actions/`, `Models/`, `Events/`, `Listeners/`; розрахунки в `calc-service/app/`

### Reporting

- **Дані:** `DiscrepancyReport`, `ClaimLetter`
- **Дії:** сформувати акт, за наявності розбіжностей створити лист
- **Отримує:** `ReconciliationCompleted`
- **Публікує:** `DiscrepancyReportGenerated`, `ProcessingStepFailed`
- **Папки:** `Actions/`, `Models/`, `Events/`, `Listeners/`, `Http/`

## Структура

```
app/Modules/{Auth,Intake,Extraction,Matching,Reconciliation,Reporting}/
app/Shared/
calc-service/app/
```
