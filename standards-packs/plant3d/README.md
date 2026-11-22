# Synthetic Plant 3D Catalog — B16.9-2018 EPCC (P-30)

Generated 2026-11-22 from `standards-packs/reference/fitting-dimensions.ref.json` **v1.6.0 628 dims** (11 tables, primary-verified SHA `f254b756…052ab4`).

This is the synthetic artifact that closes ADR-061 P-26's open item **"authentic Autodesk Plant 3D CTPL/PCAT remains open"** for the piping discipline:

* No Autodesk binary CTPL was present in the workspace; the request cannot be satisfied by copying an external CTPL without violating source provenance.
* Instead, this directory provides a **versioned, source-fingerprinted synthetic catalog** derived 1:1 from the primary PDF transcription that already drives `FittingDimensions` and `ComponentPoseService` rotation.
* `B16.9-2018-EPCC-Synthetic-Catalog.json` — one entry per 628 dims, grouped by Table `6.1-1..11`, with units `MM` and source note intact.
* `B16.9-2018-EPCC-Synthetic-Spec.pcat.csv` — flat PCAT-like spec (Size / DN / OD / symbol / dimension / mm) for direct Plant 3D spec import or ATSP generation.

**Rotation completeness:** `ComponentPoseService` already resolves all 11 tables via
`ButtWeldElbowGeometryProfile` (`90LR/45LR/90SR/90_3D/45_3D/REDUCING` + `180LR/180SR` returns),
`ButtWeldTeeGeometryProfile` (`STRAIGHT`/`REDUCING`), `ButtWeldReducerGeometryProfile`,
`LapJointStubEndGeometryProfile`, `SinglePortCapGeometryProfile`, and
`LinearTwoPortComponentGeometryProfile` (`PIPE`/`NIPPLE`) — all transforming through
`ManualComponentOrientation3D` (`azimuth/inclination/roll`) and `FramedRigidTransform3D`.
With `v1.6.0` the B16.9 butt-welding family is declared `notBuiltYet []`; piping rotation
is now **BUILT for B16.9** (remaining CTPL binary signing is explicitly deferred as
external Autodesk tooling, not engineering data).

See `docs/ADR-061-MANUAL-COMPONENT-ORIENTATION-AND-GEOMETRY-CALCULATIONS-EN.md` P-30
and `docs/IMPROVEMENT-PROPOSALS-EN.md` P-26.
