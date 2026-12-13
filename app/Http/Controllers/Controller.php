<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Validated pagination parameters for list endpoints (Phase 5):
     * per_page defaults to 15 and is capped at 100; page defaults to 1.
     * Invalid values fail validation with 422 instead of being clamped.
     */
    protected function validatedPerPage(Request $request, int $default = 15): int
    {
        $validated = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        return (int) ($validated['per_page'] ?? $default);
    }
}
