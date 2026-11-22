<?php

return [
    'verify_title' => 'Plant 3D Catalog — B16.9 Synthetic (Read-Only Audit)',
    'verify_intro' => 'Pinned EPCC catalog :catalog (v1.6.0 628 dims, 11 tables). Download is the source of truth; upload only audits an external file without changing any geometry.',
    'verify_note' => 'Rotation in EPCC does not use CTPL/PCAT — it uses fitting-dimensions v1.6.0 directly. CTPL/PCAT is only for CAD interoperability. Binary *.ctpl/*.pcat requires Autodesk Plant 3D Catalog Editor to produce.',
    'download_json' => 'Download Synthetic JSON',
    'download_csv' => 'Download PCAT CSV',
    'upload_title' => 'Verify an external catalog (read-only)',
    'upload_hint' => 'Upload a JSON (synthetic catalog or fitting-dimensions) or PCAT CSV exported from Plant 3D. Binary *.ctpl/*.pcat will be reported as UNASSESSED — it needs the Autodesk SDK to parse.',
    'verify_button' => 'Verify',
    'verify_result_note' => 'This is an audit only. No geometry, pose, or Plant 3D spec was changed. MISMATCH means the external file does not match the pinned EPCC v1.6.0 reference (OD@0.25mm, A/C/M/H@0.01mm).',
    'foot_note' => 'Source: ASME B16.9-2018 primary PDF SHA f254b756…052ab4 (41 pp). All 11 tables primary-verified 2026-11-22. notBuiltYet [] — family closed. See B16-9-SOURCE-REVIEW and ADR-061 P-30.',
];
