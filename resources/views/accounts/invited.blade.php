@extends ('accounts.guest')
@section ('title','Terima undangan')
@section ('content')
  <header class="auth-heading"><div class="eyebrow">Akun pengelola</div><h1>Terima undangan</h1><p>{{ $invitation->email }} · {{ $invitation->role }}</p></header>
  <form class="auth-form" method="post" action="{{ url()->current() }}">
    @csrf
    <label
      >Nama lengkap<input
        type="text"
        name="name"
        required
        value="{{ old('name') }}" /></label
    ><label>Kata sandi<input type="password" name="password" required /></label
    ><label
      >Ulangi kata sandi<input
        type="password"
        name="password_confirmation"
        required /></label
    ><button>Aktifkan akun</button>
  </form>
@endsection
