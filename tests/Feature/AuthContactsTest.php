<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthContactsTest extends TestCase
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

    public function test_register_normalizes_contacts_through_the_shared_trait(): void
    {
        $this->post(route('register'), [
            'first_name' => 'Tanvir',
            'last_name' => 'Ahmed',
            'email' => 'Tanvir@Example.com',
            'phone' => '01712345678',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/login');

        $this->assertSame(1, User::count());
        $this->assertSame('tanvir@example.com', User::first()->email);
        $this->assertSame('01712345678', User::first()->phone);
        $this->assertSame(1, Student::count());
    }

    public function test_register_still_rejects_duplicate_contacts(): void
    {
        $user = User::create([
            'name' => 'Existing',
            'email' => 'existing@example.com',
            'phone' => '01712345678',
            'password' => bcrypt('secret123'),
            'status' => 'active',
            'primary_role_id' => 4,
        ]);

        Student::create([
            'user_id' => $user->id,
            'student_number' => 'STU-000001',
            'first_name' => 'Existing',
            'last_name' => 'Student',
        ]);

        $this->post(route('register'), [
            'first_name' => 'Tanvir',
            'last_name' => 'Ahmed',
            'email' => 'new@example.com',
            'phone' => '01712 345 678',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors(['phone']);

        $this->assertSame(1, User::count());
    }

    public function test_check_in_logs_in_an_existing_student_by_normalized_phone(): void
    {
        $user = User::create([
            'name' => 'Existing',
            'email' => 'existing@example.com',
            'phone' => '01712345678',
            'password' => bcrypt('secret123'),
            'status' => 'active',
            'primary_role_id' => 4,
        ]);

        Student::create([
            'user_id' => $user->id,
            'student_number' => 'STU-000001',
            'first_name' => 'Existing',
            'last_name' => 'Student',
        ]);

        $this->post(route('check-in-store'), ['phone' => '01712-345-678'])
            ->assertRedirect(route('student.student-profile'));

        $this->assertTrue(Auth::check());
        $this->assertSame($user->id, Auth::id());
    }
}
