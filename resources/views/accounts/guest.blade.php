<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <meta name="theme-color" content="#f4f4ed" />
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2" />
  <title>@yield ('title') · Kos Griya Adem</title>
  <style>
    :root {
      color-scheme: light;
      --ink: #24362d;
      --muted: #68756b;
      --sage: #46594b;
      --sage-light: #dfe8d9;
      --orange: #d98952;
      --paper: #fff;
      --line: #e4e7dd;
    }
    * { box-sizing: border-box; }
    body {
      min-height: 100vh;
      margin: 0;
      color: var(--ink);
      background: #f4f4ed;
      font: 16px/1.55 "Segoe UI", system-ui, sans-serif;
    }
    .auth-shell {
      position: relative;
      isolation: isolate;
      min-height: 100vh;
      min-height: 100svh;
      display: grid;
      grid-template-columns: minmax(360px, 0.9fr) minmax(520px, 1.1fr);
    }
    .auth-shell::before {
      position: absolute;
      z-index: 0;
      inset: 0 auto 0 0;
      width: calc(45vw + clamp(120px, 15vw, 280px));
      background-image: linear-gradient(180deg, #19251c12 20%, #19251ce8 100%), url('/images/griya-adem-boarding-house.png');
      background-position: left center;
      background-size: cover;
      content: "";
      pointer-events: none;
    }
    .auth-shell::after {
      position: absolute;
      z-index: 1;
      inset: 0 auto 0 max(180px, calc(45vw - 216px));
      width: clamp(480px, 40vw, 780px);
      background: linear-gradient(90deg, #f5f6f000 0%, #f5f6f04d 28%, #f5f6f0d9 68%, #f5f6f0 100%);
      -webkit-backdrop-filter: blur(8px);
      backdrop-filter: blur(8px);
      content: "";
      pointer-events: none;
      -webkit-mask-image: linear-gradient(90deg, transparent 0%, #000 28%, #000 100%);
      mask-image: linear-gradient(90deg, transparent 0%, #000 28%, #000 100%);
    }
    .auth-brand-panel {
      position: relative;
      z-index: 2;
      display: flex;
      min-height: 100vh;
      flex-direction: column;
      justify-content: space-between;
      overflow: hidden;
      padding: clamp(30px, 5vw, 72px);
      color: #fff;
      background: transparent;
    }
    .auth-brand-panel::before,
    .auth-brand-panel::after {
      position: absolute;
      z-index: 0;
      border: 1px solid #ffffff20;
      border-radius: 50%;
      content: "";
      pointer-events: none;
    }
    .auth-brand-panel::before {
      width: 490px;
      height: 490px;
      right: -230px;
      bottom: 15%;
    }
    .auth-brand-panel::after {
      width: 360px;
      height: 360px;
      right: -165px;
      bottom: calc(15% + 65px);
    }
    .brand-lockup,
    .brand-copy,
    .brand-art,
    .brand-foot { position: relative; z-index: 1; }
    .brand-lockup {
      display: inline-flex;
      width: fit-content;
      align-items: center;
      gap: 13px;
      color: #fff;
      text-decoration: none;
    }
    .brand-mark {
      display: grid;
      width: 48px;
      height: 48px;
      place-items: center;
      border: 1px solid #ffffff4d;
      border-radius: 16px;
      background: #ffffff17;
      color: #f4bd91;
    }
    .brand-mark svg { width: 29px; height: 29px; }
    .auth-image-blend { display: none; }
    .brand-name {
      font-size: 21px;
      font-weight: 750;
      letter-spacing: -0.8px;
    }
    .brand-name span { color: #f3b27d; }
    .brand-copy { max-width: 520px; margin-top: auto; padding-top: 70px; text-shadow: 0 2px 16px #17261e55; }
    .eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 9px;
      margin-bottom: 18px;
      color: #fff;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 1.7px;
      text-transform: uppercase;
    }
    .eyebrow::before {
      width: 24px;
      height: 2px;
      background: #f3b27d;
      content: "";
    }
    .brand-copy h2 {
      max-width: 470px;
      margin: 0;
      font-size: clamp(34px, 4vw, 54px);
      line-height: 1.08;
      letter-spacing: -2px;
    }
    .brand-copy p {
      max-width: 410px;
      margin: 18px 0 0;
      color: #fff;
      font-size: 16px;
    }
    .brand-art { display: none; }
    .feature-list { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 25px; }
    .feature { display: inline-flex; align-items: center; gap: 8px; padding: 9px 12px; border: 1px solid #ffffff55; border-radius: 12px; background: #24362d88; color: #fff; font-size: 13px; backdrop-filter: blur(8px); }
    .feature svg { width: 18px; height: 18px; color: #e4ebc9; }
    .brand-foot {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-top: 10px;
      color: #d8e0d7;
      font-size: 13px;
    }
    .brand-foot svg { width: 16px; height: 16px; color: #f3b27d; }
    .auth-main {
      position: relative;
      z-index: 2;
      display: grid;
      min-height: 100vh;
      min-height: 100svh;
      place-items: center;
      padding: 40px clamp(24px, 6vw, 96px);
      overflow-y: auto;
      background: transparent;
    }
    .auth-card { position: relative; z-index: 1; width: min(100%, 530px); padding: clamp(24px, 3.2vw, 38px); border: 1px solid #e3e8df; border-radius: 28px; background: #ffffffd9; box-shadow: 0 22px 70px #34463816; }
    .auth-card:has(#register-name) { margin-block: auto; }
    .mobile-brand { display: none; }
    .auth-heading { margin-bottom: 30px; }
    .auth-heading .eyebrow { margin-bottom: 10px; color: #718072; }
    .auth-heading h1 {
      margin: 0;
      color: var(--ink);
      font-size: clamp(32px, 4vw, 42px);
      line-height: 1.12;
      letter-spacing: -1.8px;
    }
    .auth-heading p { margin: 12px 0 0; color: var(--muted); }
    .notice {
      margin: 0 0 18px;
      padding: 12px 14px;
      border: 1px solid #cbd8c8;
      border-radius: 10px;
      background: #e8ede3;
      color: #354b39;
      font-size: 14px;
    }
    .notice[role="alert"] { border-color: #f0d0c0; background: #fff2eb; color: #853d2b; }
    .auth-form { display: grid; gap: 9px; margin: 0; }
    .auth-form > label {
      color: #414e43;
      font-size: 14px;
      font-weight: 600;
    }
    .auth-form input {
      width: 100%;
      min-height: 48px;
      padding: 11px 13px;
      border: 1px solid #cbd3c7;
      border-radius: 10px;
      outline: 0;
      background: var(--paper);
      color: var(--ink);
      font: inherit;
      transition: border-color .15s ease, box-shadow .15s ease;
    }
    .auth-form input:focus {
      border-color: #849b83;
      box-shadow: 0 0 0 4px #849b832b;
    }
    .auth-form button {
      display: inline-flex;
      min-height: 49px;
      align-items: center;
      justify-content: center;
      gap: 9px;
      margin-top: 4px;
      border: 1px solid var(--sage);
      border-radius: 10px;
      background: var(--sage);
      color: white;
      font: inherit;
      font-weight: 700;
      cursor: pointer;
      transition: background .15s ease, transform .15s ease;
    }
    .auth-form button:hover { transform: translateY(-1px); background: #536b59; }
    .auth-form > input { margin-bottom: 9px; }
    .password-field { position: relative; margin-bottom: 7px; }
    .password-field input { padding-right: 48px; }
    .password-toggle { position: absolute; top: 50%; right: 5px; display: grid; width: 36px; height: 36px; min-height: 0 !important; margin: 0 !important; padding: 0; place-items: center; transform: translateY(-50%) !important; transition: none !important; border: 0 !important; border-radius: 8px !important; background: transparent !important; color: #68796a !important; cursor: pointer; }
    .password-toggle:hover,
    .password-toggle:focus,
    .password-toggle:active { background: transparent !important; box-shadow: none !important; }
    .password-toggle svg { width: 20px; height: 20px; }
    .password-toggle .eye-open { display: none; }
    .password-toggle[aria-pressed="true"] .eye-open { display: block; }
    .password-toggle[aria-pressed="true"] .eye-closed { display: none; }
    .auth-options { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: -3px; font-size: 14px; }
    .auth-form .remember-option { display: inline-flex; align-items: center; gap: 8px; color: var(--ink); font-weight: 500; }
    .remember-option input { width: 17px; height: 17px; min-height: 17px !important; margin: 0; padding: 0; accent-color: var(--sage); }
    .auth-links {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 6px;
      margin-top: 24px;
      font-size: 14px;
    }
    .auth-links span { color: var(--muted); }
    .auth-links a { color: #46594b; text-underline-offset: 3px; }
    .auth-links a:hover { color: #b96635; }
    .auth-divider { height: 1px; margin: 25px 0 17px; background: var(--line); }
    .secure-note { display: flex; align-items: center; gap: 8px; color: #7a837a; font-size: 12px; }
    .secure-note svg { width: 15px; height: 15px; color: #849b83; }
    @media (max-height: 820px) and (min-width: 821px) {
      .auth-main { padding-top: 16px; padding-bottom: 16px; }
      .auth-card { padding-top: 22px; padding-bottom: 22px; }
      .auth-heading { margin-bottom: 20px; }
      .auth-divider { margin-top: 16px; margin-bottom: 12px; }
    }
    @media (max-width: 820px) {
      .auth-shell { display: block; }
      .auth-shell::before, .auth-shell::after { display: none; }
      .auth-brand-panel { display: flex; min-height: 190px; max-height: 220px; height: 24vh; padding: 22px; background-image: linear-gradient(180deg, #19251c12 20%, #19251c66 75%, #f5f6f0 100%), url('/images/griya-adem-boarding-house.png'); background-position: center 56%; background-size: cover; }
      .auth-brand-panel::before, .auth-brand-panel::after, .auth-brand-panel .brand-copy, .auth-brand-panel .brand-foot { display: none; }
      .auth-brand-panel .brand-lockup { align-self: flex-start; }
      .auth-image-blend { position: absolute; z-index: 0; right: 0; bottom: 0; left: 0; display: block; height: 54px; background: linear-gradient(180deg, #f5f6f000 0%, #f5f6f055 45%, #f5f6f0 100%); pointer-events: none; }
      .auth-main { position: relative; min-height: auto; place-items: start center; padding: 8px 22px 28px; background: #f5f6f0; }
      .auth-main:has(#register-name) { padding-top: 4px; }
      .auth-card:has(#register-name) { padding-block: 22px; }
      .auth-card:has(#register-name) .auth-heading { margin-bottom: 16px; }
      .auth-card:has(#register-name) .auth-heading p { margin-top: 8px; }
      .auth-card:has(#register-name) .auth-form { gap: 7px; }
      .auth-card:has(#register-name) .auth-form input { min-height: 44px; padding-block: 8px; }
      .auth-card:has(#register-name) .auth-links { margin-top: 16px; }
      .mobile-brand { display: none; }
    }
    @media (max-width: 480px) {
      .auth-main { padding: 12px 14px 24px; }
      .auth-card { padding: 25px 20px; border-radius: 22px; }
      .auth-heading { margin-bottom: 24px; }
      .auth-heading h1 { font-size: 34px; }
      .auth-form { gap: 15px; }
      .auth-card:has(#register-name) { padding: 20px 18px; }
      .auth-card:has(#register-name) .auth-heading h1 { font-size: 30px; }
      .auth-card:has(#register-name) .auth-form { gap: 6px; }
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
    }
  </style>
</head>
<body>
  <div class="auth-shell">
    <aside class="auth-brand-panel" aria-label="Kos Griya Adem">
      <span class="auth-image-blend" aria-hidden="true"></span>
      <a class="brand-lockup" href="/login" aria-label="Kos Griya Adem">
        <span class="brand-mark">
          <svg viewBox="0 0 32 32" fill="none" aria-hidden="true">
            <path d="M5 14.5 16 6l11 8.5V26H5V14.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
            <path d="M12 26v-8h8v8M3 14.5 16 4l13 10.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M23 8V5h3v5" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
          </svg>
        </span>
        <span class="brand-name">Kos <span>Griya Adem</span></span>
      </a>
      <div class="brand-copy">
        <h2>Kos Griya Adem</h2>
        <div class="eyebrow">Management System</div>
        <p>Kelola Kos Lebih Mudah, Nyaman, dan Terorganisir.</p>
        <div class="feature-list" aria-label="Fitur aplikasi">
          <span class="feature"><svg viewBox="0 0 24 24" fill="none"><path d="M3 10h18v10H3zM6 10V7h12v3M7 20v-4h4v4m4-4h3v4" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>Manajemen Kamar</span>
          <span class="feature"><svg viewBox="0 0 24 24" fill="none"><circle cx="9" cy="8" r="3" stroke="currentColor" stroke-width="1.7"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m2-9a3 3 0 1 0 0-6m1 9a5 5 0 0 1 3 5v1" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>Data Penghuni</span>
          <span class="feature"><svg viewBox="0 0 24 24" fill="none"><rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M3 10h18m-14 5h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>Pembayaran</span>
        </div>
      </div>
      <svg class="brand-art" viewBox="0 0 520 300" fill="none" aria-hidden="true">
        <ellipse cx="260" cy="263" rx="203" ry="24" fill="#1E3328" fill-opacity=".28" />
        <path d="m75 205 185-99 185 99-185 94-185-94Z" fill="#DCE5D4" />
        <path d="m103 198 157-82 157 82-157 81-157-81Z" fill="#F5F4E9" />
        <path d="M136 120 260 52l124 68v104l-124 67-124-67V120Z" fill="#718875" stroke="#DDE7D8" stroke-width="3" />
        <path d="m136 120 124 67 124-67-124-68-124 68Z" fill="#E7EBDD" stroke="#DDE7D8" stroke-width="3" stroke-linejoin="round" />
        <path d="M260 187v104" stroke="#DDE7D8" stroke-width="3" />
        <path d="M160 132v48l26 14v-48l-26-14ZM208 158v48l26 14v-48l-26-14ZM287 206v-46l27-15v47l-27 14ZM336 180v-47l25-14v47l-25 14Z" fill="#35493B" stroke="#DDE7D8" stroke-width="3" stroke-linejoin="round" />
        <path d="m260 52 65 35-124 67-65-34 124-68Z" fill="#F2B681" />
        <path d="m136 120 124 67 124-67" stroke="#fff" stroke-opacity=".7" stroke-width="3" />
        <path d="M70 238h40m300 0h40" stroke="#F3B27D" stroke-opacity=".7" stroke-width="2" stroke-linecap="round" />
        <circle cx="91" cy="237" r="4" fill="#F3B27D" />
        <circle cx="429" cy="237" r="4" fill="#F3B27D" />
      </svg>
      <div class="brand-foot">
        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m10 2 2.3 5.7L18 10l-5.7 2.3L10 18l-2.3-5.7L2 10l5.7-2.3L10 2Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /></svg>
        Pengelolaan kos, lebih tertata.
      </div>
    </aside>
    <main class="auth-main">
      <section class="auth-card">
        <a class="brand-lockup mobile-brand" href="/login" aria-label="Kos Griya Adem">
          <span class="brand-mark">
            <svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M5 14.5 16 6l11 8.5V26H5V14.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" /><path d="M12 26v-8h8v8M3 14.5 16 4l13 10.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </span>
          <span class="brand-name" style="color:var(--ink)">Kos <span>Griya Adem</span></span>
        </a>
        @if (session('status') || session('success'))
          <p class="notice" role="status">{{ session('status') ?? session('success') }}</p>
        @endif
        @if ($errors->any())
          <p class="notice" role="alert">{{ $errors->first() }}</p>
        @endif
        @yield ('content')
        @if (request()->is('login'))
        <div class="auth-links">
          <span>Belum punya akun?</span>
          <a href="{{ route('register') }}">Buat akun</a>
        </div>
        <div class="auth-divider"></div>
        <div class="secure-note">
          <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 2.5 16 5v4.2c0 4-2.5 6.8-6 8.3-3.5-1.5-6-4.3-6-8.3V5l6-2.5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="m7.5 9.8 1.7 1.7 3.5-3.8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
          Akses akun dikelola dengan aman.
        </div>
        @endif
      </section>
    </main>
  </div>
</body>
</html>
