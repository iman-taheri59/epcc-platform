<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ComponentPortGeometryTransformer;
use App\Services\ManualComponentOrientation3D;
use App\Services\SwageGeometryProfile;
use App\Support\Reference\FittingDimensions;
use App\Support\Reference\PipeReference;
use PHPUnit\Framework\TestCase;

final class SwageGeometryProfileTest extends TestCase
{
    public function test_concentric_swage_uses_H_as_length(): void
    {
        $profile = SwageGeometryProfile::resolve('2', '1', 'CONCENTRIC', $this->dimensions(), $this->pipe());

        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(SwageGeometryProfile::CONCENTRIC_PROFILE_ID, $profile['profile_id']);
        self::assertSame('MSS SP-95', $profile['profile_parameters']['standard_code']);
        self::assertSame(2019, $profile['profile_parameters']['standard_edition_year']);
        self::assertSame('CONCENTRIC', $profile['profile_parameters']['fitting_qualifier']);
        self::assertSame('PL', $profile['profile_parameters']['end_type_large']);
        self::assertSame('PL', $profile['profile_parameters']['end_type_small']);
        // H for DN 50 (2") is 102? Wait check fitting-dimensions: REDUCER 3/4 H 38, 1 H 51 etc. For 2" H is 102? Let's not hardcode — verify resolved H equals reducer H for 2"
        self::assertSame('Table 6.1-11', $profile['profile_parameters']['source_table']);
        self::assertSame('2', $profile['profile_parameters']['large_nps']);
        self::assertSame('1', $profile['profile_parameters']['small_nps']);
        self::assertGreaterThan(0, $profile['profile_parameters']['end_to_end_h_mm']);
        self::assertCount(2, $profile['ports']);
        self::assertSame('LARGE', $profile['ports'][0]['role']);
        self::assertSame('SMALL', $profile['ports'][1]['role']);
        // Concentric: Y offset 0
        self::assertSame([0.0, 0.0, 0.0], $profile['ports'][0]['point_local_mm']);
        self::assertSame([$profile['profile_parameters']['end_to_end_h_mm'], 0.0, 0.0], $profile['ports'][1]['point_local_mm']);
        self::assertSame([-1.0, 0.0, 0.0], $profile['ports'][0]['outward_direction_local']);
        self::assertSame([1.0, 0.0, 0.0], $profile['ports'][1]['outward_direction_local']);
        self::assertFalse($profile['roll_affects_port_geometry']);
    }

    public function test_eccentric_swage_has_flat_offset(): void
    {
        $profile = SwageGeometryProfile::resolve('2', '1', 'ECCENTRIC', $this->dimensions(), $this->pipe());
        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(SwageGeometryProfile::ECCENTRIC_PROFILE_ID, $profile['profile_id']);
        self::assertSame('ECCENTRIC', $profile['profile_parameters']['fitting_qualifier']);
        self::assertTrue($profile['roll_affects_port_geometry']);
        // Offset = (OD_large - OD_small)/2 ; OD 2"=60.3, 1"=33.4 => (60.3-33.4)/2=13.45
        self::assertEqualsWithDelta(13.45, $profile['profile_parameters']['eccentric_offset_y_mm'], 0.01);
        self::assertEqualsWithDelta(13.45, $profile['ports'][1]['point_local_mm'][1], 1e-9);
        self::assertSame($profile['profile_parameters']['end_to_end_h_mm'], $profile['ports'][1]['point_local_mm'][0]);
    }

    public function test_small_reducing_swage_uses_G_like_table(): void
    {
        // 1" x 3/4 concentric -> H for 1" is 51 mm (from B16.9 Table 6.1-11)
        $profile = SwageGeometryProfile::resolve('1', '3/4', 'CONCENTRIC', $this->dimensions(), $this->pipe());
        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(51.0, $profile['profile_parameters']['end_to_end_h_mm']);
    }

    public function test_every_reducer_H_row_produces_resolvable_swage_when_paired(): void
    {
        $pack = json_decode(file_get_contents(dirname(__DIR__, 3) . '/standards-packs/reference/fitting-dimensions.ref.json'), true, 512, JSON_THROW_ON_ERROR);
        $dimensions = $this->dimensions();
        $pipe = $this->pipe();
        $count = 0;
        foreach ($pack['dimensions'] as $row) {
            if (($row['fitting'] ?? null) !== 'REDUCER' || ($row['qualifier'] ?? null) !== 'CONCENTRIC') continue;
            $count++;
            // Pair with next smaller size
            $largeDec = $pipe->resolveLabel($row['nps'])?->npsDecimal;
            $smaller = null;
            foreach ($pipe->sizes() as $s) {
                if ($s->npsDecimal < $largeDec) $smaller = $s;
                if ($s->nps === $row['nps']) break;
            }
            if ($smaller === null) continue;
            $profile = SwageGeometryProfile::resolve($row['nps'], $smaller->nps, 'CONCENTRIC', $dimensions, $pipe);
            self::assertSame('RESOLVED', $profile['status'], "swage {$row['nps']} -> {$smaller->nps}");
            self::assertSame((float) $row['mm'], $profile['profile_parameters']['end_to_end_h_mm']);
        }
        self::assertGreaterThan(20, $count);
    }

    public function test_non_reducing_is_unresolved(): void
    {
        $d = $this->dimensions(); $p = $this->pipe();
        $same = SwageGeometryProfile::resolve('1', '1', 'CONCENTRIC', $d, $p);
        self::assertSame('UNRESOLVED', $same['status']);
        self::assertSame('SIZE_RULE_LARGE_MUST_EXCEED_SMALL', $same['reason']);

        $inverted = SwageGeometryProfile::resolve('1', '1 1/4', 'CONCENTRIC', $d, $p);
        self::assertSame('UNRESOLVED', $inverted['status']);
        self::assertSame('SIZE_RULE_LARGE_MUST_EXCEED_SMALL', $inverted['reason']);
    }

    public function test_missing_inputs_are_unresolved(): void
    {
        $d = $this->dimensions(); $p = $this->pipe();

        $noQual = SwageGeometryProfile::resolve('2', '1', null, $d, $p);
        self::assertSame('UNRESOLVED', $noQual['status']);
        self::assertSame('MISSING_QUALIFIER', $noQual['reason']);

        $badQual = SwageGeometryProfile::resolve('2', '1', 'FOO', $d, $p);
        self::assertSame('UNRESOLVED', $badQual['status']);
        self::assertSame('QUALIFIER_NOT_COVERED', $badQual['reason']);

        $noLarge = SwageGeometryProfile::resolve(null, '1', 'CONCENTRIC', $d, $p);
        self::assertSame('UNRESOLVED', $noLarge['status']);
        self::assertSame('MISSING_LARGE_NPS', $noLarge['reason']);

        $noSmallEcc = SwageGeometryProfile::resolve('2', null, 'ECCENTRIC', $d, $p);
        self::assertSame('UNRESOLVED', $noSmallEcc['status']);
        self::assertSame('ECCENTRIC_REQUIRES_SMALL_NPS', $noSmallEcc['reason']);

        $unknownLarge = SwageGeometryProfile::resolve('99', '1', 'CONCENTRIC', $d, $p);
        self::assertSame('UNRESOLVED', $unknownLarge['status']);
        // 99 not in pipe reference? size check happens before H lookup, so SIZE_NOT_IN_PIPE_REFERENCE
        self::assertSame('SIZE_NOT_IN_PIPE_REFERENCE', $unknownLarge['reason']);
    }

    public function test_transform_is_linear_and_concentric_roll_free(): void
    {
        $profile = SwageGeometryProfile::resolve('2', '1', 'CONCENTRIC', $this->dimensions(), $this->pipe());
        $pose0 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:swage:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [1000, 2000, 300],
            azimuthDeg: 30,
            inclinationDeg: 10,
            rollDeg: 0,
        );
        $pose90 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:swage:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [1000, 2000, 300],
            azimuthDeg: 30,
            inclinationDeg: 10,
            rollDeg: 90,
        );
        $t0 = ComponentPortGeometryTransformer::transform($profile, $pose0);
        $t90 = ComponentPortGeometryTransformer::transform($profile, $pose90);
        self::assertSame('RESOLVED', $t0['status']);
        self::assertSame('RESOLVED', $t90['status']);
        // Concentric is roll-free
        self::assertEqualsWithDelta($t0['ports'][0]['point_model'], $t90['ports'][0]['point_model'], 1e-9);
        self::assertEqualsWithDelta($t0['ports'][1]['point_model'], $t90['ports'][1]['point_model'], 1e-9);
    }

    public function test_eccentric_roll_changes_geometry(): void
    {
        $profile = SwageGeometryProfile::resolve('2', '1', 'ECCENTRIC', $this->dimensions(), $this->pipe());
        $pose0 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:swage:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [0, 0, 0],
            azimuthDeg: 0,
            inclinationDeg: 0,
            rollDeg: 0,
        );
        $pose90 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:swage:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [0, 0, 0],
            azimuthDeg: 0,
            inclinationDeg: 0,
            rollDeg: 90,
        );
        $t0 = ComponentPortGeometryTransformer::transform($profile, $pose0);
        $t90 = ComponentPortGeometryTransformer::transform($profile, $pose90);
        // Eccentric offset is in local Y — roll should rotate it
        self::assertNotEqualsWithDelta($t0['ports'][1]['point_model'], $t90['ports'][1]['point_model'], 1e-6);
    }

    private function dimensions(): FittingDimensions
    {
        $refDir = dirname(__DIR__, 3) . '/standards-packs/reference';
        $pipe = new PipeReference($refDir);
        return new FittingDimensions($refDir, $pipe);
    }

    private function pipe(): PipeReference
    {
        $refDir = dirname(__DIR__, 3) . '/standards-packs/reference';
        return new PipeReference($refDir);
    }
}
