@extends ('layout')
@section ('title','Manajemen pengguna')
@section ('content')
  <h1>Manajemen pengguna</h1>
  <h2>Undang pengguna</h2>
  <form class="entry" method="post" action="/pengguna/undang">
    @csrf
    <label
      >Alamat email<input
        type="email"
        name="email"
        required
        value="{{ old('email') }}" /></label
    ><label
      >Peran<select name="role">
        <option
          value="Viewer"
          @selected ((string)(request('role')) === 'Viewer')
        >
          Viewer
        </option>
        <option
          value="Pengelola"
          @selected ((string)(request('role')) === 'Pengelola')
        >
          Pengelola
        </option>
        <option
          value="Super Admin"
          @selected ((string)(request('role')) === 'Super Admin')
        >
          Super Admin
        </option>
      </select></label
    ><button>Kirim undangan</button>
  </form>
  <form class="entry" method="get" action="/pengguna">
    <label
      >Cari nama atau email<input
        type="search"
        name="q"
        value="{{ request('q') }}" /></label
    ><button>Cari</button>
  </form>
  @foreach ($users as $u)
    <section class="panel">
      <h2>{{ $u->name }}</h2>
      <p>{{ $u->email }} · {{ $u->email_verified_at ? "Email terverifikasi":"Menunggu verifikasi" }}</p>
      <form class="entry" method="post" action="/pengguna/{{ $u->id }}">
        @csrf
        <label
          >Nama<input
            type="text"
            name="name"
            required
            value="{{ $u->name }}" /></label
        ><label
          >Peran<select name="role">
            <option value="Viewer" @selected ((string)($u->role) === 'Viewer')>
              Viewer
            </option>
            <option
              value="Pengelola"
              @selected ((string)($u->role) === 'Pengelola')
            >
              Pengelola
            </option>
            <option
              value="Super Admin"
              @selected ((string)($u->role) === 'Super Admin')
            >
              Super Admin
            </option>
          </select></label
        ><label
          >Status<select name="active">
            <option value="1" @selected ((string)((int)$u->active) === '1')>
              Aktif
            </option>
            <option value="0" @selected ((string)((int)$u->active) === '0')>
              Tidak aktif
            </option>
          </select></label
        ><button>Simpan pengguna</button>
      </form>
    </section>
  @endforeach
  @include ('pagination',['rows'=>$users])
  <h2>Undangan aktif</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Email</th>
          <th>Peran</th>
          <th>Berlaku sampai</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($invites as $i)
          <tr>
            <td>{{ $i->email }}</td>
            <td>{{ $i->role }}</td>
            <td>{{ $i->expires_at }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="3">Belum ada data.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @include ('pagination',['rows'=>$invites])
  <h2>Hak akses per peran</h2>
  @foreach ($permissions as $role=>$items)
    <p><strong>{{ $role }}</strong> · {{ $items->pluck("permission")->join(", ") }}</p>
  @endforeach
@endsection
