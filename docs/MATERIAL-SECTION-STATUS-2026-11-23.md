# بخش متریال — وضعیت فعلی و توقف P3 (2026-11-23)

> **دستور کاربر 2026-11-23:** «تا بخش متریال تمام نشده نرو مرحله بعدی» — `P3 Fit-up (MODELLED→FITTED)` متوقف شد. این سند وضعیت زنجیره متریال (کاتالوگ، MTO، MR، PO، انبار) را بر اساس سورس فعلی `main@606649a` (P-32 CLOSED، 2588 green) جمع‌بندی می‌کند تا نقطه تکمیل متریال مشخص شود.

## 1. دستور و تصمیم

* `HANDOFF NEXT` قبلی `P3 Fit-up` بود — اکنون **PAUSED** تا تکمیل متریال تایید شود.
* حوزه متریال انتخاب‌شده توسط کاربر: **MTO / MR / PO و زنجیره تدارکات کامل** (کاتالوگ، رزرو، تخصیص، انبار) — نه فقط کاتالوگ یا انبار تنها.

## 2. موجودی پیاده‌سازی‌شده (بر اساس سورس و تست‌ها)

### 2.1 کاتالوگ متریال
* **Migration:** `2026_10_06_100000_create_material_catalogue.php` → `material_items`
* **Service:** `MaterialCatalogueService`, `Plant3dCatalogService`
* **Seed:** `MaterialCatalogueSeeder`
* **تست:** `MaterialLibraryTest 6 tests / MaterialMigrationTest 1` — کتابخانه پایه موجود است.
* **وضعیت:** **BUILT** — پایه کاتالوگ موجود؛ اتصال به PCAT مصنوعی `B16.9-2018-EPCC-Synthetic-Catalog.json` (v1.6.0) هم در P-26/30 بسته شد، ولی **CTPL/PCAT غیرپایپینگ و تأیید Laragon همچنان باز** (P-25 PARTIAL).

### 2.2 MTO — سند، ردیف‌های staging و پذیرش
* **Migration‌ها:** `2026_10_06_110000_create_mto_staging.php` (`mto_documents`, `mto_revisions`, `mto_staging_rows`) + `2026_10_06_120000_create_accepted_mto_snapshots.php` (`accepted_mto_batches/rows`) + `2026_10_18_100000` / `110000` (journal/observations)
* **Service‌ها:** `MtoStagingService` (DRAFT revisions, editable staging, unit mismatch / duplicate `mto_item_no` / alias checks), `MtoAcceptanceService` (all-or-nothing پذیرش فقط `ACCEPTABLE` rows، کپی frozen labels + SHA-256، RLS + immutable triggers), `MtoScopeReadinessService`, `MtoReconciliationEvidenceService`, `MtoTopologyReconciliationService`, `EngineeringEstimateService`
* **تست‌ها:** `MtoStagingTest 8`, `MtoAcceptanceTest 6`, `MtoReconciliationEvidenceTest 18`, `MtoScopeObservationTest 14`, `MtoTopologyReconciliationTest 17`, `MtoAcceptanceJournalTest 15`, `EngineeringEstimateTest 5` — مجموع ~83 تست MTO.
* **وضعیت:** **BUILT** برای هسته MTO (ایجاد سند/بازبینی، اعتبارسنجی ردیف، پذیرش immutable) — ولی **قوانین تجمیع اسکوپ (ADR-018 §9.2-9.6)** شامل additive declarations، mapping بین نسخه‌های hierarchy، roll-up provenance — **design accepted, NOT implemented** (صریحاً در ADR-018 نوشته «Accepted design; not implemented»).

### 2.3 MR — درخواست متریال
* **Migration:** `2026_09_30_042713_add_material_requisition_authoring.php` (`mr_author_policies`, `material_requisition_items.source_quantity`, `author_policy_id`, project counter)
* **Service‌ها:** `MaterialRequisitionEntryService` (تنها مسیر مجاز انسانی، 1–20 ردیف، decimal 18,3 بدون گرد کردن، same-project subsystem، RLS + policy advisory lock), `MaterialRequisitionAccessService`, `MaterialRequisitionDetailsService`, `ProcurementService` (primitive قدیمی)
* **UI:** `resources/views/procurement/mr-entry.blade.php`, `procurement.blade.php`
* **تست‌ها:** `MaterialRequisitionEntryTest 24`, `MaterialRequisitionMigrationTest 1`, `MaterialRequisitionDetailsTest 15`, `ProcurementTest 22` — **193 tests / 774 assertions** در اسکوپ نهایی 2026-09-30 سبز بودند.
* **وضعیت:** **BUILT** برای اسلایس اول عملیاتی (ایجاد MR در حالت DRAFT با author policy) — ولی **PO/دریافت/مرجوعی/ویرایش MR/اتصال مهندسی-MTO و تراز واحدی end-to-end** صریحاً **STILL OPEN** در ADR-018 §6.

### 2.4 PO — سفارش خرید (Draft → Issue → Execution)
* **Migration‌ها:** `2026_10_19_100000_add_purchase_order_draft_entry.php`, `2026_10_19_120000_separate_mr_po_by_material_category`, `2026_09_13_100000_create_procurement_and_materials` (پایه PO/MR)
* **Service‌ها:** `PurchaseOrderEntryService` (draft entry), `PurchaseOrderExecutionService`, `PurchaseOrderAccessService`, `OrderGapService` (attribution by exact identity, allocate-with-cap, board)
* **Item linkage:** `purchase_order_items.material_item_id` (FK کاتالوگ), `supersedes_id` (amendment lineage), `po_item_allocations` (scope allocations)
* **UI:** `po-entry`, `po-execution`, `po-pricing`, `po-source-review`, `order-gap`
* **تست‌ها:** `PurchaseOrderEntryTest 13`, `PurchaseOrderExecutionTest 24`, `PurchaseOrderMrAllocationTest 25`, `PurchaseOrderPricingTest 26`, `OrderGapTest 15`, `PurchaseOrderSourceReviewTest 12` — مجموع >100 تست PO.
* **وضعیت:** **BUILT** برای draft/entry/execution پایه و Order-Gap board — ولی **دریافت/ مغایرت، مرجوعی، اصلاحات پس از Issue، قفل‌های جهشی، و اتصال کامل به انبار** در ADR-018 §6-8 همچنان باز است. `usable-material state rule` (کدام دریافت‌ها قابل‌مصرف‌اند) صریحاً **deferred** (ADR-018 §8).

### 2.5 انبار / تحویل سایت
* **Service:** `WarehouseService` (`receive`, `issue`, `deliverToSite`, `returnToStore`, `reverse`, `subsystemMaterialStatus`)
* **Model‌ها:** `MaterialLot`, `MaterialMovement` (Stock ledger نیست؟ `StockLedgerTest 10` موجود)
* **تست‌ها:** `WarehouseTest 27`, `StockLedgerTest 10`
* **Migration:** مستقیم warehouse ندارد (احتمالاً در procurement_and_materials) — `warehouse` view ندارد، `materials` و `procurement` جدا هستند.
* **وضعیت:** **PARTIAL** — عملیات پایه receive/issue/deliver موجود است، ولی **warehouse cutover / stock ledger کامل، MRR، و اتصال انبار به MTO** در ADR-046/047 و P-25 همچنان باز است. `subsystemMaterialStatus()` امروز live محاسبه می‌شود (تأکید شده در HANDOFF) و برای roll-up های بزرگ باید به شمارنده افزایشی برود — فعلاً live است.

### 2.6 Order Gap / MTO ↔ PO
* **تصمیم طراحی:** ADR-018 §7 و §9 پذیرفته شده — هر PO line باید به `material_item` و scope (process unit/system/subsystem/piping class) قابل‌انتساب باشد؛ مقایسه `gross MTO` vs `net PO` با تلرانس صفر، بدون پروریشن خودکار.
* **پیاده‌سازی فعلی:** `OrderGapService` با `po_item_allocations`, board در `procurement/order-gap` — ولی **بدون اتصال مستقیم MTO-row↔MR** (صریحاً defer شده §9.1).
* **وضعیت:** **PARTIAL — design accepted, implementation scoped** — تخصیص دستی scope انجام می‌شود، ولی اتصال خودکار MTO↔PO و محاسبه shortage در سطح piping class/subsystem هنوز کامل نیست.

## 3. P-25 / P-24 / P-23 — اقلام باز مرتبط با متریال

| ID | شرح | وضعیت |
|---|---|---|
| **P-23** | MTO پوشش متریال اتصالات شاخه (reinforcement pads, coped stub ends) | **OPEN — scope decision** |
| **P-24** | اعتبارسنجی ضخامت pad بر اساس B31.3 §304.3.3 + flange rating B16.5 | **PARTIAL — Step B + flange gate BUILT، B16.47 + Section II Part D باز** |
| **P-25** | کتابخانه مرجع مهندسی (B31.3 stresses, B16.5/47, B16.9, valve packs, validator 2,835 خط) | **PARTIAL — Steps 1-4 ported, step 5 catalogue/adoption-only implemented awaiting Laragon verification** |
| **P-26** | هندسه دستی component (شیب/چرخش) | **BUILT برای پایپینگ** ولی تأیید Laragon باز |

برای زنجیره متریال، **P-23 مستقیماً متریال MTO است** و باید قبل از بسته شدن متریال تصمیم‌گیری شود.

## 4. شکاف‌های باز زنجیره MTO→MR→PO→انبار (خلاصه از ADR-018 §6-9)

1. **MR editing / rejected-request correction** — وجود ندارد.
2. **PO receipt / discrepancy forms / returns / corrections** — وجود ندارد.
3. **Idempotency token برای ارسال‌های تکراری MR** — وجود ندارد (ارسال تکراری MR جدید می‌سازد).
4. **اتصال خودکار MTO baseline ↔ MR** — عمداً ساخته نشده (MR is not an MTO substitute).
5. **تبدیل واحد canonical end-to-end (ADR-014)** — فقط ذخیره native-unit، بدون rollup واحدی.
6. **Usable-material state rule** — deferred، هیچ‌کدام از received states به‌صورت پیش‌فرض قابل‌مصرف نیست.
7. **انبوه‌سازی (proration) و جمع‌آوری خودکار در Order Gap** — ممنوع؛ allocation صریح با cap.
8. **پوشش MTO برای پدها و stub ends (P-23)** — باز.
9. **قوانین تجمیع MTO چندسندی (§9.2-9.6)** — design accepted, پیاده‌سازی نشده.

## 5. پیشنهاد توقف P3 و گام بعدی متریال

**P3 (Fit-up) متوقف می‌ماند** تا یک تعریف «متریال تمام» توافق شود. بر اساس شکاف‌ها، سه گزینه برای بستن متریال:

**A) Minimal Close — فقط شکاف‌های بحرانی:** تکمیل `P-23` تصمیم + فرم ساده `MTO pad` (یا عدم پوشش) + تثبیت `catalogue adoption` P-25 step 5 روی Laragon. این کمترین کار برای اعلام «متریال بسته برای پایپینگ» است.

**B) Operational Close — MR↔PO↔انبار قابل‌استفاده:** علاوه بر A، پیاده‌سازی `PO receipt + discrepancy` و `return` پایه + اتصال `StockLedger` به Order Gap با قانون `usable` که کاربر بعداً تایید می‌کند (فعلاً defer بماند).

**C) Full Lifecycle Close — MTO↔MR اتصال:** علاوه بر B، پیاده‌سازی قوانین §9.2-9.6 (additive declarations, scope mappings, roll-up provenance) — بزرگ‌ترین اسکوپ، نیازمند طراحی/پیاده‌سازی چندسندی.

> **توصیه فعلی:** گزینه **A** را به‌عنوان تعریف «پایان بخش متریال برای اجازه P3» بپذیریم، و گزینه B را به‌عنوان فاز بعدی مستقل پس از P3 برنامه‌ریزی کنیم — چون P3 (fit-up) از نظر فیلد مستقل از دریافت متریال است ولی `subsystemMaterialStatus()` امروز live است و برای roll-up های بزرگ باید incremental شود (همان نکته HANDOFF).

## 6. تصمیم کاربر 2026-11-23 — ثبت شد

1. **تعریف متریال تمام:** «فعلأ مدلینگ متریال رو تکمیل کنیم» — فوکوس روی تکمیل **مدلینگ متریال** (کاتالوگ + MTO modelling) قبل از هر کار دیگری؛ زنجیره کامل `mto_mr_po` قبلاً انتخاب شده بود ولی اولویت فعلی مدلینگ است.
2. **P-23 (پدها / stub ends):** `defer` — فعلاً تصمیم‌گیری نمی‌شود؛ MTO پدها defer می‌ماند و مانع بستن مدلینگ نمی‌شود مگر بعداً فعال شود.
3. **Laragon gate برای P-25 step 5:** `gate` — تا تأیید Laragon، بخش متریال بسته نمی‌شود (موازی با P3 اجرا نمی‌شود).

> نتیجه: **P3 Fit-up همچنان PAUSED** است. هیچ شاخه `p33`/`fit-up` ساخته نمی‌شود تا مدلینگ متریال تکمیل و روی Laragon تایید شود. `main` در `606649a` (P-32 CLOSED) باقی می‌ماند.

## 7. گام بعدی — تکمیل مدلینگ متریال (بدون P-23)

با توجه به defer شدن P-23 و بسته ماندن gate روی Laragon، کار باقیمانده مدلینگ:

* **P-25 step 5 / P-26 CTPL/PCAT:** کاتالوگ B16.9 پایپینگ در `main@a565369` تا `v1.6.0 628 dims` کامل و روی CI سبز است، ولی adoption روی Laragon و راستی‌آزمایی با نمونه واقعی هنوز `PARTIAL` است — این دقیقاً همان gate مورد نظر شماست و تا `php artisan test` روی Laragon سبز نشود متریال بسته نمی‌شود.
* **MTO modelling (§9.2-9.6):** قوانین تجمیع additive declarations / scope mappings / roll-up provenance در ADR-018 پذیرفته شده ولی پیاده نشده — این‌ها مدلینگ چندسندی MTO هستند و اگر «تکمیل مدلینگ» شامل آن‌ها باشد، باید به‌صورت یک اسلایس جداگانه طراحی/پیاده شود.
* **P-23:** defer شد — هیچ MTO plate/coped برای پدها فعلاً اضافه نمی‌شود.

پیشنهاد اجرایی: یک پلان کوتاه `MATERIAL-MODELLING-COMPLETION` تهیه شود که فقط دو مورد بالا (تأیید Laragon + در صورت نیاز قوانین §9) را به‌عنوان DoD مدلینگ ببندد، بدون ورود به MR editing / PO receipt / usable-stock که بخش عملیاتی procurement هستند و قبلاً defer شده‌اند.
