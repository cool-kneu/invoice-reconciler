# Intake

Приймає накладну (PDF/фото) та замовлення (CSV), веде статус сверки й історію.

## Словник

- **Сверка** — повний цикл перевірки однієї накладної проти замовлення
- **Статус сверки** — обробляється, завершена, помилка; належить Intake
- **`Invoice`** — накладна постачальника: файл PDF або фото
- **`PurchaseOrder`** — еталонне замовлення або прайс у CSV

## Події

**Публікує:** `PurchaseOrderImported`, `InvoiceUploaded`, `InvoiceProcessingFailed`.

**Слухає:** `DiscrepancyReportGenerated`, `ProcessingStepFailed` (технічний сигнал помилки, не доменна подія).

Джерело правди: [docs/bc-map.md](../../../docs/bc-map.md).
