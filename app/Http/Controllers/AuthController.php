<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function showRegister()
    {
        if (Auth::check()) {
            return redirect('/'.Auth::user()->role.'/dashboard');
        }

        $classes = SchoolClass::where('status', 'aktif')
            ->orderBy('level')
            ->orderBy('name')
            ->get();

        return view('auth.register', compact('classes'));
    }

    public function register(Request $r)
    {
        if (Auth::check()) {
            return redirect('/'.Auth::user()->role.'/dashboard');
        }

        $r->merge([
            'name' => trim((string) $r->input('name', '')),
            'email' => strtolower(trim((string) $r->input('email', ''))),
            'nis' => trim((string) $r->input('nis', '')),
        ]);

        $data = $r->validate([
            'name' => ['required', 'string', 'max:120'],
            'nis' => ['required', 'string', 'max:50', Rule::unique('users', 'nis')],
            'class_id' => ['required', Rule::exists('classes', 'id')->where('status', 'aktif')],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $student = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'siswa',
                'status' => 'aktif',
                'nis' => $data['nis'],
                'class_id' => $data['class_id'],
            ]);

            DB::table('class_students')->insert([
                'student_id' => $student->id,
                'class_id' => $student->class_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $student->id,
                'description' => 'Student self-registration succeeded',
            ]);

            return $student;
        });

        Auth::login($user);
        $r->session()->regenerate();

        return redirect('/siswa/dashboard')->with('success', 'Account created successfully. Welcome to DBLab RPL!');
    }

    public function showForgotPassword()
    {
        if (Auth::check()) {
            return redirect('/'.Auth::user()->role.'/dashboard');
        }

        return view('auth.forgot-password');
    }

    public function resetPassword(Request $r)
    {
        if (Auth::check()) {
            return redirect('/'.Auth::user()->role.'/dashboard');
        }

        $r->merge([
            'email' => strtolower(trim((string) $r->input('email', ''))),
            'nis' => trim((string) $r->input('nis', '')),
        ]);

        $data = $r->validate([
            'email' => ['required', 'email', 'max:190'],
            'nis' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::where('email', $data['email'])
            ->where('role', 'siswa')
            ->first();

        $nisMatches = $user
            && $user->status === 'aktif'
            && filled($user->nis)
            && hash_equals(strtolower(trim((string) $user->nis)), strtolower($data['nis']));

        if (! $nisMatches) {
            return back()
                ->withInput($r->only('email', 'nis'))
                ->withErrors(['email' => 'We could not verify that email and NIS combination. Please check your details or contact your school Administrator.']);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
        ])->save();

        ActivityLog::create([
            'user_id' => $user->id,
            'description' => 'Student password reset succeeded',
        ]);

        return redirect('/')->with('success', 'Password updated successfully. You can now sign in with your new password.');
    }

    public function login(Request $r)
    {
        $credentials = $r->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', strtolower($credentials['email']))->first();

        if (! $user || ! $user->password || ! Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors(['email' => 'Invalid email or password.']);
        }

        if ($user->status !== 'aktif') {
            return back()->withErrors(['email' => 'Your account is currently inactive. Please contact the Administrator.']);
        }

        Auth::login($user);
        $r->session()->regenerate();
        Audit::log('Email sign-in succeeded');

        return redirect('/'.$user->role.'/dashboard');
    }

    public function redirect()
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect('/')->withErrors(['login' => 'Google sign-in is not configured yet. Please contact the Administrator.']);
        }

        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $r)
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            report($e);

            return redirect('/')->withErrors(['login' => 'Google sign-in failed or the session expired. Please try again.']);
        }
        $email = strtolower($google->getEmail() ?? '');
        $domain = strtolower(config('services.google.allowed_domain') ?? '');
        if (! ($google->user['verified_email'] ?? $google->user['email_verified'] ?? false) || ($domain && substr(strrchr($email, '@') ?: '', 1) !== $domain)) {
            return redirect('/')->withErrors(['login' => 'Google email is not verified or the domain is not allowed.']);
        }
        $u = User::where('email', $email)->first();
        if (! $u) {
            return redirect('/')->withErrors(['login' => 'Your Google account is not registered on DBLab RPL. Please contact the Administrator.']);
        }
        if ($u->status !== 'aktif') {
            return redirect('/')->withErrors(['login' => 'Your account is currently inactive. Please contact the Administrator.']);
        }
        if ($u->google_id && $u->google_id !== (string) $google->getId()) {
            return redirect('/')->withErrors(['login' => 'Google identity mismatch. Please contact the Administrator.']);
        }
        $u->update(['google_id' => (string) $google->getId(), 'avatar' => $google->getAvatar(), 'email_verified_at' => now()]);
        Auth::login($u);
        $r->session()->regenerate();
        Audit::log('Google sign-in succeeded');

        return redirect('/'.$u->role.'/dashboard');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }
}
