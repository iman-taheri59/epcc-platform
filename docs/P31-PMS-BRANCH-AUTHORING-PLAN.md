# P-31 — PMS / Branch-Table Authoring UI — Plan (2026-11-22)

Branch: `p31-pms-branch-authoring` from `main@a565369` (P-30 family closed v1.6.0 628).

## 1. Why P-31 is the right next slice (owner chose `p1_pms_ui`)

Piping roadmap §5.1:
> P1 backend/rule resolution IS implemented (classes, rules + EXCLUDE constraint, publish gate,
> branch table + specificity resolver — awaiting runtime verification).
> There is NO branch-rule authoring UI/seeder, and an ungoverned or mismatching branch
> is REPORTED rather than hard-blocked.

Without an authoring surface every new PMS class still requires SQL/`tinker` and the gap/overlap
pad-gate (`ASME B31.3 §304.3.3`) + flange gate (`B16.5-2025`) only run at `publish` time —
the later PCF import (P7) would then import wrong data faster (ROADMAP §8.3).

Closing P1 before P2 (equipment/nozzles) and P7 (PCF import) is the correct order (8.3, 8.4).

IMPROVEMENT-PROPOSALS top still says `p30-reducing-elbows 2 commits ahead` — will be refreshed
to `P-31 OPEN` after this plan.

---

## 2. Inventory — what exists today (read-only)

### Models (`app/app/Models`)
- `PipingClass` — `project_id, company_id, code, name_en/fa, dn_span int4range [from,to), state DRAFT/PUBLISHED, design_pressure_mpa, design_temperature_c, fluid_service_category, published_at/by`
- `PipingClassRule` — `piping_class_id, rule_kind, dn_range int4range [from,to), value jsonb, note_en/fa, source_ref`
  `rule_kind ∈ {PIPE_SCHEDULE, CORROSION_ALLOWANCE, PIPE_MATERIAL, FLANGE_TYPE, ...}` — EXCLUDE gist on `(piping_class_id, rule_kind, dn_range)` half-open, no overlap.
- `PipingClassBranchRule` — `piping_class_id, header_range int4range, branch_range int4range, component_type ∈ {TEE,WELDOLET,SOCKOLET,P2P}, p2p_kind nullable {STUB_IN,STUB_ON}, reinforcement ∈ {NONE,PAD}, pad_thickness nullable, value jsonb {pad_material?}, source_ref, priority int` — overlaps ALLOWED by design, resolves by `specificity-wins` (narrowest footprint first, `priority DESC` tiebreak, `created_at ASC`).

### Service (`app/app/Services/PipingClassService.php` 937 lines, ADR-008)
- `create(project,user,code,nameEn/Fa,spanFrom/To,lang)` — code unique per project
- `setFluidServiceCategory(project,user,class,category,lang)` — `FluidServiceCategory::ALL` (B31.3 §300.2)
- `setDesignBasis(project,user,class,pressureMpa,temperatureC,lang)` — class-level §304.3.3 inputs; per-line columns stay for line-level checks
- `addRule(project,user,class,kind,dnFrom/To,value,lang,noteEn/Fa,sourceRef)` — validates `PIPE_MATERIAL` vs `MaterialReference` (B31.3 Table A-1) with `s_mpa_override/ej_override` + mandatory `p_no/group_no` if outside library (Sec IX); validates `FLANGE_TYPE` vs `FlangeRatingReference` (B16.5-2025), `priority` not used here
- `addBranchRule(project,user,class,headerFrom/To,branchFrom/To,componentType,lang,p2pKind,reinforcement,padThickness,value,sourceRef,priority)` — `P2P` must have `p2p_kind`, others must not; `PAD` requires `pad_thickness>0`, `NONE` must not carry thickness; optional `value.pad_material` only valid on `PAD` and validated same as `PIPE_MATERIAL`; `branchDn ≤ headerDn` enforced later at resolution, not here
- `publish(project,user,class,lang)` — transaction `lockForUpdate`, rejects already-published, null span, no rules, gap per kind (`SELECT dn_span::int4multirange - range_agg(dn_range)`), missing design basis, `validateFlangeRatings` (every FLANGE_TYPE cell rated at design P/T per B16.5), requires `PIPE_MATERIAL` if any branch rules, then `validateBranchPads` (worst-case per cell via `BranchConnectionPadGate::checkCell` over all DN in footprint with `scheduleFor/caFor/materialFor` closures), requires `fluid_service_category`; finally `state=PUBLISHED`
- `ruleFor(class,kind,dn)` / `branchFor(class,headerDn,branchDn)` — `dn_range/header_range @> dn` lookups; `branchFor` throws `BranchLargerThanHeaderException`, orders by footprint size ASC + priority DESC
- Revision helpers: `assertRevisionDraftSafe(specification)` validates schedule overrides vs `pipe-sizes` pack + pad-gate re-check; used by PMS revision flow (ADR-028)

### Gates
- `BranchConnectionPadGate` — `checkCell(pressureMpa,temperatureC,headerDns,branchDns,scheduleFor,caFor,materialFor,reinforcement,padThickness,padMaterial)` runs para 304.3.3 area-replacement (`d1/d2/L4, A1..A4`, weld credit 328.5.4, `min(1,S_pad/S_run)`, mill tolerance `T=0.875·nominal`), returns `PASS/FAIL + violations` per DN pair worst case.
- `FlangeRatingReference` — `groupFor(spec,grade)`, `maxPressureBar(group,ratingClass,temperatureC)`, step rating, throws `OutOfRange` above ladder top.

### Routes/Controllers today
- `PipingLineController` — line register + workspace; no PMS class routes.
- `PipingConfigController` — `GET/POST /projects/{code}/piping/config` (pattern/register) — generic piping config, not class authoring.
- No `PipingClassController`, no `views/piping/classes/*`. Piping model page shows line-issued class snapshot, not authoring.

### Reference packs consumed at authoring time
- `pipe-sizes.ref.json` + `pipe-schedules.ref.json` via `PipeReference` — DN vocabulary, `byDn(nps)`, `hasSchedule(nps,schedule)`, OD/wall
- `b313-materials.ref.json` via `MaterialReference` — `find(spec,grade,psl)` → S(T), Ej, Y/W
- `flange-ratings.ref.json` via `FlangeRatingReference` + `flange-pt-ratings` (cross-checked 4,725 cells)
- `allowable-stress` / `materials` v1.8 for Section IX P-No/Group No transcription

### RLS / auth today
- `TenantContext` (project-bound), `PipingClass` has `project_id+company_id`, checks via `user.company_id`.
- Service re-reads `PipingClass` under RLS before every write (`assertDraft`).

---

## 3. Target — what P-31 will deliver

**Route:** `GET /projects/{code}/piping/classes` — PMS class register (per project, `archived` read-only).

**Per class drills:**
- `GET /projects/{code}/piping/classes/{id}` — detail: header (code/names/span/design basis/fluid category/state), tabs:
  1. **Rules** — table `kind | dn_range | value (schedule/ca/spec+grade/… ) | notes | source_ref` with inline add/edit/delete (DRAFT only). Each add uses `addRule` validation and surfaces the bilingual `ValidationException` message verbatim.
  2. **Branch table** — matrix/grid `header_range × branch_range → type/p2p_kind/reinforcement/pad_thickness(+pad_material)` plus priority editor. Add uses `addBranchRule` with the same PAD thickness invariants (`PAD` ↔ thickness). Overlap is ALLOWED here — UI explains specificity order and shows the resolved winner for any probed DN pair (live `branchFor` preview).
  3. **Publish** — checklist: span, design basis, fluid category, gap per kind, flange gate, branch-material + pad-gate; explicit `Publish` button calls `PipingClassService::publish` in a project-locked transaction; shows gap/violations inline if refused.

**Navigation:** new item `Piping classes` (core, always available when `core` entitled) between `Piping` and `Plant 3D catalog` (or under Piping section). Language `?lang=` preserved. Piping workspace keeps its `PMS class snapshot` display, linking to the class detail.

**Permissions:**
- `DRAFT` → author company members can `create` / `addRule` / `addBranchRule` / `setDesignBasis` / `setFluidServiceCategory` / `publish`.
- `PUBLISHED` → read-only (all violation history stays visible). No `unpublish`.
- `archived` project → read-only for all.
- All writes re-check `TenantContext` + `company_id` like existing piping services.

**Deliberately NOT in P-31:**
- Hard refusal on branch deviation at joint creation (ROADMAP says reported, not blocked)
- PCF upload/preview/commit (P7) — stays read-only parser
- Equipment/nozzle FK upgrade (P2)
- Welding/NDT/Test-pack roll-ups
- Bulk import/Excel generation (future: `B16.9-2018-EPCC-Synthetic-Catalog` already covers spec import)

---

## 4. Design decisions (ADR-008 §9.1 addendum respected)

- Footprint representation stays `int4range [from,to)` (half-open) — UI shows as `DN[from]–[to)` and renders the DN vocabulary from `pipe-sizes` (chips, not free text).
- Branch table vocabulary stays CLOSED: `TEE / WELDOLET / SOCKOLET / P2P`; `P2P` is first-class with `STUB_IN / STUB_ON`; pad thickness mandatory iff `PAD`.
- Mill tolerance `12.5% → T=0.875·nominal` stays in the gate, not in the UI input.
- Design basis stays CLASS-level (pressure MPa + temperature °C) per owner 2026-10-12; per-line columns remain untouched.
- Material P-No/Group No: library materials auto-filled from pack (P-No from Table A-1 + Group from QW/QB-422); outside-library requires both — UI enforces like `assertPipeMaterialValue`.

---

## 5. Implementation plan (unstaged, then PR)

1. **Controller + routes** — `PipingClassController` (`index/show/store/setDesignBasis/setFluidService/updateBranch/publish`) under `auth+tenant` (`project.view` read, `project.piping.manage` write — or reuse `project.edit` if no finer gate exists). Keep existing `PipingConfigController` untouched.
2. **Views** — `resources/views/piping/classes/index.blade.php` + `show.blade.php` inline `partials.shell/sidebar/topbar` (same pattern as `piping/model` + `plant3d/verify`), bilingual `lang/en|fa/piping_class.php`, `xxs` chips for DN ranges, `branchFor` probe widget (two DN inputs → resolved rule).
3. **Navigation** — `Support/Navigation.php` add `project.piping-classes` core item (`/projects/{code}/piping/classes`).
4. **Validation wiring** — reuse `PipingClassService` exceptions; do NOT duplicate EXCLUDE logic in controller — let DB `QueryException` surface as `dn_range` error via `isExclusionViolation`.
5. **Tests** — `Feature/PipingClassAuthoringTest` (PostgreSQL, isolated):
   - create DRAFT, add PIPE_SCHEDULE gap → publish refused with gap message; fix gap → publish passes
   - FLANGE_TYPE under-rated vs design basis → publish refused
   - branch PAD without thickness → 422 `pad_thickness`; NONE with thickness → 422
   - P2P without `p2p_kind` → 422; fitting with `p2p_kind` → 422
   - overlap allowed in branch table; probe returns narrowest + priority winner; `branchDn>headerDn` resolved at `branchFor` throws, not at add time
   - RLS: other company cannot edit; archived project read-only
   - RTL/EN + `?lang=` preserved
6. **Docs** — `ADR-008` §9.1 addendum cross-ref, `IMPROVEMENT-PROPOSALS` P-31 `OPEN → BUILT`, `PIPING-ROADMAP` Phase P1 note flipped to authoring deliverable, `HANDOFF` §P-31 appended (keep unstaged per owner until green).
7. **Packs** — no pack change; `validate_packs.py` stays `All 3+17 valid` (628).

---

## 6. Risks & mitigations

- **EXCLUDE gist overlap error is DB-level (500) if not mapped** → map `QueryException` with `exclusion` → `ValidationException` on `dn_range` (already in service, keep).
- **Branch gate is expensive** (worst-case per DN in footprint) → run only on `publish` and on probe preview (single DN pair), not on every keystroke; show `Validating…` state.
- **Design basis added after rules** → publish gate refuses until present; UI shows checklist with missing items highlighted, not a silent block.
- **Branch-table matrix grows** → paginate at 25 rows, filter by header DN, keep probe widget always visible.

---

## 7. Acceptance for closing P1 (ROADMAP §5.1 restated)

- Create/publish a class and its CLOSED rule vocabulary without SQL;
- Resolve a branch rule by header×branch DN using the ISSUED revision (via snapshot `branchFor` probe);
- Persist declared result/pad with a branch joint; preserve observed kind separately and expose deviation (already exists, stay reported not blocked);
- Pass the targeted rule/joint tests.
- No full-suite claim beyond `PipingClassAuthoringTest` + existing P1 suites; no production deploy claim.

---

## 8. Next action (this session, unstaged)

- Scaffold `PipingClassController` + routes + `Navigation` item + `lang` files + `views/piping/classes/*` skeleton (no DB writes yet) — keep `git status` as `M/ ??` only.
- Await owner `unstaged ادامه بده` / `پوش کن` signal before commit/push — same discipline as P-30.
