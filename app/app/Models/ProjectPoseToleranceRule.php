<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ProjectPoseToleranceRule extends Model
{
    use HasUuid;

    protected $table = 'project_pose_tolerance_rules';

    protected $fillable = [
        'project_id',
        'company_id',
        'diagnostic_type',
        'max_gap_mm',
        'max_axis_deviation_deg',
        'max_beta_delta_deg',
        'max_station_overrun_mm',
        'max_point_to_axis_mm',
        'max_station_delta_mm',
        'max_radial_residual_mm',
        'source_ref',
        'source_edition',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'max_gap_mm' => 'float',
        'max_axis_deviation_deg' => 'float',
        'max_beta_delta_deg' => 'float',
        'max_station_overrun_mm' => 'float',
        'max_point_to_axis_mm' => 'float',
        'max_station_delta_mm' => 'float',
        'max_radial_residual_mm' => 'float',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public const TYPES = ['TWO_PORT', 'BRANCH_BETA', 'BRANCH_STATION', 'HOST_SURFACE', 'WALL_SURFACE'];
}
