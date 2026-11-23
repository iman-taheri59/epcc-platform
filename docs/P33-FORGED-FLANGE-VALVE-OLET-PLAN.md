# P33 — تکمیل مدلینگ کامپوننت‌های پایپینگ (فورج / فلنج / ولو / OLET) — پلان

> **دستور:** 2026-11-23 کاربر — «همون کارهایی که برای فیتینگ‌های butt weld انجام دادیم روی بقیه کامپوننت‌های پایپینگ باید انجام بشه، شامل فورجینگ فیتینگ‌ها، فلنج‌ها، ولوها و oletها» — ادامه الگوی P-28..P-30 (B16.9) روی ۴ خانواده باقیمانده. P3 همچنان **PAUSED** (HANDOFF 2026-11-23) تا متریال/مدلینگ بسته شود.

**مبنای قبلی:** `main@606649a` P-32 CLOSED (2588 green CI #204) — `fitting-dimensions v1.6.0 628 dims` همه ۱۱ جدول B16.9 (6.1-1..11) با `validate_packs All 3+17 valid` و هندسه pose برای `PIPE/NIPPLE/CAP/ELBOW/TEE/REDUCER/RETURN/STUB` بسته شد. `ADR-061` صریحاً می‌گوید: `BUILT for B16.9 piping, PARTIAL for broader discipline CTPL/PCAT`.

---

## 1. وضعیت فعلی — چی هست، چی نیست

| خانواده | پک مرجع موجود | هندسه/pose | مدلینگ کامپوننت | شکاف |
|---|---|---|---|---|
| **B16.9 BW** | ✅ `fitting-dimensions v1.6.0` 628 dims، ۱۱ جدول primary-verified SHA `f254b756…052ab4` | ✅ همه ELBOW/TEE/REDUCER/RETURN/STUB via `ButtWeld*Profile` + `ComponentPoseService` | ✅ placeable، پورت‌ها + `PortCompatibility` + branch table | **تمام** |
| **B16.11 فورج SW/THD** | ⚠️ فقط زانویی `forged-fitting-elbow-dimensions v1.0.0` 63 dims (Table 1.1.1-1 + 6.1-1 SW + 6.1-3 THD، SHA `5fb9295…0664`) — فقط ۴۵°/۹۰° دو سر | ⚠️ فقط `ForgedFittingElbowGeometryProfile` (SW-A/J، THD-A/C) | ⚠️ `ComponentService` فقط همین زانویی را می‌شناسد؛ بقیه فورج (TEE/CROSS/COUPLING/HALF-COUPLING/CAP/PLUG/BUSHING/UNION) نه پک دارد نه پروفایل | **باقیمانده فورج = بزرگ‌ترین شکاف** |
| **فلنج B16.5 / B16.47** | ⚠️ `flange-ratings`, `flange-pt-ratings`, `flange-bolting` موجود (B16.5-2025 ریتینگ و بولتینگ) ولی **ابعاد فلنج** (OD, thickness, bolt circle, hub) به‌صورت pack هندسی مثل B16.9 وجود ندارد | ❌ فلنج pose ندارد — کامپوننت ۲ پورت `BW/FL` است ولی طول/ضخامت از pose نمی‌آید؛ فقط `FLANGE_TYPE` در `PipingClass` و warning ریتینگ روی `equipment/show` | ⚠️ template `FLANGE [WN,SO,BL,SW,THD,LJ]` + `GASKET/BOLT` موجود، قابل place | **پک ابعاد هندسی + اتصال طول اسپول/MTO مانده** |
| **ولو B16.10 / B16.34** | ⚠️ `valve-face-to-face v1.1.0` 1833 dims (B16.10-2022 فولاد، A/B/D/E) + `valve-construction v1.11.0` + `valve-pt-ratings` موجود | ❌ طول valve به pose وصل نیست — valve مثل فلنج بدون پروفایل هندسی مانده | ⚠️ template `VALVE [GATE,GLOBE,BALL,CHECK,...]` + `CONTROL_VALVE` موجود، directional | **پک موجود است ولی integration مثل B16.9 نشده** |
| **OLET MSS SP-97** | ❌ هیچ `olet-*.ref.json` وجود ندارد — `grep MSS/SP-97` صفر | ❌ هندسه olet (WELDOLET/SOCKOLET/THREDOLET/ELBOLET/NIPOLET) از `FittingDimensions` نمی‌آید؛ فقط `OLET` به‌عنوان قطعه شاخه با `JointService::joinOletToWall` موجود است | ⚠️ template `OLET` موجود، branch table آن را می‌شناسد (P-31) | **پک کاملاً جدید لازم است** |

> نتیجه مدیریتی: B16.9 به‌عنوان **مرجع الگو** بسته است؛ ۴ خانواده دیگر باید **دقیقاً همان ۴ گام** را طی کنند، نه میان‌بُر.

---

## 2. الگوی اجرا — تکرار عین P-28..P-30 (بدون ابداع جدید)

برای هر خانواده `X`:

1. **Primary verification** — PDF اصلی خریداری‌شده (خارج از git) → `pypdf` استخراج → `/tmp/table_X.txt` تمیز → مقایسه ۰.۰۱mm برای ابعاد خطی، ۰.۲۵mm برای OD (همان سیاست P-28). ثبت `source.sha256`, `sourcePdfSha256`, `readOn`, `printed pp / PDF pp`.
2. **Reference pack** — `standards-packs/reference/X.ref.json` + `schema/X.schema.json` + `validate_packs.py` (همان `check_reference_schema/integrity` — ۳+۱۷). نسخه‌بندی `v1.x.0`، `sourceTables` صریح، `notBuiltYet` به‌روزرسانی.
3. **Geometry profile** — `app/Support/Reference/XDimensions.php` (reader singleton memoised) + `app/Services/XGeometryProfile.php` با `PROFILE_ID` نسخه‌دار، `resolve()` که فقط ردیف exact را می‌دهد و خارج از جدول `UNRESOLVED` برمی‌گرداند (هیچ interpolation/extrapolation).
4. **Pose / Service integration** — `ComponentService` (اعتبارسنجی sizeRule/qualifier، derivation خودکار مثل `EQUAL/REDUCING` برای tee) + `ComponentPoseService` (resolveProfile + fingerprint/hash + STALE/UNRESOLVED) + `migration` برای CHECK جدید + نمایش `component-geometry.blade.php` + `Plant3D synthetic` در صورت نیاز.
5. **Tests** — `XxxDimensionsTest` (sweep همه ردیف‌های pack) + `XxxGeometryProfileTest` (نمونه + missing-row UNRESOLVED) + HTTP/Feature برای place/pose/RLS. تلرانس‌ها همان P-30.

هیچ‌کدام با `UPDATE` تاریخ را بازنویسی نمی‌کند؛ `STALE` نمایش داده می‌شود.

---

## 3. اسکوپ پیشنهادی — ۴ اسلایس جدا (هرکدام PR جدا، قابل Laragon-verify)

### اسلایس A — B16.11 فورج کامل (اولویت ۱)
* **چرا اول:** مستقیم‌ترین ادامه B16.9 — فورج هم «فیتینگ» است و بیشترین کمبود پک را دارد.
* **PDF مورد نیاز:** `ASME B16.11-2021` کامل (قبلاً SHA `5fb9295…` فقط برای زانویی استفاده شد) — جداول باقیمانده: `Table 6.1-2/4/5…` برای `TEE, CROSS, COUPLING, HALF COUPLING, CAP, PLUG, BUSHING, UNION` (عناوین دقیق از فهرست B16.11 استخراج می‌شود — نام جدول حدس زده نمی‌شود).
* **Pack جدید/توسعه:** یا `forged-fitting-dimensions.ref.json` تجمیعی (الگوی `fitting-dimensions` برای B16.9) یا توسعه همین `forged-fitting-elbow-dimensions` به `forged-fitting-dimensions` با `coverage` جدا برای هر شکل — تصمیم در زمان استخراج جدول.
* **Profile:** یک `ForgedFittingTeeProfile` / `CouplingProfile` / `CapProfile` جدا (مثل `ButtWeldTee` جدا از `Elbow`) — هرکدام `PROFILE_ID` جدا.
* **تعداد:** از روی B16.11-2021 انتظار ~۱۵۰-۲۰۰ ردیف جدید (تخمین؛ عدد دقیق پس از استخراج).

### اسلایس B — OLET MSS SP-97 (اولویت ۲)
* **PDF:** `MSS SP-97-2019` (Integrally Reinforced Forged Branch Outlet Fittings — WELDOLET/SOCKOLET/THREDOLET/ELBOLET/NIPOLET) — این پک **وجود ندارد** و کاملاً جدید است.
* **Pack:** `olet-dimensions.ref.json` (ابعاد reinforcement, bore, height) — منبع باید primary باشد، نه کاتالوگ Bonney Forge.
* **Profile:** `OletGeometryProfile` — چون OLET روی بدنه هدر می‌نشیند (`attachesToBody=true`)، هندسه آن مثل elbow دو سر نیست؛ pose آن باید با `header pipe pose` ترکیب شود (همان نکته ADR-061: wall-surface geometry فعلاً UNRESOLVED).

### اسلایس C — فلنج B16.5 (+ B16.47 برای NPS>24)
* **PDF:** `ASME B16.5-2025` جداول ابعاد فلنج (WN/SO/BL/SW/THD/LJ) + `B16.47-2017 Series A/B` برای سایز بزرگ.
* **Pack:** `flange-dimensions.ref.json` (OD, thickness, hub, bolt circle, تعداد/سایز پیچ) — جداگانه از `flange-ratings` فعلی (ریتینگ ≠ ابعاد).
* **Profile:** فلنج هندسه خم ندارد — پروفایل آن «طول اسپول» است: ضخامت فلنج + طول gasket + engagement. باید صریح تصمیم بگیریم آیا فلنج مثل `PIPE` با `ComponentPoseService` pose می‌گیرد یا فقط طول take-out حساب می‌شود (توصیه: دومی — ساده‌تر و مطابق MTO).

### اسلایس D — ولو B16.10/B16.34
* **پک موجود:** `valve-face-to-face 1833 dims` + `valve-construction` + `valve-pt-ratings` — اینجا **استخراج جدید لازم نیست**، ولی **integration لازم است**: طول A/B/D/E باید در pose/اسپول/MTO مثل B16.9 استفاده شود.
* **Profile:** `ValveGeometryProfile` که `B16.10` A/B را به‌عنوان فاصله `FL-FL` یا `BW-BW` می‌دهد (فیسینگ adjustment جدا، مثل Note پک: 1.5mm RF برای 150/300).
* **وابستگی:** ولوها `isTagged` و `directional` هستند — باید با `equipment` یا `PMS VALVE_TYPE` هم‌خوانی داشته باشند، نه فقط طول.

---

## 4. تصمیمات باز (قبل از شروع هر اسلایس)

1. **ترتیب:** پیشنهاد `A → B → C → D` (فورج → OLET → فلنج → ولو) — فورج و OLET بیشترین خلاء پک را دارند. آیا همین ترتیب بماند یا فلنج/ولو زودتر؟
2. **منبع PDF:** B16.11 قبلی داریم (SHA `5fb929`), B16.10/فورج موجود است؛ برای MSS SP-97 و B16.5/B16.47 ابعاد، PDF خریداری‌شده دارید یا باید تهیه شود؟ بدون PDF اصلی هیچ transcription انجام نمی‌شود (قانون P-28).
3. **Pack شکل:** `forged-fitting` را به‌صورت یک pack تجمیعی بسازیم یا هر شکل پک جدا؟ (توصیه: یک `forged-fitting-dimensions` مثل `fitting-dimensions`).
4. **فلنج pose:** آیا می‌خواهید فلنج/ولو طول اسپول را در هندسه محاسبه کنند یا فقط MTO/وزن؟ (تاثیر روی `ComponentPoseService`).

---

## 5. معیار پذیرش هر اسلایس (مثل P-30)

* همه جداول از PDF اصلی با ۰.۰۱/۰.۲۵mm بدون mismatch.
* `python standards-packs/validate_packs.py` → `All 3+17 valid` با dims جدید.
* `schema` + `validate_packs` قوانین kind/pair-key/branchOD را پوشش دهد.
* `ProfileTest` sweep همه ردیف‌ها + `UNRESOLVED` برای خارج جدول.
* `php -l` + `ComponentService` derivation + `ComponentPoseService` fingerprint/STALE.
* **Laragon:** `php artisan test --filter=XxxGeometryProfileTest,XxxDimensionsTest` سبز (بدون ادعای full-suite تا CI).

---

## 6. گام بعدی

با تایید این پلان، اسلایس **A (B16.11 فورج کامل)** روی شاخه `p33-forged-fittings` از `main@606649a` شروع می‌شود — مرحله ۱ استخراج جداول باقیمانده B16.11 از همان PDF `5fb929…` و تهیه table list دقیق.

هیچ کدی تا تایید ترتیب/منبع نوشته نمی‌شود. P3 همچنان pause است.
