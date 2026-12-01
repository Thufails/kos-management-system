@extends ('accounts.guest')
@section ('title','Verifikasi akun')
@section ('content')
  <header class="auth-heading"><div class="eyebrow">Verifikasi akun</div><h1>Amankan akunmu</h1><p>Tentukan kata sandi untuk {{ $email }}.</p></header>
  <form class="auth-form" method="post" action="{{ request()->fullUrl() }}">
    @csrf
    <label>Kata sandi<input type="password" name="password" required /></label
    ><label
      >Ulangi kata sandi<input
        type="password"
        name="password_confirmation"
        required /></label
    ><button>Verifikasi email</button>
  </form>
@endsection
