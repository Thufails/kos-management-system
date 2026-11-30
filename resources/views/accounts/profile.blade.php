@extends ('layout')
@section ('title','Profil pengguna')
@section ('content')
  <h1>Profil pengguna</h1>
  <p>{{ auth()->user()->email }} · {{ auth()->user()->role }}</p>
  <form class="entry" method="post" action="/profil">
    @csrf
    <label
      >Nama lengkap<input
        type="text"
        name="name"
        required
        value="{{ old('name',auth()->user()->name) }}" /></label
    ><button>Simpan profil</button>
  </form>
  <h2>Ganti kata sandi</h2>
  <form class="entry" method="post" action="/profil/kata-sandi">
    @csrf
    <label
      >Kata sandi sekarang<input
        type="password"
        name="current_password"
        required /></label
    ><label>Kata sandi<input type="password" name="password" required /></label
    ><label
      >Ulangi kata sandi<input
        type="password"
        name="password_confirmation"
        required /></label
    ><button>Ubah kata sandi</button>
  </form>
@endsection
