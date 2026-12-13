<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An immutable, versioned merit-list snapshot for one scholarship.
 * Status flow: generated -> under_review -> approved -> published
 * (superseded versions are preserved for history).
 */
class ScholarshipMeritList extends Model
{
    use HasFactory;

    protected $table = 'scholarship_merit_lists';

    public const STATUSES = ['draft', 'generated', 'under_review', 'approved', 'published', 'superseded'];

    protected $fillable = [
        'scholarship_id', 'university_id', 'academic_session_id', 'version',
        'academic_weight', 'interview_weight', 'scoring_configuration_snapshot',
        'status', 'total_candidates', 'ranked_candidates',
        'generated_by', 'generated_at', 'approved_by', 'approved_at', 'published_by', 'published_at',
        'recommendations_submitted_by', 'recommendations_submitted_at',
    ];

    /**
     * Plain-language workflow stage for each list status, shared by every
     * screen so the terms are never used interchangeably.
     */
    public const STAGE_LABELS = [
        'draft' => 'Draft',
        'generated' => 'Merit Generated',
        'under_review' => 'Under University Review',
        'recommendations_submitted' => 'Recommendations Submitted',
        'approved' => 'Final Decisions Approved',
        'published' => 'Published',
        'superseded' => 'Superseded',
    ];

    protected $casts = [
        'scholarship_id' => 'integer',
        'university_id' => 'integer',
        'academic_session_id' => 'integer',
        'version' => 'integer',
        'academic_weight' => 'integer',
        'interview_weight' => 'integer',
        'scoring_configuration_snapshot' => 'array',
        'total_candidates' => 'integer',
        'ranked_candidates' => 'integer',
        'generated_at' => 'datetime',
        'approved_at' => 'datetime',
        'published_at' => 'datetime',
        'recommendations_submitted_at' => 'datetime',
    ];

    public function scholarship()
    {
        return $this->belongsTo(Scholarship::class, 'scholarship_id');
    }

    public function university()
    {
        return $this->belongsTo(University::class, 'university_id');
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function entries()
    {
        return $this->hasMany(ScholarshipMeritEntry::class, 'merit_list_id')->orderBy('merit_rank');
    }

    public function generatedBy()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function publishedBy()
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function recommendationsSubmittedBy()
    {
        return $this->belongsTo(User::class, 'recommendations_submitted_by');
    }

    public function recommendationsSubmitted(): bool
    {
        return $this->recommendations_submitted_at !== null;
    }

    /** Workflow stage key: the list status, refined for submitted recommendations. */
    public function stage(): string
    {
        if ($this->status === 'under_review' && $this->recommendationsSubmitted()) {
            return 'recommendations_submitted';
        }

        return (string) $this->status;
    }

    public function stageLabel(): string
    {
        return self::STAGE_LABELS[$this->stage()] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    /** One sentence telling the viewer what happens next. */
    public function stageExplanation(bool $forCentralAdmin): string
    {
        return match ($this->stage()) {
            'generated' => $forCentralAdmin
                ? 'Rankings are calculated. Open it for university review (Submit for Review) or record final decisions directly.'
                : 'Rankings are calculated. Submit it for review to start recording your recommendations.',
            'under_review' => $forCentralAdmin
                ? 'The university is reviewing and recommending. You can approve once you are satisfied.'
                : 'Record a recommendation for each candidate, then click "Submit Recommendations".',
            'recommendations_submitted' => $forCentralAdmin
                ? 'The university has submitted its recommendations. Review them and approve the final selection.'
                : 'Your recommendations were submitted. The Super Admin will make the final decision.',
            'approved' => $forCentralAdmin
                ? 'Final decisions are approved and seats allocated. Publish to release results to students.'
                : 'Final decisions are approved. Results are not yet visible to students.',
            'published' => 'Results are published and visible to students. Published scores cannot be edited.',
            'superseded' => 'A newer version of this merit list replaced this one. It is kept for history only.',
            default => '',
        };
    }

    public function stageBadge(): string
    {
        return match ($this->stage()) {
            'published' => 'success',
            'approved' => 'primary',
            'recommendations_submitted' => 'info',
            'under_review' => 'warning',
            'superseded' => 'secondary',
            default => 'light text-dark border',
        };
    }

    public function audits()
    {
        return $this->hasMany(ScholarshipSelectionAudit::class, 'merit_list_id')->orderByDesc('id');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isLocked(): bool
    {
        return in_array($this->status, ['approved', 'published', 'superseded'], true);
    }
}
