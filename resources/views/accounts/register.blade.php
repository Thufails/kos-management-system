@extends ('accounts.guest')
@section ('title','Buat akun pengelola')
@section ('content')
  <header class="auth-heading">
    <div class="eyebrow">Mulai kelola kos</div>
    <h1>Buat akun</h1>
    <p>Daftar untuk menggunakan Kos Griya Adem. Akun baru dapat digunakan setelah disetujui Super Admin.</p>
  </header>
  <form class="auth-form" method="post" action="{{ route('register.store') }}">
    @csrf
    <label for="register-name">Nama lengkap</label>
    <input id="register-name" type="text" name="name" autocomplete="name" maxlength="120" required value="{{ old('name') }}" />
    <label for="register-email">Alamat email</label>
    <input id="register-email" type="email" name="email" autocomplete="email" maxlength="254" required value="{{ old('email') }}" />
    <label for="register-password">Kata sandi</label>
    <input id="register-password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required />
    <label for="register-password-confirmation">Ulangi kata sandi</label>
    <input id="register-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" maxlength="72" required />
    <button type="submit">Buat akun</button>
  </form>
  <div class="auth-links"><a href="/login">Kembali ke halaman masuk</a></div>
@endsection
