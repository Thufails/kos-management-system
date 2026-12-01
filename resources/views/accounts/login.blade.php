@extends ('accounts.guest')
@section ('title','Masuk ke ruang kelola')
@section ('content')
  <header class="auth-heading">
    <div class="brand-lockup" style="margin:0 auto 25px;color:var(--ink)">
      <span class="brand-mark" style="border-color:#dfe8d9;background:#dfe8d9;color:#46594b">
        <svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M5 14.5 16 6l11 8.5V26H5V14.5ZM3 14.5 16 4l13 10.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </span>
      <span><span class="brand-name" style="display:block">Kos Griya Adem</span><small style="font-size:10px;letter-spacing:2px;color:#68796a">MANAGEMENT SYSTEM</small></span>
    </div>
    <div class="eyebrow">Selamat datang kembali</div>
    <h1>Selamat Datang Kembali</h1>
    <p>Masuk ke ruang pengelolaan Kos Griya Adem.</p>
  </header>
  <form class="auth-form" method="post" action="/login">
    @csrf
    <label for="login-email">Alamat Email</label>
    <input
      id="login-email"
      type="email"
      name="email"
      placeholder="Masukkan alamat email"
      autocomplete="username"
      required
      value="{{ old('email') }}"
    />
    <label for="login-password">Kata Sandi</label>
    <div class="password-field">
      <input
        id="login-password"
        type="password"
        name="password"
        placeholder="Masukkan kata sandi"
        autocomplete="current-password"
        required
      />
      <button
        class="password-toggle"
        type="button"
        aria-label="Tampilkan kata sandi"
        aria-pressed="false"
        data-password-toggle="login-password"
      >
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <g class="eye-closed">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" stroke="currentColor" stroke-width="1.7" />
            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.7" />
            <path d="m4 20 16-16" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
          </g>
          <g class="eye-open">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" stroke="currentColor" stroke-width="1.7" />
            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.7" />
          </g>
        </svg>
      </button>
    </div>
    <div class="auth-options">
      <label class="remember-option" for="login-remember">
        <input id="login-remember" type="checkbox" name="remember" value="1" @checked (old('remember')) />
        Ingat saya
      </label>
      <a href="/lupa-kata-sandi">Lupa kata sandi?</a>
    </div>
    <button>Masuk</button>
  </form>
  <div class="auth-links">
    @if ($canRegister)
      <a href="/daftar">Buat akun pengelola pertama</a>
    @endif
  </div>
  <script>
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
      button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      });
    });
  </script>
@endsection
