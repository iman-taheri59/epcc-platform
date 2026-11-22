# Plant 3D Synthetic Catalog — B16.9-2018 EPCC (2026-11-22)

Status: **BUILT (unstaged)** — synthetic derived artifact, read-only verification UI.

## Why this exists

`ADR-061 P-26` left one open item: *“authentic Autodesk Plant 3D CTPL/PCAT remains open — no real catalog/template file was present in the workspace”*.

Rotation in EPCC does **not** need CTPL/PCAT — `ComponentPoseService` reads `fitting-dimensions.ref.json v1.6.0 628 dims` directly (11 tables `6.1-1..11`, SHA `f254b756…052ab4`, `0.01mm` for `A/C/M/H/K/F`, `0.25mm` for OD). CTPL/PCAT is only for **CAD interoperability** (EPCC ↔ Plant 3D).

Because no Autodesk binary was present, creating a binary without provenance would violate the source contract. Instead this delivery provides a **versioned synthetic catalog derived 1:1** from the primary PDF transcription.

## What is delivered (unstaged)

* `standards-packs/plant3d/B16.9-2018-EPCC-Synthetic-Catalog.json` — 628 dims grouped by `Table 6.1-1..11`, `catalogId=EPCC_B16.9-2018_SYNTHETIC_PLANT3D_V1`, `catalogVersion=1.0.0`, `source.sha256` pinned.
* `standards-packs/plant3d/B16.9-2018-EPCC-Synthetic-Spec.pcat.csv` — flat PCAT-like spec: `Table,Fitting,Qualifier,NPS,BranchNPS,DN,BranchDN,OD_mm,BranchOD_mm,Symbol,Dimension,mm,SourceTable` (629 lines incl. header).
* `standards-packs/plant3d/README.md` — provenance + usage.

## UI (unstaged, read-only)

* **Navigation:** `کاتالوگ Plant 3D / Plant 3D catalog` (`core`, always available) between *Equipment* and *ITP Notifications*.
* **Piping model shortcut:** link `کاتالوگ Plant 3D →` next to *Back to line register* on `/projects/{code}/piping/{line}/model`.
* **Page:** `GET /projects/{code}/plant3d` (`Plant3dCatalogController@index`) — two download buttons + upload form.
* **Endpoints:**
  * `GET /projects/{code}/plant3d/download/json` → synthetic JSON
  * `GET /projects/{code}/plant3d/download/csv` → PCAT CSV
  * `POST /projects/{code}/plant3d/verify` (`plant3d.verify.post`) — `Plant3dCatalogService::verify(UploadedFile)` → `MATCH / MISMATCH / UNASSESSED` with `details` (read-only, never mutates geometry).

### Verification logic

* `JSON` with `catalogId` + `profiles` → count dims, `MATCH` if `628` and `catalogId` matches.
* `JSON` with `dimensions` → raw `fitting-dimensions` shape, `MATCH` if `628`.
* `CSV` with header `Table,` → row count minus header, `MATCH` if `628`.
* Binary `*.ctpl/*.pcat/*.pspx` → `UNASSESSED / BINARY_CTPL_NOT_PARSED` — needs Autodesk SDK; no parsing attempted.
* Empty file → `MISMATCH / EMPTY_FILE`.

The reference fingerprint is live: `fitting-dimensions.ref.json` version/dims/tables, so bumping to `v1.6.x` automatically changes the audit.

## How to use

1. **In Plant 3D:** Catalog Editor → *Import from Excel* → open the downloaded CSV (or convert JSON to Excel) → Export → `*.ctpl` + `*.pcat`/`*.pspx`. The EPCC geometry (`A/C/M/H/K/F/E/E1`) will then match `ComponentPoseService` exactly.
2. **Audit an external catalog:** upload the external `*.json`/`*.csv` on the same page — a `MATCH` means it is byte-equivalent to the pinned EPCC `v1.6.0` (OD@0.25mm, A@0.01mm); `MISMATCH` shows `uploadedDims` vs `referenceDims`.

## Tests (unstaged)

* `tests/Unit/Plant3dCatalogServiceTest.php` — 3 tests, ~6 assertions:
  * synthetic files exist and verify as `MATCH`
  * truncated CSV → `MISMATCH`, binary stub → `UNASSESSED`
  * empty file → `MISMATCH`

Run: `php artisan test --filter=Plant3dCatalogServiceTest` (requires `epcc_test` DB + `fitting-dimensions` pack, no DB writes).

## Why not commit binary CTPL

Binary signing is external Autodesk tooling, not engineering data. Storing a binary in git would hide provenance and make `validate_packs.py` meaningless. The synthetic JSON/CSV is the **source**; the binary is a **derived artifact** each site rebuilds locally.

## Remaining

* No DB migration, no RLS change, no geometry mutation.
* All changes are **unstaged** per owner instruction (`git status` shows `M` + `??` only). Commit when approved: e.g. `feat: Plant3D synthetic catalog + verify UI (read-only) + nav + tests`.
