<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Student;
use App\Models\student\Inquiry;
use App\Models\student\StudentEmail;
use App\Models\student\StudentPhone;
use App\Models\User;
use App\Services\LocationService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InquiryController extends Controller
{
    public function index(LocationService $locationService)
    {
        $districts = $locationService->getAllDistricts();
        $countries = Country::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('frontend.pages.inquiries.index', compact('countries', 'districts'));
    }

    public function store(Request $request, LocationService $locationService): JsonResponse
    {
        // The searchable select always submits its hidden input, even empty.
        $request->merge(['district_id' => $request->input('district_id') ?: null]);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'district_id' => [
                'nullable',
                'string',
                'max:20',
                Rule::in(array_column($locationService->getAllDistricts(), 'id')),
            ],
            'aq_exam_name' => ['required', 'string', 'max:100'],
            'aq_college_name' => ['required', 'string', 'max:255'],
            'is_attend_english_proficiency_test' => ['required', Rule::in(['yes', 'will_sit'])],
            'ep_exam_name' => [
                'required_if:is_attend_english_proficiency_test,yes',
                'nullable',
                'string',
                'max:100',
            ],
            'ep_overall' => [
                'required_if:is_attend_english_proficiency_test,yes',
                'nullable',
                'numeric',
                'min:0',
                'max:160',
            ],
            'ep_tentative_date' => [
                'required_if:is_attend_english_proficiency_test,will_sit',
                'nullable',
                'date',
                'after_or_equal:today',
            ],
            'study_destinations' => ['nullable', 'array'],
            'study_destinations.*' => ['string', 'max:100'],
            'consent' => ['sometimes', 'nullable', 'accepted'],
            'form_type' => ['nullable', 'string', 'max:50'],
        ]);

        /* Normalize the primary contacts the same way the check-in/register flow does */

        $phone = $this->normalizePhone($validated['phone']);
        $email = $this->normalizeEmail($validated['email']);

        if (! preg_match('/^01[0-9]{9}$/', $phone)) {
            throw ValidationException::withMessages([
                'phone' => 'Enter a valid Bangladeshi phone number (01XXXXXXXXX).',
            ]);
        }

        $student = $this->findStudentByContacts($phone, $email);
        $this->assertContactsAvailable($student, $phone, $email);

        try {
            $result = DB::transaction(function () use ($request, $validated, $phone, $email) {
                // Recheck inside the transaction to catch concurrent submissions.
                $student = $this->findStudentByContacts($phone, $email);
                $this->assertContactsAvailable($student, $phone, $email);

                $wasCreated = $student === null;
                $fullName = trim($validated['first_name'].' '.$validated['last_name']);

                if ($wasCreated) {
                    $user = User::create([
                        'name' => $fullName,
                        'email' => $email,
                        'phone' => $phone,
                        'password' => Hash::make(Str::random(64)),
                        'status' => 'active',
                        'primary_role_id' => 4,
                    ]);

                    $student = Student::create([
                        'user_id' => $user->id,
                        'student_number' => 'STU-'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
                        'first_name' => $validated['first_name'],
                        'last_name' => $validated['last_name'],
                    ]);
                } else {
                    $user = $student->user;

                    $userChanges = $this->changedOnly($user, [
                        'name' => $fullName,
                        'email' => $email,
                        'phone' => $phone,
                    ]);
                    if ($userChanges !== []) {
                        $user->update($userChanges);
                    }

                    $studentChanges = $this->changedOnly($student, [
                        'first_name' => $validated['first_name'],
                        'last_name' => $validated['last_name'],
                    ]);
                    if ($studentChanges !== []) {
                        $student->update($studentChanges);
                    }
                }

                $this->syncAddress($student, $validated);
                $this->syncAcademicInformation($student, $validated);
                $this->syncEnglishProficiency($student, $validated);
                $this->syncDestinations($student, $validated['study_destinations'] ?? []);

                $inquiry = Inquiry::create([
                    'user_id' => $user->id,
                    'student_id' => $student->id,
                    'form_type' => $validated['form_type'] ?? 'inquiry',
                    'source' => 'website',
                    'status' => 'submitted',
                    'consent_at' => $request->boolean('consent') ? now() : null,
                    'form_data' => Arr::except($validated, ['consent']),
                ]);

                return ['inquiry' => $inquiry, 'wasCreated' => $wasCreated];
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                throw ValidationException::withMessages([
                    'phone' => 'This phone number or email is already registered.',
                    'email' => 'This phone number or email is already registered.',
                ]);
            }
            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => $result['wasCreated']
                ? 'Registration successful.'
                : 'Your information has been updated successfully.',
            'user_id' => $result['inquiry']->user_id,
            'student_id' => $result['inquiry']->student_id,
            'inquiry_id' => $result['inquiry']->id,
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Contact lookup & uniqueness */
    /* ------------------------------------------------------------------ */

    /** Find the student behind a phone/email from primary or alternate contacts. */
    private function findStudentByContacts(string $phone, string $email): ?Student
    {
        $studentIds = StudentPhone::query()
            ->where('phone', $phone)
            ->pluck('student_id')
            ->merge(
                StudentEmail::query()
                    ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                    ->pluck('student_id')
            );

        // The students table has no phone/email columns; its contacts live on
        // the related user (primary) and the student_phones/emails tables.
        $userIds = User::query()
            ->where('phone', $phone)
            ->pluck('id')
            ->merge(
                User::query()
                    ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                    ->pluck('id')
            );

        $studentIds = $studentIds
            ->merge(Student::query()->whereIn('user_id', $userIds)->pluck('id'))
            ->filter()
            ->unique()
            ->values();

        if ($studentIds->isEmpty()) {
            return null;
        }

        $students = Student::query()
            ->with('user')
            ->whereIn('id', $studentIds)
            ->get();

        if ($students->count() === 1) {
            return $students->first();
        }

        // Prefer an exact primary-contact match over partial matches.
        $exact = $students->first(function (Student $student) use ($phone, $email) {
            $user = $student->user;

            return $user
                && $user->phone === $phone
                && mb_strtolower(trim((string) $user->email)) === $email;
        });

        if ($exact) {
            return $exact;
        }

        throw ValidationException::withMessages([
            'phone' => 'This phone number or email is linked to more than one profile. Please contact support.',
            'email' => 'This phone number or email is linked to more than one profile. Please contact support.',
        ]);
    }

    /** Reject contacts owned by somebody other than the student being updated. */
    private function assertContactsAvailable(?Student $student, string $phone, string $email): void
    {
        $errors = [];
        $userId = $student?->user_id;
        $studentId = $student?->id;

        $phoneUser = User::query()->where('phone', $phone)->first();
        if ($phoneUser && (! $userId || (int) $phoneUser->id !== (int) $userId)) {
            $errors['phone'] = 'This phone number is already registered.';
        }

        $phoneRecord = StudentPhone::query()->where('phone', $phone)->first();
        if ($phoneRecord && (! $studentId || (int) $phoneRecord->student_id !== (int) $studentId)) {
            $errors['phone'] = 'This phone number is already registered.';
        }

        $emailUser = User::query()->whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();
        if ($emailUser && (! $userId || (int) $emailUser->id !== (int) $userId)) {
            $errors['email'] = 'This email address is already registered.';
        }

        $emailRecord = StudentEmail::query()->whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();
        if ($emailRecord && (! $studentId || (int) $emailRecord->student_id !== (int) $studentId)) {
            $errors['email'] = 'This email address is already registered.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function normalizePhone(string $phone): string
    {
        return preg_replace('/\D/', '', $phone) ?? '';
    }

    private function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        return in_array($exception->getCode(), ['23000', '23505'], true);
    }

    /* ------------------------------------------------------------------ */
    /* Related student records */
    /* ------------------------------------------------------------------ */

    private function syncAddress(Student $student, array $validated): void
    {
        $districtId = $validated['district_id'] ?? null;

        if ($districtId === null) {
            return;
        }

        $address = $student->addresses()->firstOrNew(['type' => 'current']);

        $changes = $this->changedOnly($address, ['district_id' => $districtId]);
        if ($changes !== [] || ! $address->exists) {
            $address->fill($changes)->save();
        }
    }

    private function syncAcademicInformation(Student $student, array $validated): void
    {
        $academic = $student->academicInformation()
            ->firstOrNew(['student_id' => $student->id]);

        $data = [
            'highest_degree' => $validated['aq_exam_name'],
            'highest_institution' => $validated['aq_college_name'],
        ];

        $changes = $this->changedOnly($academic, $data);
        if ($changes !== [] || ! $academic->exists) {
            $academic->fill($changes)->save();
        }
    }

    private function syncEnglishProficiency(Student $student, array $validated): void
    {
        $hasTest = $validated['is_attend_english_proficiency_test'] === 'yes';

        // The form uses "will_sit"; the proficiency table convention is "will".
        $proficiency = $student->englishProficiency()
            ->firstOrNew(['student_id' => $student->id]);

        $data = [
            'status' => $hasTest ? 'yes' : 'will',
            'exam_name' => $hasTest ? ($validated['ep_exam_name'] ?? null) : null,
            'exam_date' => $hasTest ? null : ($validated['ep_tentative_date'] ?? null),
        ];

        $changes = $this->changedOnly($proficiency, $data);
        if ($changes !== [] || ! $proficiency->exists) {
            $proficiency->fill($data)->save();
        }

        if (! $hasTest) {
            $proficiency->exams()->delete();

            return;
        }

        $exam = $proficiency->exams()->firstOrNew([]);
        $examData = [
            'exam_name' => $validated['ep_exam_name'],
            'overall_score' => $validated['ep_overall'],
        ];

        $examChanges = $this->changedOnly($exam, $examData);
        if ($examChanges !== [] || ! $exam->exists) {
            $exam->fill($examData)->save();
        }

        if ($exam->exists) {
            $proficiency->exams()->where('id', '!=', $exam->id)->delete();
        }
    }

    private function syncDestinations(Student $student, array $ids): void
    {
        if ($ids === [] && $student->destinations()->exists()) {
            // The select is not prefilled, so an empty submission means
            // "not edited" rather than "clear all" (matches profile flow).
            return;
        }

        $resolved = [];

        foreach ($ids as $value) {
            if (blank($value)) {
                continue;
            }

            $country = Country::query()->find($value)
                ?? Country::query()->where('name', $value)->first();

            if ($country) {
                $resolved[] = $country->id;
            }
        }

        $student->destinations()->sync(array_values(array_unique($resolved)));
    }

    /** Keep only attributes whose value differs from the persisted one. */
    private function changedOnly(Model $model, array $attributes): array
    {
        $changed = [];

        foreach ($attributes as $key => $value) {
            $current = $model->getAttribute($key);

            if ($current instanceof CarbonInterface) {
                $current = $current->toDateString();
            }

            if (is_array($current) || is_array($value)) {
                $isSame = $current == $value;
            } elseif (is_numeric($current) && is_numeric($value) && $current !== '' && $value !== '') {
                $isSame = (float) $current === (float) $value;
            } else {
                $isSame = (string) ($current ?? '') === (string) ($value ?? '');
            }

            if (! $isSame) {
                $changed[$key] = $value;
            }
        }

        return $changed;
    }
}
