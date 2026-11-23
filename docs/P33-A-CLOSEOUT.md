# P33-A — B16.11 Forged Fittings Slice Closeout

**Branch:** `p33-forged-fittings`  
**Head:** `800aa46` (2 ahead of forked commit, 3 ahead of main 606649a)  
**Pack:** `forged-fitting-dimensions.ref.json` v1.3.0 168 dims  
**Validate:** `All 3+18 valid` (3 standards + 18 reference)  
**Source PDF:** ASME B16.11-2021 34pp SHA `5fb9295df91fcb38978ec6a7eddabc53057c5465af63aac647f5a56bb4040664`

## What was delivered

### Reference (primary-verified, no interpolation)

| Table | Content | Rows | Status |
|---|---|---|---|
| 6.1-1 | Socket-weld elbows 45/90, classes 3000/6000/9000 | part of 63 | ✅ |
| 6.1-3 | Threaded elbows 45/90, classes 2000/3000/6000 | part of 63 | ✅ |
| Combined 6.1-1+3 | ELBOW total | **63** | ✅ `fd6dcf2` |
| 6.1-2 | Socket couplings/half-couplings/caps/bosses + couplets (p21) | **27** | ✅ v1.1.0 |
| 6.1-4 | Threaded street elbows 90° A/J (p25) | **18** | ✅ v1.2.0 |
| 6.1-5 | Threaded couplings/bosses/caps/couplets W/P/M/Q/N (p27) | **24** | ✅ v1.3.0 |
| 6.1-6 | Plugs & bushings square/round/hex (p29) | **36** | ✅ v1.3.0 |
| **Total** | | **168** | ✅ `800aa46` |

- Coverage restored to original 6 elbow entries (SW3000 12, SW6000 9, SW9000 6, SC2000/3000/6000 12 each) → no duplicate.
- SI tables complete; USC C-tables remain `notBuiltYet` for on-demand dual-unit.
- Schema permissive: `minItems 63 max 1000`, `sourceTable pattern ^Table 6\.1-[1-6]C?$`, `additionalProperties true`.

### Reference reader

`App\Support\Reference\ForgedFittingDimensions` (singleton via `EpccServiceProvider`):
- `lookupElbow(SW|SC, class, nps, 45|90)` — 63 elbows
- `lookupStreetElbow(class, nps)` — 18 street 90° with A/J walls G1/G2
- `lookupCoupling(SW|SC, class, nps)` — 27+24 couplings (W/P/M)
- `lookupPlug(SQUARE|ROUND|HEX, nps)` — 36 plugs/bushings
- Strict validation: 63 elbows required, pipe size canonical, no interpolation, `UNAVAILABLE` with reason outside table.

Legacy `ForgedFittingElbowDimensions` (63 elbows) retained for backward compat; new unified used for all 168.

### Geometry profiles (versioned, hash/fingerprint/STALE preserved)

- `ForgedFittingElbowGeometryProfile` existing (SW A at socket bottom, SC A/C) — unchanged, 7/7 green
- **New** `ForgedStreetElbowGeometryProfile` PROFILE_ID `ASME_B16_11_STREET_ELBOW_TWO_PORTS_V1` rev1 — female A + male J asymmetric, anchor female port, male port at A + J·cos/sin (90° → [A,J]), `SOCKET_BOTTOM` provenance retained
- **New** `ForgedCouplingGeometryProfile` PROFILE_ID `ASME_B16_11_COUPLING_TWO_PORTS_V1` rev1 — linear W (threaded W from 6.1-5) as body_length_mm; socket 6.1-2 without W returns `UNRESOLVED COUPLING_LENGTH_NOT_TABULATED` per no-inference rule

Both profiles follow B16.9 pattern: `RESOLVED` with `ports[]` + `reference_row` + `reference_source` provenance; `UNRESOLVED` with reason, never invented.

### Pose / Service integration

- `EpccServiceProvider` binds `ForgedFittingDimensions` singleton
- `ComponentService::resolveFittingSpecification` now accepts:
  - `ELBOW` B16.11 with `STREET` qualifier (SC 3000/6000 only) in addition to 45/90 SW/SC
  - `COUPLING` / `UNION` B16.11 with SW/SC + class (FULL/HALF/REDUCING qualifier pass-through)
- `ComponentPoseService`:
  - `supportsGeometry` adds `COUPLING,UNION`
  - `resolveElbowGeometryProfile` dispatches STREET → street profile
  - `resolveCouplingGeometryProfile` → coupling profile (hash/fingerprint/STALE via `profileHash`/`geometrySourceFingerprint` unchanged)
  - `profilePortShapeMatches` validates SC for STREET, SW/SC for B16.11 couplings/unions
  - Existing `profileHash` (sha256 json) + `FRAME_REVISION_CHANGED` / `GEOMETRY_PROFILE_CHANGED` STALE preserved

### Tests / Verification

- `ForgedFittingElbowGeometryProfileTest` 7/7 (836 assertions) green on unified branch (no regression)
- Manual smoke: street 1/2 3000 → [28,41] (A=28 J=41), coupling SC 1/2 3000 → W=48 linear, socket 1/2 3000 → UNRESOLVED as designed
- `standards-packs/validate_packs.py` → `All 3+18 valid` (was 3+17 before forged unified)
- `php -l` all new PHP files clean

## Branch state

```
800aa46 feat: P33-A forged unified geometry — 168 dims + profiles
1f37822 feat: P33-A B16.11 full — 168 dims v1.3.0 (6 tables SI complete)
fd6dcf2 feat: P33-A scaffold — unified B16.11 forged pack (single-pack) — 63 elbows migrated
0c573bf docs: P33 plan — forged/flange/valve/olet completion (A→B→C→D, single pack) + HANDOFF PAUSED material modelling
606649a main P2 CLOSED PR #14
```

PendingTables now `[]` for SI; `notBuiltYet` = 6 USC tables `6.1-1C..6.1-6C` on demand.

## Next slices (A done, per plan A→B→C→D)

- **B: OLET MSS SP-97** — pack `olet-dimensions` missing, PDF not in uploads (need WELDOLET/SOCKOLET etc). Wall-attachment geometry (`attachesToBody`) unlike elbows.
- **C: Flange B16.5/B16.47** — dimensions OD/thickness/bolt circle vs existing ratings/bolting packs (B16.5-2025 PDF not in uploads)
- **D: Valve B16.10** — `valve-face-to-face` 1833 dims already primary-verified, needs `ValveGeometryProfile` integration into spool/MTO (tagged/directional, A/B/D/E + facing)

P3 Fit-up remains **PAUSED** per 2026-11-23 directive until material modelling closes; P4-7 likewise gated on Laragon `php artisan test` verification (P-25 step 5).

## Laragon gate

On Windows Laragon (PHP 8.4 + PG 17 private socket) run:

```
php artisan test --filter ForgedFittingElbowGeometryProfileTest
python standards-packs/validate_packs.py   # expect All 3+18 valid
```

No interpolation; outside 1/8..4 or outside class returns `UNRESOLVED SIZE_CLASS_NOT_COVERED`.

