<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Scholarship extends Model
{
    use HasFactory;

    protected $table = 'scholarships';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;

    public const STATUSES = ['draft', 'published', 'unpublished', 'archived'];

    public const ACADEMIC_SCORING_METHODS = ['cgpa_linear', 'percentage'];

    public const TIE_BREAKING_METHODS = ['academic_then_interview'];

    protected $fillable = [
        'scholarship_code',
        'name',
        'description',
        'category_id',
        'university_id',
        'academic_session_id',
        'scholarship_type',
        'scholarship_amount',
        'funding_type',
        'tuition_coverage',
        'monthly_stipend',
        'duration',
        'available_seats',
        'academic_weight',
        'interview_weight',
        'academic_scoring_method',
        'cgpa_scale_max',
        'interview_max_per_question',
        'tie_breaking_method',
        'min_cgpa',
        'max_income',
        'min_semester',
        'max_age',
        'application_opening_date',
        'application_closing_date',
        'status',
        'required_documents',
        'eligibility_strict',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'university_id' => 'integer',
        'academic_session_id' => 'integer',
        'scholarship_amount' => 'decimal:2',
        'funding_type' => 'string',
        'tuition_coverage' => 'decimal:2',
        'monthly_stipend' => 'decimal:2',
        'duration' => 'integer',
        'available_seats' => 'integer',
        'academic_weight' => 'integer',
        'interview_weight' => 'integer',
        'academic_scoring_method' => 'string',
        'cgpa_scale_max' => 'decimal:2',
        'interview_max_per_question' => 'integer',
        'tie_breaking_method' => 'string',
        'min_cgpa' => 'decimal:2',
        'max_income' => 'integer',
        'min_semester' => 'integer',
        'max_age' => 'integer',
        'application_opening_date' => 'date',
        'application_closing_date' => 'date',
        'status' => 'string',
        'required_documents' => 'array',
        'eligibility_strict' => 'boolean',
    ];

    /** Set while syncUniversities() writes the mirror columns. */
    private static bool $syncingUniversities = false;

    protected static function booted(): void
    {
        // Legacy single-university writes (scholarships.university_id /
        // available_seats set directly) keep the assignment table in step,
        // so every path ends with the same source of truth.
        static::created(function (Scholarship $scholarship) {
            if (!self::$syncingUniversities && $scholarship->university_id) {
                $scholarship->universities()->syncWithoutDetaching([
                    (int) $scholarship->university_id => ['available_seats' => $scholarship->available_seats],
                ]);
            }
        });

        static::updated(function (Scholarship $scholarship) {
            if (self::$syncingUniversities) {
                return;
            }
            if ($scholarship->wasChanged('university_id')) {
                $scholarship->syncUniversities($scholarship->university_id
                    ? [(int) $scholarship->university_id => $scholarship->available_seats]
                    : []);
            } elseif ($scholarship->wasChanged('available_seats')) {
                $ids = $scholarship->assignedUniversityIds();
                if (count($ids) === 1) {
                    $scholarship->universities()->updateExistingPivot($ids[0], ['available_seats' => $scholarship->available_seats]);
                    $scholarship->unsetRelation('universities');
                }
            }
        });
    }

    public function category()
    {
        return $this->belongsTo(ScholarshipCategory::class, 'category_id');
    }

    /**
     * Summary mirror only: the first assigned university. Authorization and
     * scoping must use universities() / isAssignedTo() / scopeAssignedTo().
     */
    public function university()
    {
        return $this->belongsTo(University::class, 'university_id');
    }

    /**
     * Universities this scholarship is assigned to (source of truth), with
     * the seat count reserved for each (null = unlimited).
     */
    public function universities()
    {
        return $this->belongsToMany(University::class, 'scholarship_university', 'scholarship_id', 'university_id')
            ->withPivot('available_seats')
            ->withTimestamps()
            ->orderBy('universities.name');
    }

    /** @return int[] */
    public function assignedUniversityIds(): array
    {
        $universities = $this->relationLoaded('universities')
            ? $this->universities
            : $this->universities()->get(['universities.id']);

        return $universities->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function isAssignedTo(?int $universityId): bool
    {
        return $universityId !== null && $universityId > 0
            && in_array($universityId, $this->assignedUniversityIds(), true);
    }

    public function isUnassigned(): bool
    {
        return $this->assignedUniversityIds() === [];
    }

    public function isShared(): bool
    {
        return count($this->assignedUniversityIds()) > 1;
    }

    public function universityNames(string $glue = ', '): string
    {
        $universities = $this->relationLoaded('universities') ? $this->universities : $this->universities()->get();

        return $universities->pluck('name')->implode($glue);
    }

    public function scopeAssignedTo($query, ?int $universityId)
    {
        return $query->whereHas('universities', fn ($q) => $q->where('universities.id', (int) $universityId));
    }

    public function scopeUnassigned($query)
    {
        return $query->whereDoesntHave('universities');
    }

    /**
     * Seats reserved for one university (null = unlimited). Without a
     * university, the scholarship-wide total mirror is returned.
     */
    public function seatsFor(?int $universityId): ?int
    {
        if ($universityId === null) {
            return $this->available_seats;
        }
        $row = $this->universities()->where('universities.id', $universityId)->first();
        if (!$row) {
            return 0;
        }

        return $row->pivot->available_seats === null ? null : (int) $row->pivot->available_seats;
    }

    /**
     * Replace the university assignment. $seatsByUniversity maps
     * university id => seats (null = unlimited). Keeps the summary mirrors
     * (university_id = first assigned, available_seats = total or null when
     * any university is unlimited) in step.
     */
    public function syncUniversities(array $seatsByUniversity): void
    {
        $sync = [];
        foreach ($seatsByUniversity as $universityId => $seats) {
            $sync[(int) $universityId] = ['available_seats' => ($seats === null || $seats === '') ? null : (int) $seats];
        }
        $this->universities()->sync($sync);
        $this->unsetRelation('universities');

        // Applications that predate any assignment (unassigned scholarship)
        // are attached to the student's university when it is assigned, or
        // to the only assigned university. Assigned applications never move.
        if ($sync !== []) {
            $assignedIds = array_keys($sync);
            $this->applications()->whereNull('university_id')->get()->each(function (Application $application) use ($assignedIds) {
                $studentUniversityId = (int) StudentProfile::where('user_id', $application->student_id)->value('university_id');
                $target = in_array($studentUniversityId, $assignedIds, true)
                    ? $studentUniversityId
                    : (count($assignedIds) === 1 ? $assignedIds[0] : null);
                if ($target) {
                    $application->forceFill(['university_id' => $target])->save();
                }
            });
        }

        ksort($sync);
        $seatValues = array_column($sync, 'available_seats');
        self::$syncingUniversities = true;
        try {
            $this->forceFill([
            'university_id' => $sync === [] ? null : array_key_first($sync),
            'available_seats' => match (true) {
                $sync === [] => $this->available_seats,
                in_array(null, $seatValues, true) => null,
                default => array_sum($seatValues),
            },
            ])->save();
        } finally {
            self::$syncingUniversities = false;
        }
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function applications()
    {
        return $this->hasMany(Application::class, 'scholarship_id');
    }

    public function approvedStudents()
    {
        return $this->hasMany(ApprovedStudent::class, 'scholarship_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /**
     * Published and currently within the application window.
     * Null opening/closing dates are treated as unbounded.
     */
    public function scopeCurrentlyOpen($query)
    {
        $today = now()->toDateString();

        return $query->published()
            ->where(fn($q) => $q->whereDoesntHave('universities')
                ->orWhereHas('universities', fn($u) => $u->where('status', 'active')))
            ->where(fn($q) => $q->whereNull('application_opening_date')
                ->orWhereDate('application_opening_date', '<=', $today))
            ->where(fn($q) => $q->whereNull('application_closing_date')
                ->orWhereDate('application_closing_date', '>=', $today))
            // When tied to an academic session, that session must currently
            // accept applications (not draft/archived/closed, inside window).
            ->where(fn($q) => $q->whereNull('academic_session_id')
                ->orWhereHas('academicSession', fn($s) => $s
                    ->where('application_status', 'open')
                    ->whereNotIn('session_status', ['draft', 'archived'])
                    ->where(fn($w) => $w->whereNull('application_open_date')->orWhereDate('application_open_date', '<=', $today))
                    ->where(fn($w) => $w->whereNull('application_close_date')->orWhereDate('application_close_date', '>=', $today))));
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isApplicationWindowOpen(): bool
    {
        $today = now()->startOfDay();

        if ($this->application_opening_date && $today->lt($this->application_opening_date)) {
            return false;
        }

        if ($this->application_closing_date && $today->gt($this->application_closing_date)) {
            return false;
        }

        return true;
    }

    public function isOpenForApplications(): bool
    {
        return $this->isPublished() && $this->isApplicationWindowOpen();
    }

    public function applicationsCount(): int
    {
        return $this->applications()->count();
    }

    /**
     * Number of seats consumed by final approved selections (Phase 4).
     * Applications, recommendations and waiting-list entries never count.
     */
    public function selectedSeatsCount(?int $universityId = null): int
    {
        return ScholarshipSelectionDecision::query()
            ->where('scholarship_id', $this->id)
            ->when($universityId !== null, fn ($q) => $q->where('university_id', $universityId))
            ->where('decision', 'selected')
            ->where('committee_approval_status', 'final')
            ->where('is_current', true)
            ->count();
    }

    /**
     * Remaining seats = available_seats - final selections.
     * Policy: available_seats null means unlimited (returns null);
     * 0 means selection is closed (no seats may be allocated).
     */
    public function remainingSeats(?int $universityId = null): ?int
    {
        $seats = $this->seatsFor($universityId);
        if ($seats === null) {
            return null;
        }

        return max(0, $seats - $this->selectedSeatsCount($universityId));
    }

    public function meritLists()
    {
        return $this->hasMany(ScholarshipMeritList::class, 'scholarship_id')->orderByDesc('version');
    }

    public function selectionDecisions()
    {
        return $this->hasMany(ScholarshipSelectionDecision::class, 'scholarship_id');
    }

    /**
     * Filter scholarships to only those assigned to a student's university.
     * Per business rules: a student can view and apply only for scholarships
     * assigned to their university. Unassigned scholarships (NULL university_id)
     * are hidden from all students.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\User $user
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForStudent($query, User $user)
    {
        $studentProfile = $user->studentProfile;

        // Student without an APPROVED university profile cannot see any
        // scholarships (verification gate; also enforced by middleware).
        if (!$studentProfile || !$studentProfile->university_id || !$studentProfile->isVerificationApproved()) {
            return $query->where('id', '=', -1); // Returns empty result
        }

        // Student can only see scholarships assigned to their university
        // (one of possibly several). Unassigned scholarships are excluded.
        return $query->assignedTo((int) $studentProfile->university_id);
    }
}
