@extends ('accounts.guest')
@section ('title','Masuk ke ruang kelola')
@section ('content')
  <h1>Masuk ke ruang kelola</h1>
  <form class="entry" method="post" action="/login">
    @csrf
    <label
      >Alamat email<input
        type="email"
        name="email"
        required
        value="{{ old('email') }}" /></label
    ><label>Kata sandi<input type="password" name="password" required /></label
    ><button>Masuk</button>
  </form>
  <div class="links">
    <a href="/lupa-kata-sandi">Lupa kata sandi?</a>
    @if ($canRegister)
      <a href="/daftar">Buat akun pengelola pertama</a>
    @endif
  </div>
@endsection
