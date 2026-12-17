<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /**
     * Data isolation (PRD 4.1 / 6.1): a record may only be touched by its
     * owner. A 404 (instead of 403) is returned so that the existence of
     * other users' records is never revealed.
     */
    protected function authorizeOwner(Model $model): void
    {
        abort_unless((int) $model->getAttribute('user_id') === (int) Auth::id(), 404);
    }

    /**
     * Parse a "Y-m-d" query value into the start of that day in the user's
     * timezone, falling back to today for missing or invalid input.
     */
    protected function dateParam(?string $value, string $timezone): CarbonImmutable
    {
        if ($value !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            try {
                return CarbonImmutable::createFromFormat('!Y-m-d', $value, $timezone)->startOfDay();
            } catch (\Throwable) {
                // fall through to today
            }
        }

        return CarbonImmutable::now($timezone)->startOfDay();
    }
}
