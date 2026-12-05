<?php

namespace App\Services;

use Illuminate\Validation\Rule;

/**
 * Validation for the values an applicant can request.
 * Mirrors the registration form (section 4) and the staff edit form (section 2).
 */
class ApplicantFieldRules
{
    public const CIVIL_STATUSES = ['Single', 'Married', 'Widowed', 'Separated'];

    public static function rulesFor(string $field): array
    {
        return match ($field) {
            'first_name', 'last_name' => ['required', 'string', 'max:100'],
            'middle_name'             => ['nullable', 'string', 'max:100'],
            // Same rule as registration (REG-4): 11 characters of digits, +, spaces, dashes
            'contact_number'          => ['required', 'string', 'size:11', 'regex:/^[0-9+\s\-]+$/'],
            'birthdate'               => ['required', 'date', 'before:today'],
            'civil_status'            => ['required', Rule::in(self::CIVIL_STATUSES)],
            default                   => ['prohibited'],
        };
    }
}
