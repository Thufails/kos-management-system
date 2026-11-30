@extends ('accounts.guest')
@section ('title','Pulihkan akun')
@section ('content')
  <h1>Pulihkan akun</h1>
  <form class="entry" method="post" action="/lupa-kata-sandi">
    @csrf
    <label
      >Alamat email<input
        type="email"
        name="email"
        required
        value="{{ old('email') }}" /></label
    ><button>Kirim tautan pemulihan</button>
  </form>
  <div class="links"><a href="/login">Kembali ke halaman masuk</a></div>
@endsection
