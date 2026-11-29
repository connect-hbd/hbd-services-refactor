<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ContactPoint;
use App\Models\Contacts;
use App\Models\Student;
use App\Models\student\StudentEmail;
use App\Models\student\StudentPhone;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isActive() && Auth::user()->rolePrefix()) {
            return redirect()->route('role.dashboard', ['role' => Auth::user()->rolePrefix()]);
        }

        return view('backend.pages.auth.signin', [
            'title' => 'Login',
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $remember = (bool) ($credentials['remember'] ?? false);
        unset($credentials['remember']);

        if (! Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        $user = $request->user();

        if (! $user->isActive() || ! $user->rolePrefix()) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Your account is not ready for access.',
            ]);
        }

        if ($user->rolePrefix() === 'student') {
            return redirect()->route('student.student-profile');
        }

        return redirect()->route('role.dashboard', [
            'role' => $user->rolePrefix(),
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showRegister()
    {

        return view('backend.pages.auth.signup');
    }

    public function showCheckIn(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('student.student-profile');
        }

        return view('backend.pages.auth.check-in', [
            'title' => 'Check In',
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validatedData = $request->validate([
            'first_name' => [
                'required',
                'string',
                'max:100',
            ],

            'last_name' => [
                'required',
                'string',
                'max:100',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
            ],

            'phone' => [
                'required',
                'string',
                'regex:/^01[0-9]{9}$/',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        /* Normalize primary contacts */

        $phone = $this->normalizePhone($validatedData['phone']);
        $email = $this->normalizeEmail($validatedData['email']);
        $this->assertContactsAvailable($phone, $email);

        try {
            DB::transaction(function () use ($validatedData, $phone, $email) {
                // Recheck after entering the transaction to catch concurrent registrations.
                $this->assertContactsAvailable($phone, $email);
                $fullName = trim(
                    $validatedData['first_name'].' '.
                        $validatedData['last_name']
                );

                /* User */

                $user = User::create([
                    'name' => $fullName,

                    // Primary contacts
                    'email' => $email,
                    'phone' => $phone,

                    'password' => Hash::make($validatedData['password']),

                    'status' => 'active',

                    'primary_role_id' => 4,
                ]);

                /* Student */

                Student::create([
                    'user_id' => $user->id,

                    'student_number' => 'STU-'.
                        str_pad(
                            $user->id,
                            6,
                            '0',
                            STR_PAD_LEFT
                        ),

                    'first_name' => $validatedData['first_name'],

                    'last_name' => $validatedData['last_name'],
                ]);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                throw ValidationException::withMessages([
                    'phone' => $this->duplicateContactMessage('phone', $phone),
                    'email' => $this->duplicateContactMessage('email', $email),
                ]);
            }
            throw $exception;
        }

        return redirect()
            ->to('/login')
            ->with(
                'message',
                'Registration successful.'
            );
    }

    public function checkInRegister(Request $request)
    {
        // 1. Validate input
        $validated = $request->validate([
            'phone' => [
                'nullable',
                'string',
            ],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
            ],
        ], [
            'phone.required_without' => 'Please enter your phone number or email.',
            'email.required_without' => 'Please enter your phone number or email.',
            'email.email' => 'Please enter a valid email address.',
        ]);

        // 2. Only one contact method allowed
        if (filled($validated['phone'] ?? null) === filled($validated['email'] ?? null)) {
            throw ValidationException::withMessages([
                'phone' => 'Please enter either a phone number or an email address, but not both.',
            ]);
        }

        // 3. Normalize phone
        $phone = null;

        if (! empty($validated['phone'])) {
            $phone = $this->normalizePhone($validated['phone']);
            if (! preg_match('/^01[0-9]{9}$/', $phone)) {
                throw ValidationException::withMessages(['phone' => 'Enter a valid Bangladeshi phone number (01XXXXXXXXX).']);
            }
        }

        // 4. Normalize email
        $email = ! empty($validated['email'])
            ? $this->normalizeEmail($validated['email'])
            : null;

        // 5. Find existing user
        $user = null;

        if ($phone !== null) {
            $user = User::where('phone', $phone)->first();
        } elseif ($email !== null) {
            $user = User::whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();
        }

        // 6. Existing user login
        if ($user) {

            // Check account status
            if (! $user->isActive()) {
                throw ValidationException::withMessages([
                    $phone ? 'phone' : 'email' => 'Your account is inactive. Please contact support.',
                ]);
            }

            // Only student role allowed
            if ((int) $user->primary_role_id !== 4) {
                throw ValidationException::withMessages([
                    $phone ? 'phone' : 'email' => 'You can not login. Please contact admin.',
                ]);
            }

            // Check student profile
            $student = Student::where('user_id', $user->id)->first();

            if (! $student) {
                throw ValidationException::withMessages([
                    $phone ? 'phone' : 'email' => 'Student profile not found. Please contact support.',
                ]);
            }
        } else {

            // 7. Create new user and student
            try {
                $user = DB::transaction(function () use ($phone, $email) {
                    $this->assertContactsAvailable($phone, $email);

                    // Create user
                    $user = User::create([
                        'name' => null,
                        'phone' => $phone,
                        'email' => $email,
                        'password' => Hash::make(Str::random(64)),
                        'status' => 'active',
                        'primary_role_id' => 4,
                    ]);

                    // Create student
                    Student::create([
                        'user_id' => $user->id,

                        'student_number' => 'STU-'.
                            str_pad($user->id, 6, '0', STR_PAD_LEFT),
                        'first_name' => null,
                        'last_name' => null,
                    ]);

                    return $user;
                });
            } catch (QueryException $exception) {
                if ($this->isUniqueConstraintViolation($exception)) {
                    throw ValidationException::withMessages([
                        $phone ? 'phone' : 'email' => $this->duplicateContactMessage($phone ? 'phone' : 'email', $phone ?? $email),
                    ]);
                }
                throw $exception;
            }
        }

        // 8. Login without password
        Auth::login($user);

        // 9. Regenerate session
        $request->session()->regenerate();

        // 10. Redirect dashboard
        return redirect()
            ->route('student.student-profile')
            ->with('message', 'Check-in successful. Welcome!');
    }

    public function identifierLogin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
        ]);
        $identifier = trim($data['identifier']);
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $identifier = mb_strtolower($identifier);
            $user = User::whereRaw('LOWER(TRIM(email)) = ?', [$identifier])->first();
            $field = 'identifier';
        } else {
            $phone = preg_replace('/\D/', '', $identifier);
            if (! preg_match('/^01[0-9]{9}$/', $phone)) {
                throw ValidationException::withMessages(['identifier' => 'Enter a valid email address or Bangladeshi phone number (01XXXXXXXXX).']);
            }
            $user = User::where('phone', $phone)->first();
            $field = 'identifier';
        }
        if (! $user) {
            throw ValidationException::withMessages([$field => 'No account was found with that phone number or email.']);
        }
        if (! $user->isActive()) {
            throw ValidationException::withMessages([$field => 'Your account is inactive. Please contact support.']);
        }
        if ((int) $user->primary_role_id !== 4 || ! $user->student()->exists()) {
            throw ValidationException::withMessages([$field => 'This account does not have an active student profile. Please contact support.']);
        }
        Auth::login($user, (bool) $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route('student.student-profile')->with('message', 'Check-in successful. Welcome!');
    }

    private function normalizePhone(string $phone): string
    {
        return preg_replace('/\D/', '', $phone) ?? '';
    }

    private function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /** Check primary and alternate contacts, including legacy contact submissions. */
    private function assertContactsAvailable(?string $phone, ?string $email): void
    {
        $errors = [];
        if ($phone !== null) {
            $phoneExists = User::where('phone', $phone)->exists()
                || StudentPhone::where('phone', $phone)->exists()
                || ContactPoint::where('type', 'phone')->where(function ($query) use ($phone) {
                    $query->where('normalized_value', $phone)->orWhere('value', $phone);
                })->exists()
                || Contacts::whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, '+', ''), '-', ''), ' ', ''), '(', '') = ?", [$phone])->exists();
            if ($phoneExists) {
                $errors['phone'] = $this->duplicateContactMessage('phone', $phone);
            }
        }
        if ($email !== null) {
            $emailExists = User::whereRaw('LOWER(TRIM(email)) = ?', [$email])->exists()
                || StudentEmail::whereRaw('LOWER(TRIM(email)) = ?', [$email])->exists()
                || ContactPoint::where('type', 'email')->whereRaw('LOWER(TRIM(normalized_value)) = ?', [$email])->exists()
                || ContactPoint::where('type', 'email')->whereRaw('LOWER(TRIM(value)) = ?', [$email])->exists()
                || Contacts::whereRaw('LOWER(TRIM(email)) = ?', [$email])->exists();
            if ($emailExists) {
                $errors['email'] = $this->duplicateContactMessage('email', $email);
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function duplicateContactMessage(string $type, ?string $value): string
    {
        $user = null;
        if ($value !== null && $type === 'phone') {
            $user = User::where('phone', $value)->first()
                ?? ContactPoint::where('type', 'phone')
                    ->where(function ($query) use ($value) {
                        $query->where('normalized_value', $value)->orWhere('value', $value);
                    })
                    ->with('user')
                    ->first()?->user
                ?? StudentPhone::where('phone', $value)->with('student.user')->first()?->student?->user;
        } elseif ($value !== null) {
            $user = User::whereRaw('LOWER(TRIM(email)) = ?', [$value])->first()
                ?? ContactPoint::where('type', 'email')
                    ->where(function ($query) use ($value) {
                        $query->whereRaw('LOWER(TRIM(normalized_value)) = ?', [$value])
                            ->orWhereRaw('LOWER(TRIM(value)) = ?', [$value]);
                    })
                    ->with('user')
                    ->first()?->user
                ?? StudentEmail::whereRaw('LOWER(TRIM(email)) = ?', [$value])->with('student.user')->first()?->student?->user;
        }

        $contactName = $type === 'phone' ? 'phone number' : 'email address';
        if (! $user) {
            return "This {$contactName} is already on record. The associated account's primary contact details are unavailable.";
        }

        $primaryContact = $type === 'phone'
            ? ($user->phone ?: 'not available')
            : ($user->email ?: 'not available');
        $primaryLabel = $type === 'phone' ? 'number' : 'email';

        return "This {$contactName} is already registered. Primary {$primaryLabel}: {$primaryContact}.";
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        return in_array($exception->getCode(), ['23000', '23505'], true);
    }
}
