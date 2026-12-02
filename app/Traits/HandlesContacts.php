<?php

namespace App\Traits;

use App\Models\ContactPoint;
use App\Models\Contacts;
use App\Models\student\StudentEmail;
use App\Models\student\StudentPhone;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

trait HandlesContacts
{
    /** Strip everything except digits (Bangladeshi phone format: 01XXXXXXXXX). */
    protected function normalizePhone(string $phone): string
    {
        return preg_replace('/\D/', '', $phone) ?? '';
    }

    protected function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * Check primary and alternate contacts for duplicates.
     *
     * Options:
     *  - exclude_user_id:       ignore contacts owned by this user (updates)
     *  - exclude_student_id:    ignore contacts owned by this student (updates)
     *  - check_legacy_contacts: also check contact_points / contacts (default true)
     */
    protected function assertContactsAvailable(
        ?string $phone = null,
        ?string $email = null,
        array $options = []
    ): void {
        $userId = $options['exclude_user_id'] ?? null;
        $studentId = $options['exclude_student_id'] ?? null;
        $checkLegacy = (bool) ($options['check_legacy_contacts'] ?? true);
        $errors = [];

        if ($phone !== null) {
            $userQuery = User::query()->where('phone', $phone);
            if ($userId !== null) {
                $userQuery->where('id', '!=', $userId);
            }

            $studentPhoneQuery = StudentPhone::query()->where('phone', $phone);
            if ($studentId !== null) {
                $studentPhoneQuery->where('student_id', '!=', $studentId);
            }

            $phoneExists = $userQuery->exists() || $studentPhoneQuery->exists();

            if ($checkLegacy) {
                $phoneExists = $phoneExists
                    || ContactPoint::where('type', 'phone')->where(function ($query) use ($phone) {
                        $query->where('normalized_value', $phone)->orWhere('value', $phone);
                    })->exists()
                    || Contacts::whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, '+', ''), '-', ''), ' ', ''), '(', '') = ?", [$phone])->exists();
            }

            if ($phoneExists) {
                $errors['phone'] = 'This phone number is already registered.';
            }
        }

        if ($email !== null) {
            $userQuery = User::query()->whereRaw('LOWER(TRIM(email)) = ?', [$email]);
            if ($userId !== null) {
                $userQuery->where('id', '!=', $userId);
            }

            $studentEmailQuery = StudentEmail::query()->whereRaw('LOWER(TRIM(email)) = ?', [$email]);
            if ($studentId !== null) {
                $studentEmailQuery->where('student_id', '!=', $studentId);
            }

            $emailExists = $userQuery->exists() || $studentEmailQuery->exists();

            if ($checkLegacy) {
                $emailExists = $emailExists
                    || ContactPoint::where('type', 'email')->whereRaw('LOWER(TRIM(normalized_value)) = ?', [$email])->exists()
                    || ContactPoint::where('type', 'email')->whereRaw('LOWER(TRIM(value)) = ?', [$email])->exists()
                    || Contacts::whereRaw('LOWER(TRIM(email)) = ?', [$email])->exists();
            }

            if ($emailExists) {
                $errors['email'] = 'This email address is already registered.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    protected function isUniqueConstraintViolation(QueryException $exception): bool
    {
        return in_array($exception->getCode(), ['23000', '23505'], true);
    }
}
