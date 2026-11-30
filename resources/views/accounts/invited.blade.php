@extends ('accounts.guest')
@section ('title','Terima undangan')
@section ('content')
  <h1>Terima undangan</h1>
  <p>{{ $invitation->email }} · {{ $invitation->role }}</p>
  <form class="entry" method="post" action="{{ url()->current() }}">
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
