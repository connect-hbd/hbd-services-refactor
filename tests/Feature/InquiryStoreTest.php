<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\student\AcademicInformation;
use App\Models\student\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InquiryStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('roles')->insert([
            'id' => 4,
            'name' => 'student',
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_it_creates_and_then_updates_the_same_student(): void
    {
        $payload = [
            'first_name' => 'Tanvir',
            'last_name' => 'Ahmed',
            'email' => 'Tanvir@Example.com',
            'phone' => '01712345678',
            'district_id' => 'BD1004',
            'aq_exam_name' => 'HSC',
            'aq_college_name' => 'Test College',
            'is_attend_english_proficiency_test' => 'yes',
            'ep_exam_name' => 'Ielts',
            'ep_overall' => '7.5',
            'consent' => 1,
            'form_type' => 'book-appointment',
        ];

        $this->postJson(route('inquiries.store'), $payload)
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame(1, User::count());
        $this->assertSame(1, Student::count());
        $this->assertSame(1, Inquiry::count());
        $this->assertSame('tanvir@example.com', User::first()->email);
        $this->assertSame('01712345678', User::first()->phone);
        $this->assertSame('HSC', AcademicInformation::first()->highest_degree);
        $this->assertNotNull(Inquiry::first()->consent_at);
        $this->assertSame('book-appointment', Inquiry::first()->form_type);
        $this->assertSame('website', Inquiry::first()->source);
        $this->assertCount(1, Student::first()->englishProficiency->exams);

        $payload['first_name'] = 'Rahim';
        $payload['last_name'] = 'Khan';
        $payload['is_attend_english_proficiency_test'] = 'will_sit';
        $payload['ep_tentative_date'] = now()->addMonth()->toDateString();
        unset($payload['ep_exam_name'], $payload['ep_overall']);

        $this->postJson(route('inquiries.store'), $payload)
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame(1, User::count());
        $this->assertSame(1, Student::count());
        $this->assertSame(2, Inquiry::count());
        $this->assertSame('Rahim', Student::first()->first_name);
        $this->assertSame('will', Student::first()->englishProficiency->status);
        $this->assertCount(0, Student::first()->englishProficiency->exams);
    }

    public function test_a_matching_phone_updates_the_existing_profile_without_creating_a_duplicate(): void
    {
        $user = User::create([
            'name' => 'New Student',
            'email' => 'new@example.com',
            'phone' => '01712345678',
            'password' => bcrypt('secret123'),
            'status' => 'active',
            'primary_role_id' => 4,
        ]);

        Student::create([
            'user_id' => $user->id,
            'student_number' => 'STU-000001',
            'first_name' => 'New',
            'last_name' => 'Student',
        ]);

        $this->postJson(route('inquiries.store'), [
            'first_name' => 'Tanvir',
            'last_name' => 'Ahmed',
            'email' => 'new@example.com',
            'phone' => '01712345678',
            'aq_exam_name' => 'HSC',
            'aq_college_name' => 'Test College',
            'is_attend_english_proficiency_test' => 'will_sit',
            'ep_tentative_date' => now()->addMonth()->toDateString(),
        ])->assertOk();

        $this->assertSame(1, User::count());
        $this->assertSame(1, Student::count());
        $this->assertSame('Tanvir', Student::first()->first_name);
    }

    public function test_it_matches_students_by_alternate_phone_and_email(): void
    {
        $user = User::create([
            'name' => 'Existing Student',
            'email' => 'primary@example.com',
            'phone' => '01799999999',
            'password' => bcrypt('secret123'),
            'status' => 'active',
            'primary_role_id' => 4,
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'student_number' => 'STU-000001',
            'first_name' => 'Existing',
            'last_name' => 'Student',
        ]);

        $student->phones()->create(['phone' => '01733333333', 'sort_order' => 0]);
        $student->emails()->create(['email' => 'alternate@example.com', 'sort_order' => 0]);

        $this->postJson(route('inquiries.store'), [
            'first_name' => 'Updated',
            'last_name' => 'Student',
            'email' => 'alternate@example.com',
            'phone' => '01733333333',
            'aq_exam_name' => 'HSC',
            'aq_college_name' => 'Test College',
            'is_attend_english_proficiency_test' => 'will_sit',
            'ep_tentative_date' => now()->addMonth()->toDateString(),
        ])->assertOk();

        $this->assertSame(1, User::count());
        $this->assertSame(1, Student::count());
        $this->assertSame('Updated', Student::first()->first_name);
    }

    public function test_it_rejects_conflicting_contacts_from_two_different_profiles(): void
    {
        foreach ([
            ['name' => 'One', 'email' => 'one@example.com', 'phone' => '01711111111'],
            ['name' => 'Two', 'email' => 'two@example.com', 'phone' => '01722222222'],
        ] as $index => $data) {
            $user = User::create($data + [
                'password' => bcrypt('secret123'),
                'status' => 'active',
                'primary_role_id' => 4,
            ]);

            Student::create([
                'user_id' => $user->id,
                'student_number' => 'STU-'.str_pad((string) $index, 6, '0', STR_PAD_LEFT),
                'first_name' => $data['name'],
                'last_name' => 'Student',
            ]);
        }

        $this->postJson(route('inquiries.store'), [
            'first_name' => 'Tanvir',
            'last_name' => 'Ahmed',
            'email' => 'one@example.com',
            'phone' => '01722222222',
            'aq_exam_name' => 'HSC',
            'aq_college_name' => 'Test College',
            'is_attend_english_proficiency_test' => 'will_sit',
            'ep_tentative_date' => now()->addMonth()->toDateString(),
        ])->assertStatus(422)->assertJsonValidationErrors(['phone']);

        $this->assertSame(2, User::count());
    }
}
