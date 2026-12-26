@extends('layout')
@section('title','Forgot Password')
@section('content')
<div class="landing-grid">
  @include('partials.auth-story')
  <section class="login-card">
    <div class="auth-card-head">
      <span class="login-emblem is-forgot">🔑</span>
      <a href="{{ route('login') }}" class="auth-back-link">← Back to Sign In</a>
    </div>
    <div class="eyebrow">PASSWORD RECOVERY</div>
    <h2>Forgot Your<br>Password?</h2>
    <p>Verify your registered student email and NIS to set a new password.</p>

    @if ($errors->any())
      <div class="alert alert-danger">
        @foreach ($errors->all() as $error)
          <div>{{ $error }}</div>
        @endforeach
      </div>
    @endif

    <form method="POST" action="/forgot-password" class="login-form">
      @csrf
      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="name@email.com" autocomplete="email" required>
      </div>

      <div class="form-group">
        <label for="nis">NIS</label>
        <input type="text" id="nis" name="nis" value="{{ old('nis') }}" placeholder="Enter your registered NIS" required>
      </div>

      <div class="auth-row-2">
        <div class="form-group">
          <label for="password">New Password</label>
          <div class="password-field">
            <input type="password" id="password" name="password" placeholder="Min. 8 characters" autocomplete="new-password" minlength="8" required>
            <button type="button" class="password-toggle" data-toggle-password aria-label="Show password" aria-pressed="false">
              <svg class="password-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="password-eye-off" viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.4 0 2.7-.3 3.8-.8"/></svg>
            </button>
          </div>
        </div>
        <div class="form-group">
          <label for="password_confirmation">Confirm Password</label>
          <div class="password-field">
            <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Repeat password" autocomplete="new-password" minlength="8" required>
            <button type="button" class="password-toggle" data-toggle-password aria-label="Show password" aria-pressed="false">
              <svg class="password-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="password-eye-off" viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.4 0 2.7-.3 3.8-.8"/></svg>
            </button>
          </div>
        </div>
      </div>

      <button type="submit" class="btn-login">Reset Password <span>→</span></button>
    </form>

    <div class="auth-note-box">
      <strong>Teacher or Admin account?</strong> Self-service password reset is only available for student accounts. Please contact your school Administrator.
    </div>

    <hr>
    <div class="auth-switch-row">
      <span>Remembered your password?</span>
      <a href="{{ route('login') }}">Sign In</a>
    </div>
  </section>
</div>
<div class="landing-bottom"><span>DESIGNED FOR SOFTWARE ENGINEERING STUDENTS</span><div>Guided materials</div><div>Interactive SQL Lab</div><div>Challenges &amp; projects</div><div>Measurable progress</div></div>
@include('partials.auth-styles')
@endsection
