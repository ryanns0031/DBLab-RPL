@extends('layout')
@section('title','Sign In')
@section('content')
<div class="landing-grid">
  <section class="landing-story">
    <div class="eyebrow"><span class="live-dot"></span> DIGITAL LEARNING LAB · SOFTWARE ENGINEERING</div>
    <h1>Data has a story.<br><span>You are the one<br>who discovers it.</span></h1>
    <p class="lead">Master Databases from your very first query to real-world projects. One space to learn, experiment, and grow.</p>
    <div class="learning-pills"><span>01 &nbsp; Learn</span><span>02 &nbsp; Practice</span><span>03 &nbsp; Build</span></div>
    <div class="sql-scene">
      <div class="editor-bar"><span>● ● ●</span><small>explore.sql</small><span>SQLite</span></div>
      <div class="code-lines">
        <span class="line-no">1</span> <b>SELECT</b> name, class<br>
        <span class="line-no">2</span> <b>FROM</b> students<br>
        <span class="line-no">3</span> <b>WHERE</b> curiosity = <em>'high'</em>;<span class="cursor">▌</span>
      </div>
      <div class="scene-footer"><span class="text-success">✓ Ready to explore</span><span>∞ possibilities</span></div>
    </div>
    <div class="float-chip">▤ &nbsp; db_future</div>
  </section>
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
      </div>
      <button type="submit" class="btn-login">Sign In <span>→</span></button>
    </form>
    
    <div class="login-hint">Use the account registered by your school Administrator.</div>
    <hr>
    <small>Unable to sign in?<br><b>Contact your school Administrator.</b></small>
  </section>
</div>
<div class="landing-bottom"><span>DESIGNED FOR SOFTWARE ENGINEERING STUDENTS</span><div>Guided materials</div><div>Interactive SQL Lab</div><div>Challenges & projects</div><div>Measurable progress</div></div>
<style>
.login-form { margin: 1.5rem 0; }
.form-group { margin-bottom: 1rem; }
.form-group label { display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.3rem; color: #555; }
.form-group input { width: 100%; padding: 0.7rem 1rem; border: 1px solid #ddd; border-radius: 8px; font-size: 0.9rem; outline: none; transition: border-color 0.2s; }
.form-group input:focus { border-color: #4f46e5; }
.password-field { position: relative; }
.password-field input { padding-right: 3rem; }
.password-toggle { position: absolute; top: 50%; right: .55rem; display: grid; place-items: center; width: 2rem; height: 2rem; padding: .35rem; border: 0; border-radius: 6px; background: transparent; color: #64748b; cursor: pointer; transform: translateY(-50%); }
.password-toggle:hover, .password-toggle:focus-visible { background: #eef2ff; color: #4338ca; outline: none; }
.password-toggle svg { width: 1.2rem; height: 1.2rem; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
.btn-login { width: 100%; padding: 0.7rem; background: #4f46e5; color: #fff; border: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600; cursor: pointer; transition: background 0.2s; }
.btn-login:hover { background: #4338ca; }
.alert-danger { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 0.75rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.85rem; }
</style>
@endsection
