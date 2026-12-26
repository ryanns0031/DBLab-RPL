@extends('layout')
@section('title','Sign In')
@section('content')
<div class="landing-grid">
  @include('partials.auth-story')
  <section class="login-card">
    <span class="login-emblem">↗</span>
    <div class="eyebrow">WELCOME</div>
    <h2>Sign in to<br>Your Account.</h2>
    <p>Enter your email and password to continue learning.</p>

    @if ($errors->any())
      <div class="alert alert-danger">
        @foreach ($errors->all() as $error)
          <div>{{ $error }}</div>
        @endforeach
      </div>
    @endif

    <form method="POST" action="/login" class="login-form">
      @csrf
      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="name@email.com" required>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <div class="password-field">
          <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
          <button type="button" class="password-toggle" data-toggle-password aria-label="Show password" aria-pressed="false">
            <svg class="password-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="password-eye-off" viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.4 0 2.7-.3 3.8-.8"/></svg>
          </button>
        </div>
        <div class="auth-aux-links">
          <a href="{{ route('register') }}" class="auth-register-link">Register account</a>
          <a href="{{ route('password.request') }}" class="auth-forgot-link">Forgot password?</a>
        </div>
      </div>
      <button type="submit" class="btn-login">Sign In <span>→</span></button>
    </form>

    <div class="login-hint">Use your registered account or create a new student account to get started.</div>
    <hr>
    <small>Unable to sign in?<br><b>Contact your school Administrator.</b></small>
  </section>
</div>
<div class="landing-bottom"><span>DESIGNED FOR SOFTWARE ENGINEERING STUDENTS</span><div>Guided materials</div><div>Interactive SQL Lab</div><div>Challenges &amp; projects</div><div>Measurable progress</div></div>
@include('partials.auth-styles')
@endsection
