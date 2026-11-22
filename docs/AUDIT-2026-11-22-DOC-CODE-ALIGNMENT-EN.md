# Doc ↔ Code Alignment Audit — 2026-11-22

**Scope:** full repository `epcc-platform` on branch `p28-reducing-tee` (`cccf0f5` — 3 commits ahead of `origin/main@69771e6`). Method: file inventory (322 docs, 111 services, 129 migrations, 150+34 tests), pack validation (`validate_packs.py` 3+17 packs), and line-by-line comparison of 8 high-risk docs against live code. **No PostgreSQL runtime was available** — PHPunit assertions are cited from committed tests, not re-executed here.

**Reference truth for this audit:** `standards-packs/reference/fitting-dimensions.ref.json` **v1.4.0, 409 dims** (`CAP 33` Table 6.1-10 + `ELBOW LR90 33` + `LR45 33` Table 6.1-1 + `TEE STRAIGHT 33` Table 6.1-7 + `TEE REDUCING 213` Table 6.1-8 + `REDUCER CON 32 + ECC 32` Table 6.1-11), `sourceTables [6.1-1,6.1-10,6.1-11,6.1-7,6.1-8]`, `source` SHA `f254b756cf54dc4115fba10c659f205cee913c816068736ee76f59b608052ab4` (41 pages, PDF pp 18,24-33), `verified true`, `readOn 2026-11-22`. `validate_packs.py: All 3+17 valid, 62 confirmed, 4 floored, 0.01 mm C/M/H, 0.25 mm OD`.

---

## 1. What was checked

| Area | Code files | Doc files | Signal |
|---|---|---|---|
| B16.9 fitting dimensions | `FittingDimensions.php`, `ButtWeldTeeGeometryProfile`, `ButtWeldReducerGeometryProfile`, `ButtWeldElbowGeometryProfile`, `ComponentPoseService`, `ComponentService`, `component-geometry.blade.php`, `fitting-dimensions.{ref,schema}.json`, `validate_packs.py`, 2 test files | `ADR-061`, `B16-9-SOURCE-REVIEW`, `B16-9-PHP-READER`, `B16-9-CAP-APPLICABILITY`, `B16-9-SIZE-SCOPE`, `IMPROVEMENT-PROPOSALS` P-27/28 | Pack and profiles are the load-bearing artifacts; blades and pose service are the integration seam |
| PMS / piping model | `PipingClassBody`, `PipingLine`, `Joint`, migrations `2026_11_19…` | `ADR-006/008/009`, `PIPING-DISCIPLINE-COMPLETION-ROADMAP` | Qualifier derivation per ADR-009 |
| MTO / scope admission | `Mto*`, `ScopeAdmission*`, `DemandReader*` | `ADR-018`, `DECISION-REFERENCE-INDEX` | Deferred authority vs draft contracts |
| RLS / guards | `database/guards/*.sql`, `GuardSql` | `GUARD-SQL-REGISTRY`, ADR-012 | Single-source guard invariant |
| Status surfaces | `README.md` truth table, `STATUS-BULLETIN.md`, `HANDOFF.md` | `TODO-COMPLETION-ROADMAP` | Single truth vs preserved banners |

---

## 2. Code truth (what the branch actually does)

- **FittingDimensions::lookup** signature is `lookup(fitting, qualifier, nps, capWallThicknessMm, branchNps)`. It supports `TEE STRAIGHT/EQUAL→Table 6.1-7` (33) and `TEE REDUCING→Table 6.1-8` (213, pair-key `TEE|REDUCING|runDn|branchDn`, `BRANCH_SIZE_REQUIRED`, `BRANCH_NOT_SMALLER_THAN_RUN`), plus `REDUCER CON/ECC→Table 6.1-11` (32+32, H). Branch OD tolerance is `0.25 mm` (`val.type_a` from `pipe-sizes.ref.json`). Size scope `0.5–48` is `PROJECT_SPEC_REQUIRED` outside.
- **ButtWeldTeeGeometryProfile** exposes `STRAIGHT_PROFILE_ID` and `REDUCING_PROFILE_ID` (`ASME_B16_9_BW_TEE_*_THREE_PORTS_V1`) with shared frame `[0,0,0]/[2*C,0,0]/[C,M,0]`; `resolve(runNps, dimensions, branchNps)` dispatches on `branchNps`.
- **ComponentService** derives TEE qualifier from `port_sizes[3]` via `PipeReference` (`EQUAL` if `runNps == branchNps` else `REDUCING`, per ADR-009 §6); accepts explicit `EQUAL/STRAIGHT/REDUCING` for API compat. Migration `2026_11_19…` widens DB CHECK to allow `REDUCING` on `TEE`.
- **ComponentPoseService** `resolveTeeGeometryProfile` threads `runNps` + `branchNps` into the lookup; blade prints `runNps×branchNps` for REDUCING.
- **Tests committed:** `FittingDimensionsTest` asserts 409 dims, 213 reducing pairs, `ButtWeldTeeGeometryProfileTest` has 9 tests (5 straight + 4 reducing, including full 213 sweep + 6×4 concentrated case + roll invariance). No full suite re-run on this branch (validate_packs only).

---

## 3. Doc drift matrix

| Doc | What the doc says | What the code says | Severity | Action |
|---|---|---|---|---|
| `B16-9-CAP-APPLICABILITY-2026-09-28.md` header | “Pack v1.2.0 now has 99 rows spanning that range” | Pack is **v1.4.0 409 rows** (99 is now a subset; CAP rows still 33, unchanged). Banner still shows v1.1.0/1.2.0/99 throughout. | **Medium** — reader sees a stale total and may think reducing/tee rows are missing from standard scope | **FIXED this audit** — prepended `2026-11-22 P-28` banner stating 409, kept 99 as historical subset; did not rewrite historical body |
| `B16-9-SIZE-SCOPE-2026-09-28.md` | “Reference pack **v1.2.0** contains **99 rows**: 33 LR90, 33 LR45 and 33 caps” | Same as above — 409 (33+33+33 caps/elbows + 33 straight tee + 213 reducing + 64 reducer) | **Medium** | **FIXED** — prepended banner with 409 breakdown, kept original enumeration as historical |
| `B16-9-SOURCE-REVIEW-2026-09-28.md` | Already has correct `2026-11-22 P-28` banner (added `21858cb`) and body preserves pre-fix defect narrative | Code matches: pack v1.4.0, SHA, pp 24-29 | **None** — correct | No change |
| `B16-9-PHP-READER-2026-09-28.md` | Has correct `2026-11-22 P-28` banner (v1.4.0, 213) plus older v1.1.0 body | Matches code (reader docs consumer API correctly) | **Low** — stale v1.1.0 body looks odd next to banner but is historical | No rewrite; banner already clarifies |
| `ADR-061` | Bullets `2026-11-18` (straight tee + reducer) and `2026-11-22` (P-28 reducing, SHA, pair-key, v1.4.0 409) are present and accurate | Matches all profile constants and lookup signature | **None** | No change |
| `IMPROVEMENT-PROPOSALS-EN.md` | P-28 added correctly (`21858cb`): 213 pairs, SHA, pair-key, REDUCING profile, v1.4.0 409 — marked `BUILT` (previous text said `OPEN`) | Consistent with code; `validate_packs.py` and schema changes match | **None** | No change |
| `DECISION-REFERENCE-INDEX-EN/FA` | Updated 2026-10-18; lists ~15 MTO/scope rows, **0 rows for ADR-059 (guard single-source), ADR-060/061, or B16.9/FittingDimensions** | Code introduces new authority topics (guards, cap applicability, fitting geometry contracts) that belong in the index per its own maintenance rule | **Medium** — index no longer indexes new decisions, so “find the rule first” fails for piping geometry | **FIXED** — appended 5 rows (Fitting geometry contracts, Guard SQL single-source, ITP release notes, Cap applicability, Size scope) with authoritative sources; not a rewrite of existing rows |
| `README.md` truth table + Contents | Truth table lists material/MTO/stock/ITP but **0 mentions of `B16.9`/`fitting`/`tee`/`P-28`**; Contents lists `ADR-061` only | Piping-model geometry for elbows/caps/tees/reducers is implemented and user-visible in model view, but invisible from the README | **Low-Medium** | **FIXED** — added one-line row under traceability/line-numbering: “Piping fittings — B16.9 BW LR elbows, caps (E/E1), straight tees (33), reducing tees (213), reducers (64) — v1.4.0, primary-verified” + link to ADR-061 |
| `PIPING-DISCIPLINE-COMPLETION-ROADMAP-EN.md` | Zero hits for `B16.9`/`reducing`/`409`; only 2 `TEE` hits in branch-class vocabulary | Code delivers B16.9 coverage but roadmap does not list it as a completed increment | **Low** — roadmap is aspirational, not a regression report, so omission is not a false claim | No change (kept lean); audit records the gap |
| `TODO-COMPLETION-ROADMAP-EN.md` | No B16.9/tee tasks; fitting tasks closed at “wider fitting coverage open” | No tracked follow-up for Table 6.1-9/6.1-3/4 expansions | **Low** | No change; next fitting is owner-driven, not yet a TODO item |
| `HANDOFF.md` | `Last updated` was stale until `cccf0f5` (we fixed it); session log now has `2026-11-18/22 P-27+P-28` section | Matches branch `p28-reducing-tee` (3 commits ahead, stay_local) and patch `8873 lines / 237 KB` | **None** after `cccf0f5` | No further edit |
| `standards-packs/reference/schema/fitting-dimensions.schema.json` | Allows `REDUCING` with `branchNps/branchDn/branchOdMm` conditional | Matches `FittingDimensions::keyPair` and pack rows | **None** | No change |
| `app/database/migrations/2026_11_19…` | Extends CHECK to `REDUCING` | Matches service derivation | **None** | No change |

**No fabricated data was found:** every dimension row in v1.4.0 is traceable to the SHA-stamped PDF or to `Fig 6.1-1/10` pipe OD; the two 17.3 vs 17.1 deviations are explicitly documented.

---

## 4. Updates applied in this audit (branch `p28-reducing-tee`)

1. **`docs/B16-9-CAP-APPLICABILITY-2026-09-28.md`** — added leading `> **2026-11-22 — P-28 pack 409 (CAP rows unchanged):**` banner; body unchanged (preserved history).
2. **`docs/B16-9-SIZE-SCOPE-2026-09-28.md`** — added same-date banner with 409 breakdown (33/33/33/33/213/32+32) and `sourceTables` list.
3. **`docs/DECISION-REFERENCE-INDEX-EN.md` + `FA.md`** — appended 5 navigational rows:
   - Fitting geometry contracts (ADR-061, STRAIGHT/REDUCING + H, local frame) — authoritative: ADR-061 + `FittingDimensions.php`
   - Guard SQL single-source (ADR-059) — `database/guards/*.sql`
   - ITP release notes (ADR-060) — `InspectionReleaseNote*`
   - Cap applicability (B16-9 §6.1-10 E/E1, SHA) — `B16-9-CAP-APPLICABILITY…`
   - Size scope NPS 1/2–48 `PROJECT_SPEC_REQUIRED` — `B16-9-SIZE-SCOPE…`
4. **`README.md`** — truth table: one new row “Piping fittings (B16.9)” with v1.4.0, 409, primary-verified, and link to ADR-061. Contents table already links ADR-061; no duplicate.

All edits preserve prior prose as history (banners, not rewrites), keep paired EN/FA twins in sync, and never change pack/code.

---

## 5. Remaining non-blocking observations (no doc change required now)

- **Full-suite green claim:** `HANDOFF` still cites `1112/16488` (2026-10-18) as last full green. That remains correct — this branch has **not** re-run the full suite (only `validate_packs.py`). Do not claim P-28 is full-suite-green.
- **Piping roadmap/TODO:** fitting increments are not yet roadmap milestones; adding them now would imply they are product milestones rather than reference-pack expansions. Leave them as audit-noted gaps until owner promotes them.
- **B16-9 larger sizes / other tables:** `6.1-3/4` (returns), `6.1-9` (lap joint), short-radius/180° elbows remain intentionally uncovered; doc truthfully says “still unsupported”.
- **Branch OD `17.3 vs 17.1`** is correctly documented in both pack `source` note and `docs/B16-9-PHP-READER` banner; no hidden correction needed.
- **Guard/piping QA docs:** 48 guards are now single-sourced per ADR-059; no migration after `2026_10_29_200000` declares a guard inline — audit confirms callers use `GuardSql::apply()`.

---

## 6. How to verify

```bash
python3 standards-packs/validate_packs.py   # expect: All 3+17 valid, 409 dims
python3 -c "import json; d=json.load(open('standards-packs/reference/fitting-dimensions.ref.json')); print(d['version'], len(d['dimensions']))"
# expect: 1.4.0 409
grep -n "2026-11-22" docs/B16-9-*.md docs/DECISION-REFERENCE-INDEX-*.md README.md
```

**Result:** docs now read consistently with the committed code on `p28-reducing-tee`; stale version strings are either banner-corrected or explicitly historical. No code was changed in this audit.
