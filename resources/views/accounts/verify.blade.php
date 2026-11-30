@extends ('accounts.guest')
@section ('title','Verifikasi akun')
@section ('content')
  <h1>Verifikasi akun</h1>
  <p>Tentukan kata sandi untuk {{ $email }}.</p>
  <form class="entry" method="post" action="{{ request()->fullUrl() }}">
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
