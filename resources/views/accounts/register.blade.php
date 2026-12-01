@extends ('accounts.guest')
@section ('title','Buat akun pengelola')
@section ('content')
  <header class="auth-heading">
    <div class="eyebrow">Mulai kelola kos</div>
    <h1>Buat akun pengelola</h1>
    <p>Buat akun pertama untuk mulai menggunakan aplikasi. Akun langsung aktif setelah dibuat.</p>
  </header>
  <form class="auth-form" method="post" action="/daftar">
    @csrf
    <label
      >Nama lengkap<input
        type="text"
        name="name"
        required
        value="{{ old('name') }}" /></label
    ><label
      >Alamat email<input
        type="email"
        name="email"
        required
        value="{{ old('email') }}" /></label
    ><label>Kata sandi<input type="password" name="password" required /></label
    ><label
      >Ulangi kata sandi<input
        type="password"
        name="password_confirmation"
        required /></label
    ><button>Buat akun dan masuk</button>
  </form>
  <div class="auth-links"><a href="/login">Kembali ke halaman masuk</a></div>
@endsection
