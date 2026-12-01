@extends ('accounts.guest')
@section ('title','Pulihkan akun')
@section ('content')
  <header class="auth-heading">
    <div class="eyebrow">Bantuan akun</div>
    <h1>Pulihkan akun</h1>
    <p>Masukkan email akun untuk menerima tautan pemulihan.</p>
  </header>
  <form class="auth-form" method="post" action="/lupa-kata-sandi">
    @csrf
    <label
      >Alamat email<input
        type="email"
        name="email"
        required
        value="{{ old('email') }}" /></label
    ><button>Kirim tautan pemulihan</button>
  </form>
  <div class="auth-links"><a href="/login">Kembali ke halaman masuk</a></div>
@endsection
