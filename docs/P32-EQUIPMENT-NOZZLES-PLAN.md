# P-32 — Equipment / Nozzles — Line Termination — Plan (2026-11-23)

Branch: `p32-equipment-nozzles` from `main@8e0b437` (P-31 P1 CLOSED `main@e9c0366` + docs `8e0b437`, PMS class authoring 2581 green, `validate_packs` 628).

## 1. Why P2 is the right next slice

Piping roadmap §5.2 / ADR-010 §3 / HANDOFF 2026-11-23 next slice:
> **P2 Equipment / Nozzles** — minimal equipment register + `equipment_nozzles` + nozzle ports + line endpoint FK + nozzle schedule + port compatibility

P1 closed the PMS validator so PCF import will not import wrong data faster (ROADMAP §8.3). The next cheapest field error is **flange rating mismatch at an equipment nozzle discovered at bolt-up with the crane hired**. Piping lines still terminate at free-text `from_ref`/`to_ref` (migration 2026-09-15 comment `Free text until equipment exists (phase 3b)`), so the nozzle schedule says `UNCONNECTED` and no query can answer `which lines land on V-101?`. Closing P2 before P3 (fit-up) and P7 (PCF `END-CONNECTION-EQUIPMENT` resolution) is the correct order.

Decisions required before coding (ROADMAP §5.2, ADR-010 §6) — resolved here for this slice:

1. **Tag uniqueness: per project (chosen).** Migration `equipment_project_tag_unique` is `(project_id, tag_number)`. Per-facility was recommended in the roadmap, but equipment already sits on `subsystem_id → facility_id` and a V-101 on two plants with the same project code would already be ambiguous for the nozzle schedule report. Per-project keeps the report and `project_piping_config` simple and matches the existing `UNIQUE` and `PortCompatibility` scope. A per-facility tightening can be added later without migrating historical tags — not now.
2. **Instrument register: deferred.** In-line instruments (control valves, flow meters, orifices) remain tagged components in the piping model. No new register this slice.
3. **Tag creation: entered/imported + pattern validation (chosen).** Tags come from the P&ID — not allocated by the system. Validation is `required|min:2|max:64 + trimmed + CHECK length>=2 + per-project UNIQUE + pattern `^[A-Z0-9][A-Z0-9\-\.]*[A-Z0-9]$` (upper-case, digits, hyphen/dot, at least 2 chars, no leading/trailing hyphen). Same pattern applies to `equipment_nozzles.tag` (`N-1` style). No auto-numbering.

IMPROVEMENT-PROPOSALS top currently says `P-31 BUILT Phase P1 CLOSED` — will be refreshed to `P-32 OPEN` after this plan.

---

## 2. Inventory — what exists today (built in 2026-11-04..10)

### Schema / models
- `equipment` (`project_id, company_id, subsystem_id FK, tag_number UNIQUE(project_id,tag_number), equipment_type ∈ 8, name_en/fa, service_description, design_* / operating_*, design_code, material_spec, insulation_type, weight_*_kg, po_item_id, vendor_company_id, datasheet/ga docs, external_ref, state ∈ 5, created_by`) — `equipment_shape` CHECK + RLS 3 policies + `epcc_guard_equipment` guard — migration `2026_11_04_100000`.
- `equipment_nozzles` (`project_id, company_id, equipment_id FK CASCADE, tag UNIQUE(equipment_id,tag), nozzle_type ∈ 7, nps_label/decimal/dn, end_type FL/BW/SW, rating, facing, schedule, wall_thickness, elevation, orientation, is_spare, datasheet_ref, external_ref, created_by`) — `nozzle_shape` CHECK + RLS + guard.
- `ports` discriminated owner: `owner_kind ∈ {COMPONENT,NOZZLE}`, `component_id / nozzle_id` nullable, `FOREIGN KEY nozzle_id → equipment_nozzles CASCADE`, `UNIQUE (nozzle_id,seq) WHERE nozzle_id IS NOT NULL`, CHECK `exactly one owner`. Nozzle ports created by `EquipmentService::declarePort()` via `PipeReference::resolveLabel()` (label → decimal) so `ports_size_pair_complete` is not violated.
- `piping_lines` (`from_ref`, `to_ref` free text nullable) — NO `from_nozzle_id / to_nozzle_id` yet. That is the gap this slice fills.

### Services
- `EquipmentService` (303 lines, ADR-010 §3): `allows()` on `equipment.maintain` (employer_rep, project_manager, consultant, mc_supervisor — withheld from qc_inspector/site_engineer, see `EquipmentRegisterTest`), `register()` (equipment + `nozzles_count` + `can_maintain`), `equipment()` (item + `nozzleSchedule()` + `can_maintain`), `nozzleSchedule(equipmentId)` — `SELECT n LEFT JOIN ports LEFT JOIN joints LEFT JOIN other ports LEFT JOIN components LEFT JOIN piping_lines` → `connected_line` + derived `is_open_end = connected_line IS NULL && !is_spare`, `create()` (validated, subsystem must belong to project, `actingAs` with `epcc.result_actor_id`), `addNozzle()` (validates tag/nozzle_type/size, declares port), `declarePort()`, `actingAs()` (TenantContext + actor), `validated()` (trim + subsystem check).
- `PipingLineService` (ADR-006): `create/register` (numbering engine + `designAttributes` including `from_ref/to_ref`), `confirmAfc`, no nozzle FK handling yet.
- `JointService` (ADR-006 §5, §14-15): `join(Port $a, Port $b)` sorts pair, `lineFor()` derives `piping_line_id` from the side that has a line (nozzle has no line), so pipe-to-nozzle joints are already possible through `joints(port_a_id,port_b_id)` with no joint-table change — proven by `EquipmentNozzleTest` + `JointBoundaryTest::test_case_4_a_pipe_joins_an_equipment_nozzle`.
- `PortCompatibility` (ADR-006 §5.4): pure function `evaluate(Port $a, Port $b) → Verdict` checks `size_decimal` equality (fatal), `end_type` compatibility (INVALID/WARNING), `schedule` → wall thickness via `PipeReference` (WARNING if wall differs). **Does NOT check `rating`/`facing`** — flange rating mismatch is the expensive error this slice should make visible; it is currently invisible until bolt-up.

### Controllers / routes / views / navigation
- `EquipmentController` (4 actions: `index/show/store/storeNozzle`, `TenantContext::runAs`, ValidationException passthrough) under `auth+tenant` (`equipment.maintain` write, `project.view` read).
- Routes in `web.php`: `GET /projects/{code}/equipment` + `POST .../equipment` + `GET .../equipment/{id}` + `POST .../equipment/{id}/nozzles` (uuid).
- Views `equipment/index.blade.php` 130 lines + `show.blade.php` 159 lines inline `partials.shell/sidebar/topbar`, bilingual, `is_open_end` pills (`UNCONNECTED` / `SPARE`).
- `Support/Navigation.php` item `project.equipment` (`qaqc`, `Equipment & nozzle schedule`) next to `project.piping-classes`.
- `PipingLineController` + `piping/index.blade.php` + `piping/workspace.blade.php`: line register + AFC gate, still free-text `from_ref/to_ref` with no nozzle selector.

### Tests (green on CI)
- `EquipmentNozzleTest` (9 tests/17 assertions, §3.6): proves `ports` FK + `joints` needs no discriminator, pipe-to-nozzle joint, line-spanning refusal, both-nozzles refusal, guard codes.
- `EquipmentRegisterTest` (13+ tests, §3.7-3.8): register read/write gates (`equipment.maintain`), `addNozzle` declares port, two-nozzles refusal `both_ends_are_nozzles`, foreign subsystem 422 `subsystem_not_found`, `weldLineToNozzle` via `JointService::join`, `nozzleSchedule` `is_open_end` + `connected_line` naming, cross-line `JT_LINE_MISMATCH` / `JT_NO_LINE_SIDE` DB guards, project scoping.

### Reference data
- `pipe-sizes` + `pipe-schedules` via `PipeReference` used by `declarePort` for decimal derivation.

---

## 3. Target — what P-32 will deliver

**Migration** `2026_11_04_100001_add_piping_line_nozzle_endpoints.php` (after `add_equipment_and_nozzles`):
- `piping_lines.from_nozzle_id` + `to_nozzle_id` `uuid NULL` `FK → equipment_nozzles(id) ON DELETE SET NULL` (a line outlives a nozzle deletion at register level; no cascade).
- `CHECK from_nozzle_id <> to_nozzle_id` when both set.
- Partial unique not needed — a nozzle may terminate many lines (header).
- Index `piping_lines(project_id, from_nozzle_id)` + `to_nozzle_id`.
- **No backfill** — existing `from_ref/to_ref` rows keep their text. Endpoints are nullable by design.

**Model** `PipingLine`: `fillable from_nozzle_id, to_nozzle_id`, `casts`, relations `fromNozzle() / toNozzle() → EquipmentNozzle`, scopes not needed.

**Service** `PipingLineService`:
- `create()` / `register()` + new `updateEndpoints(PipingLine $line, User $actor, ?string $fromNozzleId, ?string $toNozzleId)` (also called by `create` path). Each non-null id is validated: `equipment_nozzles.project_id === piping_lines.project_id` + `TenantContext` (RLS already scopes, but explicit check gives 422 with field error, not 404), nozzle belongs to same project, and `from_nozzle_id != to_nozzle_id`. On success, update `from_nozzle_id/to_nozzle_id` together with `from_ref/to_ref` retention: if a nozzle is chosen, the corresponding `*_ref` is **cleared** (or kept as fallback? Decision: **clear** when FK is set, so `nozzleSchedule` and `SELECT` use one source; free-text remains only when FK is null for "future package X"). Design condition attributes untouched.
- `nozzleSchedule` already reads via joints; line endpoints are a second, independent termination layer (a line has two ends, independent of how many joints weld to its nozzle port). No duplication.

**Controller** `PipingLineController`:
- `store` validates `from_nozzle_id`/`to_nozzle_id` `nullable|uuid|exists:equipment_nozzles,id` + service-level project check. Keep `from_ref/to_ref` `nullable|string|max:255` — but if `from_nozzle_id` is present, `from_ref` is ignored/cleared.
- New endpoint: `POST /projects/{code}/piping/{lineId}/endpoints` → `updateEndpoints` (DRY with `store`). Also allow the register create form to post nozzle selectors directly.

**Views**:
- `piping/index.blade.php` (register): new table columns `From` / `To` showing `fromNozzle→equipment.tag_number:nozzle.tag` or `from_ref` fallback + pill `—` if empty; create form adds two `<select>` for nozzles grouped by equipment (optgroup) sourced from `EquipmentService::register()` (or a lightweight `nozzleOptions(project)`). Bilingual labels preserved, `?lang=` carried.
- `piping/workspace.blade.php` (optional detail): show endpoints likewise if time allows — otherwise register is enough for P2 acceptance.

**Navigation / langs**: no new nav item — endpoints are part of the existing piping register. Add `lang/en|fa/piping_line.php` strings for endpoint errors (`from_nozzle_not_found`, `same_nozzle`, etc.) and reuse `equipment.*` where possible.

**Port / rating gap (small, high-value)**: extend nozzle schedule row to surface flange rating mismatch as a WARNING without refusing the joint. Implementation: when `nozzleSchedule()` finds a `connected_line`, load the joint's verdict via `PortCompatibility` if the other side end is `FL` (or add lightweight `rating`/`facing` comparison in service: `rating_mismatch` when both non-null and not equal, or `facing_mismatch`). Display `⚠ rating mismatch` pill next to `connected_line`. This catches `6" 300# RF nozzle ↔ 6" 150# RF flange` at model-entry time, not bolt-up — the exact ADR-010 §3.4 row.

**Permissions / RLS**:
- All writes re-check `TenantContext::runAs(actor.company_id)` + `project_id` scoping + `epcc_project_is_writable` (via `ProjectArchiveService::assertWritable` in `PipingLineService`). No new policy on `piping_lines` — column is nullable and `equipment_nozzles` RLS already guards the nozzle rows. A user who can read the register can see endpoints; only a user who can create/update lines may set them (same gate as `from_ref`).

**Deliberately NOT in P-32**:
- Hard refusal on rating mismatch (P2 is reported WARNING, not blocked — matches P1 branch deviation philosophy).
- Instrument register.
- PCF import resolving `END-CONNECTION-EQUIPMENT` to nozzles (P7).
- Floating `from_ref/to_ref` pattern validation beyond existing `max:255`.
- Per-facility unique tag migration (deferred).

---

## 4. Design decisions (ADR-010 §6 resolved)

- Tag uniqueness stays **per project** (`UNIQUE(project_id,tag_number)`). Per-facility would require `facility_id` on `equipment` or a join through `subsystem.facility_id`, a heavier migration for no current multi-plant project with colliding tags. Revisit if a project actually carries two plants with `V-101` on both.
- Tag pattern stays `^[A-Z0-9][A-Z0-9\-\.]*[A-Z0-9]$` (2..64, upper-case, digits, hyphen/dot, trimmed). Lower-case input is upper-cased at `validated()` for forgiveness.
- Nozzle endpoint FK is **nullable SET NULL** on delete — a line is not deleted when a vessel is replanned.
- When a nozzle FK is set, the corresponding free-text `*_ref` is **cleared** (the nozzle is the truth; keeping both would let them diverge). When FK is nulled, `*_ref` may be used for "future package X".
- Rating/facing check is **warning-level, read-only** in schedule — same philosophy as `PortCompatibility::WARNING` for schedule mismatch. No service refusal in `updateEndpoints`.

---

## 5. Implementation plan (unstaged, then PR)

1. **Migration + model** — `from_nozzle_id/to_nozzle_id` uuid nullable FK + CHECK + indexes; `PipingLine` fillable + `belongsTo` relations.
2. **Service wiring** — `PipingLineService::updateEndpoints()` + `create()` nozzle handling, project-scoped validation, `nozzleOptions()` helper.
3. **Controller + routes** — validate `from_nozzle_id/to_nozzle_id` in `store`, add `POST /piping/{lineId}/endpoints` → `updateEndpoints`; keep `from_ref/to_ref` alongside.
4. **Views** — `piping/index.blade.php` columns + create-form nozzle selectors (optgroup by equipment); `workspace.blade.php` endpoint display if small.
5. **Schedule warning** — `EquipmentService::nozzleSchedule()` enriches `connected_line` rows with `rating_warning` / `facing_warning` when `PortCompatibility` or rating compare says mismatched; view shows pill.
6. **Tests** — `Feature/PipingLineEquipmentEndpointTest` (isolated PG):
   - create line with `from_nozzle_id` → endpoints persisted, `from_ref` cleared; get shows nozzle tag
   - `to_nozzle_id` from another project → 422
   - same nozzle both ends → 422
   - free-text fallback still works when FK null; update endpoints from free-text to FK and back
   - archived project read-only (inherits `assertWritable`)
   - RLS: other company cannot set endpoint
   - `?lang=` preserved; RTL/EN check
   - schedule warning: nozzle 300# + pipe 150# → `rating_warning` true but joint still created
7. **Docs** — `ADR-010` §6 resolution note, `IMPROVEMENT-PROPOSALS` P-32 `OPEN→BUILT`, `PIPING-ROADMAP` Phase P2 `OPEN→CLOSED`, `HANDOFF` §P-32 appended (keep unstaged until green).
8. **Packs** — no pack change; `validate_packs.py` stays `All 3+17 valid` 628.

---

## 6. Risks & mitigations

- **Nozzle from another project grafted onto line** → project-scoped check in service with field error, not 404. Test uses a real foreign subsystem/nozzle fixture (not random UUID) to prove guard, not FK.
- **Free-text and FK diverge** → FK wins, `*_ref` cleared on FK set; form disables `*_ref` input when FK chosen (JS-free, server-side precedence).
- **Missing `epcc.result_actor_id` on nozzle port creation** → already handled by `EquipmentService::actingAs` — new code path must also use `runAs` + `actingAs`.
- **Performance**: nozzle options query 1× per register (equipment + nozzles eager-loaded), not per line.

---

## 7. Acceptance for closing P2

- Create a line whose `from`/`to` is a real nozzle FK (not free text) without SQL; see it in the piping register; `nozzleSchedule` shows `connected_line` for that nozzle; mismatch still reports `UNCONNECTED`/`SPARE` semantics.
- The register shows a `⚠ rating` warning when a 300# nozzle is jointed to a 150# flange, rather than discovering it at bolt-up.
- Pass the targeted line-endpoint + nozzle tests; existing `EquipmentRegisterTest` / `EquipmentNozzleTest` stay green; no pack change.
- No full-suite claim beyond the dedicated P2 suites + existing P2 tests; no production deploy claim.

---

## 8. Next action (this session, unstaged)

- Scaffold migration + model + service helper (no routes/views yet) — keep `git status` as `M/??` only.
- Await owner `unstaged ادامه بده` / `پوش کن` signal before commit/push — same discipline as P-31.
