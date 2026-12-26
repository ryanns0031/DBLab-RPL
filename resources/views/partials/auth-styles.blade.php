<style>
.login-form { margin: 1.5rem 0; }
.form-group { margin-bottom: 1rem; }
.form-group label { display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.3rem; color: var(--muted); }
.form-group input,
.form-group select { width: 100%; padding: 0.7rem 1rem; border: 1px solid var(--line); border-radius: 8px; font-size: 0.9rem; background: var(--panel); color: var(--ink); outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
.form-group input:focus,
.form-group select:focus { border-color: #4f46e5; box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.14); }
.auth-row-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; }
.password-field { position: relative; }
.password-field input { padding-right: 3rem; }
.password-toggle { position: absolute; top: 50%; right: .55rem; display: grid; place-items: center; width: 2rem; height: 2rem; padding: .35rem; border: 0; border-radius: 6px; background: transparent; color: var(--muted); cursor: pointer; transform: translateY(-50%); }
.password-toggle:hover, .password-toggle:focus-visible { background: var(--soft); color: #4f46e5; outline: none; }
.password-toggle svg { width: 1.2rem; height: 1.2rem; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
.auth-aux-links { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-top: 0.55rem; font-size: 0.8rem; }
.auth-aux-links a { font-weight: 600; text-decoration: none; transition: color 0.15s; }
.auth-aux-links .auth-register-link { color: #4f46e5; }
.auth-aux-links .auth-register-link:hover { color: #4338ca; text-decoration: underline; }
.auth-aux-links .auth-forgot-link { color: var(--muted); }
.auth-aux-links .auth-forgot-link:hover { color: #4f46e5; text-decoration: underline; }
.btn-login { width: 100%; padding: 0.72rem 1rem; background: #4f46e5; color: #fff; border: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600; cursor: pointer; transition: background 0.2s; }
.btn-login:hover { background: #4338ca; }
.btn-login:disabled { opacity: 0.7; cursor: not-allowed; }
.auth-card-head { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1.5rem; }
.auth-card-head .login-emblem { margin-bottom: 0; }
.login-emblem.is-register { background: #eef2ff; border-color: #c7d2fe; color: #4f46e5; font-size: 26px; font-weight: 700; }
.login-emblem.is-forgot { background: #fffbeb; border-color: #fde68a; color: #d97706; font-size: 22px; }
.auth-back-link { font-size: 0.8rem; font-weight: 600; color: var(--muted); text-decoration: none; }
.auth-back-link:hover { color: #4f46e5; }
.auth-switch-row { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; font-size: 0.8rem; color: var(--muted); }
.auth-switch-row a { font-weight: 600; color: #4f46e5; }
.auth-switch-row a:hover { text-decoration: underline; }
.auth-note-box { margin-top: 1rem; padding: 0.75rem 0.9rem; border-radius: 8px; border: 1px solid var(--line); background: var(--canvas); font-size: 0.78rem; color: var(--muted); line-height: 1.55; }
.auth-note-box strong { color: var(--ink); }
.alert-danger { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 0.75rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.85rem; }
[data-bs-theme=dark] .auth-aux-links .auth-register-link,
[data-bs-theme=dark] .auth-switch-row a { color: #818cf8; }
[data-bs-theme=dark] .login-emblem.is-register { background: rgba(79, 70, 229, 0.16); border-color: rgba(129, 140, 248, 0.35); color: #a5b4fc; }
[data-bs-theme=dark] .login-emblem.is-forgot { background: rgba(217, 119, 6, 0.16); border-color: rgba(251, 191, 36, 0.35); color: #fbbf24; }
[data-bs-theme=dark] .alert-danger { background: rgba(220, 38, 38, 0.14); border-color: rgba(248, 113, 113, 0.35); color: #fca5a5; }
@media (max-width: 560px) {
  .auth-row-2 { grid-template-columns: 1fr; gap: 0; }
}
</style>
