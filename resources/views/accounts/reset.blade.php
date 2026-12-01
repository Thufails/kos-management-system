@extends ('accounts.guest')
@section ('title','Atur kata sandi baru')
@section ('content')
  <header class="auth-heading"><div class="eyebrow">Keamanan akun</div><h1>Atur kata sandi baru</h1><p>Buat kata sandi baru untuk akunmu.</p></header>
  <form class="auth-form" method="post" action="/atur-kata-sandi">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}" /><label
      >Alamat email<input
        type="email"
        name="email"
        required
        value="{{ $email }}" /></label
    ><label>Kata sandi<input type="password" name="password" required /></label
    ><label
      >Ulangi kata sandi<input
        type="password"
        name="password_confirmation"
        required /></label
    ><button>Simpan kata sandi</button>
  </form>
@endsection
