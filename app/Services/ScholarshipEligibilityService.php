<?php

namespace App\Services;

use App\Models\Scholarship;
use App\Models\User;

/**
 * Centralized scholarship eligibility + availability evaluation.
 *
 * Used by student-facing pages (badges/reasons) and by application
 * submission, so both always agree. Missing student data is reported
 * explicitly — it is never invented or defaulted.
 */
class ScholarshipEligibilityService
{
    /**
     * Evaluate a student's profile against a scholarship's criteria.
     *
     * @return array{eligible: bool, missing_profile: bool, reasons: string[], checks: array<int, array<string, mixed>>}
     */
    public function evaluate(User $student, Scholarship $scholarship): array
    {
        $profile = $student->studentProfile;
        $checks = [];
        $reasons = [];

        if ($profile === null) {
            return [
                'eligible' => false,
                'missing_profile' => true,
                'reasons' => ['Your student profile is incomplete. Please provide your CGPA, semester, age and father\'s yearly income before applying.'],
                'checks' => $checks,
            ];
        }

        $attrs = $profile->getAttributes();

        $this->check($checks, $reasons, 'cgpa', 'Minimum CGPA',
            $scholarship->min_cgpa, $attrs['cgpa'] ?? null,
            fn($actual, $required) => (float) $actual >= (float) $required,
            fn($actual, $required) => 'CGPA ' . number_format((float) $actual, 2) . ' is below the required minimum of ' . number_format((float) $required, 2) . '.');

        $this->check($checks, $reasons, 'income', 'Maximum family income',
            $scholarship->max_income, $attrs['father_income'] ?? null,
            fn($actual, $required) => (int) $actual <= (int) $required,
            fn($actual, $required) => 'Father\'s yearly income ' . number_format((int) $actual) . ' exceeds the maximum allowed of ' . number_format((int) $required) . '.');

        $this->check($checks, $reasons, 'semester', 'Minimum semester',
            $scholarship->min_semester, $attrs['semester'] ?? null,
            fn($actual, $required) => (int) $actual >= (int) $required,
            fn($actual, $required) => "Current semester {$actual} is below the required minimum semester {$required}.");

        $this->check($checks, $reasons, 'age', 'Maximum age',
            $scholarship->max_age, $attrs['age'] ?? null,
            fn($actual, $required) => (int) $actual <= (int) $required,
            fn($actual, $required) => "Age {$actual} exceeds the maximum allowed age of {$required}.");

        // University criterion: the student's university must be one of the
        // universities the scholarship is assigned to (it may have several).
        $assignedIds = $scholarship->assignedUniversityIds();
        if ($assignedIds !== []) {
            $actual = $attrs['university_id'] ?? null;
            $passed = $actual !== null && in_array((int) $actual, $assignedIds, true);
            $checks[] = [
                'key' => 'university_id',
                'label' => 'University',
                'required' => count($assignedIds) === 1 ? $assignedIds[0] : implode(',', $assignedIds),
                'actual' => $actual,
                'passed' => $passed,
                'message' => $passed
                    ? 'University requirement met.'
                    : ($actual === null
                        ? 'This scholarship requires a specific University, but your profile does not specify one.'
                        : 'Your University does not match this scholarship\'s requirement.'),
            ];
            if (!$passed) {
                $reasons[] = $checks[array_key_last($checks)]['message'];
            }
        }

        return [
            'eligible' => $reasons === [],
            'missing_profile' => false,
            'reasons' => $reasons,
            'checks' => $checks,
        ];
    }

    /**
     * Whether applications are currently open for a scholarship
     * (published + inside the application window).
     *
     * @return array{open: bool, reasons: string[]}
     */
    public function availability(Scholarship $scholarship): array
    {
        $reasons = [];

        if (!$scholarship->isPublished()) {
            $reasons[] = 'This scholarship is not currently published.';
        }

        $universities = $scholarship->universities;
        if ($universities->isNotEmpty() && !$universities->contains(fn ($u) => $u->isActive())) {
            $reasons[] = 'This scholarship\'s university is currently inactive.';
        }

        if ($scholarship->academicSession && !$scholarship->academicSession->acceptsApplications()) {
            $session = $scholarship->academicSession;
            if (in_array($session->session_status, ['draft', 'archived'], true)) {
                $reasons[] = 'Applications are not open for this scholarship\'s academic session (' . ucfirst($session->session_status) . ').';
            } elseif ($session->application_status !== 'open') {
                $reasons[] = 'Applications are currently closed for this scholarship\'s academic session.';
            } elseif ($session->application_open_date && now()->lt($session->application_open_date)) {
                $reasons[] = 'Applications for this scholarship\'s academic session open on ' . $session->application_open_date->format('d M Y') . '.';
            } else {
                $reasons[] = 'The application window for this scholarship\'s academic session has closed.';
            }
        }

        if ($scholarship->application_opening_date
            && now()->startOfDay()->lt($scholarship->application_opening_date)) {
            $reasons[] = 'Applications open on ' . $scholarship->application_opening_date->format('d M Y') . '.';
        }

        if ($scholarship->application_closing_date
            && now()->startOfDay()->gt($scholarship->application_closing_date)) {
            $reasons[] = 'The application deadline (' . $scholarship->application_closing_date->format('d M Y') . ') has passed.';
        }

        return [
            'open' => $reasons === [],
            'reasons' => $reasons,
        ];
    }

    /**
     * Full submission decision used by ApplicationController.
     * Ineligible/missing-profile students are blocked only when the
     * scholarship enforces strict eligibility (the default).
     *
     * @return array{allowed: bool, reasons: string[], evaluation: array}
     */
    public function canApply(User $student, Scholarship $scholarship): array
    {
        $availability = $this->availability($scholarship);
        $evaluation = $this->evaluate($student, $scholarship);

        $allowed = $availability['open']
            && (!$scholarship->eligibility_strict || $evaluation['eligible']);

        $reasons = $availability['reasons'];
        if ($scholarship->eligibility_strict) {
            $reasons = array_merge($reasons, $evaluation['reasons']);
        }

        return [
            'allowed' => $allowed,
            'reasons' => $reasons,
            'evaluation' => $evaluation,
        ];
    }

    private function check(array &$checks, array &$reasons, string $key, string $label, $required, $actual, callable $passes, callable $failMessage): void
    {
        if ($required === null) {
            $checks[] = [
                'key' => $key,
                'label' => $label,
                'required' => null,
                'actual' => $actual,
                'passed' => null,
                'message' => "No {$label} requirement for this scholarship.",
            ];
            return;
        }

        if ($actual === null) {
            $message = "Your profile does not specify {$label} information, which this scholarship requires.";
            $checks[] = [
                'key' => $key,
                'label' => $label,
                'required' => $required,
                'actual' => null,
                'passed' => false,
                'message' => $message,
            ];
            $reasons[] = $message;
            return;
        }

        $passed = $passes($actual, $required);
        $message = $passed
            ? "{$label} requirement met."
            : $failMessage($actual, $required);

        $checks[] = [
            'key' => $key,
            'label' => $label,
            'required' => $required,
            'actual' => $actual,
            'passed' => $passed,
            'message' => $message,
        ];

        if (!$passed) {
            $reasons[] = $message;
        }
    }
}
