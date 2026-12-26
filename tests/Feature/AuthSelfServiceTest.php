<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthSelfServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_page_shows_register_and_forgot_password_links_below_password(): void
    {
        $response = $this->get('/')->assertOk();

        $response->assertSee('Register account');
        $response->assertSee('Forgot password?');
        $response->assertSee('href="'.route('register').'"', false);
        $response->assertSee('href="'.route('password.request').'"', false);

        $html = $response->getContent();
        $passwordPos = strpos($html, 'name="password"');
        $registerPos = strpos($html, 'Register account');
        $forgotPos = strpos($html, 'Forgot password?');
        $submitPos = strpos($html, 'class="btn-login"');

        $this->assertNotFalse($passwordPos);
        $this->assertGreaterThan($passwordPos, $registerPos);
        $this->assertGreaterThan($passwordPos, $forgotPos);
        $this->assertLessThan($submitPos, $registerPos);
        $this->assertLessThan($submitPos, $forgotPos);
    }

    public function test_student_can_register_and_is_logged_in_to_dashboard(): void
    {
        $class = SchoolClass::where('status', 'aktif')->firstOrFail();

        $this->get('/register')
            ->assertOk()
            ->assertSee('Create Your')
            ->assertSee($class->name);

        $response = $this->post('/register', [
            'name' => 'Siti Rahma',
            'nis' => '24998877',
            'class_id' => $class->id,
            'email' => 'Siti.Rahma@Example.com',
            'password' => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
        ]);

        $response->assertRedirect('/siswa/dashboard');

        $student = User::where('email', 'siti.rahma@example.com')->first();
        $this->assertNotNull($student);
        $this->assertSame('siswa', $student->role);
        $this->assertSame('aktif', $student->status);
        $this->assertSame('24998877', $student->nis);
        $this->assertSame($class->id, $student->class_id);
        $this->assertTrue(Hash::check('SecretPass123', $student->password));
        $this->assertAuthenticatedAs($student);

        $this->assertTrue(
            DB::table('class_students')
                ->where('student_id', $student->id)
                ->where('class_id', $class->id)
                ->exists()
        );
    }

    public function test_registration_rejects_duplicate_email_duplicate_nis_and_inactive_class(): void
    {
        $existingStudent = User::where('role', 'siswa')->firstOrFail();
        $inactiveClass = SchoolClass::create([
            'name' => 'XII RPL Nonaktif',
            'level' => 'XII',
            'academic_year_id' => $existingStudent->schoolClass->academic_year_id,
            'status' => 'nonaktif',
        ]);

        $this->post('/register', [
            'name' => 'Duplicate User',
            'nis' => $existingStudent->nis,
            'class_id' => $inactiveClass->id,
            'email' => $existingStudent->email,
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ])->assertSessionHasErrors(['email', 'nis', 'class_id', 'password']);

        $this->assertGuest();
    }

    public function test_student_can_reset_password_with_matching_email_and_nis(): void
    {
        $student = User::where('role', 'siswa')->where('status', 'aktif')->firstOrFail();

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Forgot Your');

        $this->post('/forgot-password', [
            'email' => strtoupper($student->email),
            'nis' => $student->nis,
            'password' => 'NewPassword999',
            'password_confirmation' => 'NewPassword999',
        ])->assertRedirect('/')->assertSessionHas('success');

        $student->refresh();
        $this->assertTrue(Hash::check('NewPassword999', $student->password));

        $this->post('/login', [
            'email' => $student->email,
            'password' => 'NewPassword999',
        ])->assertRedirect('/siswa/dashboard');
    }

    public function test_forgot_password_rejects_wrong_nis_and_never_resets_admin_or_teacher(): void
    {
        $student = User::where('role', 'siswa')->firstOrFail();
        $originalStudentHash = $student->password;

        $this->post('/forgot-password', [
            'email' => $student->email,
            'nis' => 'WRONG-NIS-999',
            'password' => 'NewPassword999',
            'password_confirmation' => 'NewPassword999',
        ])->assertSessionHasErrors('email');

        $student->refresh();
        $this->assertSame($originalStudentHash, $student->password);

        $admin = User::where('role', 'admin')->firstOrFail();
        $admin->forceFill(['nis' => '99999'])->save();
        $originalAdminHash = $admin->password;

        $this->post('/forgot-password', [
            'email' => $admin->email,
            'nis' => '99999',
            'password' => 'HackedPass999',
            'password_confirmation' => 'HackedPass999',
        ])->assertSessionHasErrors('email');

        $admin->refresh();
        $this->assertSame($originalAdminHash, $admin->password);
    }

    public function test_authenticated_users_are_redirected_away_from_register_and_forgot_password(): void
    {
        $student = User::where('role', 'siswa')->firstOrFail();

        $this->actingAs($student)->get('/register')->assertRedirect('/siswa/dashboard');
        $this->actingAs($student)->get('/forgot-password')->assertRedirect('/siswa/dashboard');
    }
}
