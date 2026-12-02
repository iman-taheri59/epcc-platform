<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A physical item on a piping line - a pipe, an elbow, a valve (ADR-006 §5.2).
 *
 * What KIND it is comes from a component template in the reference pack, not
 * from a table: `template_code` is a plain string validated by the service
 * against PipeReference. The templates are universal engineering truth (a tee
 * has three ports everywhere on earth), so they are reference data, not rows a
 * project can edit.
 */
final class Component extends Model
{
    use HasUuid;

    protected $fillable = [
        'project_id', 'company_id', 'piping_line_id',
        'template_code', 'fitting_qualifier', 'fitting_standard', 'fitting_class_designation', 'bolting_specification', 'sequence',
        'nominal_size', 'nominal_size_decimal',
        'schedule', 'material_code', 'length_mm',
        'fabrication', 'tag', 'remark',
        'source', 'external_ref', 'created_by',
    ];

    protected $casts = [
        'nominal_size_decimal' => 'float',
        'fitting_class_designation' => 'integer',
        'bolting_specification' => 'array',
        'length_mm' => 'float',
        'sequence' => 'integer',
    ];

    /** Where a component came from. MANUAL today; the rest arrive at phase 6. */
    public const SOURCES = ['MANUAL', 'PCF', 'PLANT3D', 'IMPORT'];

    /** Shop or field fabrication - PCF's CATEGORY FABRICATION vs ERECTION. */
    public const FABRICATIONS = ['SHOP', 'FIELD'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(PipingLine::class, 'piping_line_id');
    }

    public function ports(): HasMany
    {
        return $this->hasMany(Port::class)->orderBy('seq');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Branch-pad record; present only for the BRANCH_PAD template. */
    public function branchPad(): HasOne
    {
        return $this->hasOne(BranchPad::class);
    }

    /** Immutable manual pose history; edits append a new revision. */
    public function poseRevisions(): HasMany
    {
        return $this->hasMany(ComponentPoseRevision::class)->orderBy('revision');
    }

    /** The latest recorded pose revision, if one exists. */
    public function latestPoseRevision(): HasOne
    {
        // A normal ordered has-one is intentional. Laravel's latestOfMany()
        // also aggregates the primary key as a tie-breaker, but PostgreSQL
        // cannot apply MAX() to this model's UUID key.
        return $this->hasOne(ComponentPoseRevision::class)->orderByDesc('revision');
    }

    /** Ports with nothing joined to them yet - the modelling worklist. */
    public function openPorts(): HasMany
    {
        return $this->ports()->where('is_connected', false);
    }

    public function scopeOnLine(Builder $query, string $lineId): Builder
    {
        return $query->where('piping_line_id', $lineId);
    }

    /**
     * Display label: "#3 TEE 6in".
     *
     * Composed at read time rather than stored, for the same reason
     * Facility::fullCode() is - a stored label drifts the moment the size or
     * the sequence changes.
     */
    public function label(): string
    {
        $parts = ['#'.$this->sequence, $this->template_code];
        if ($this->fitting_standard === 'B16.11') {
            $angle = $this->fitting_qualifier === null ? '—' : $this->fitting_qualifier.'°';
            $class = $this->fitting_class_designation === null ? '—' : (string) $this->fitting_class_designation;
            $parts[] = $angle.' B16.11 Class '.$class;
        } elseif ($this->fitting_qualifier !== null) {
            // Legacy B16.9 rows may predate fitting_standard; their qualifier
            // still carries the unambiguous 90LR/45LR meaning.
            $parts[] = $this->fitting_qualifier;
        }

        if ($this->nominal_size !== null) {
            $parts[] = $this->nominal_size.'"';
        }

        return implode(' ', $parts);
    }
}
