@extends ('layout')
@section ('title','Data Penghuni')
@section ('content')
  <h1>Data Penghuni</h1>
  @if (auth()->user()->role !== 'Viewer')
    <a class="action" href="/penghuni/tambah">Tambah penghuni</a>
  @endif
  <form class="entry" method="get" action="/penghuni">
    <label
      >Cari kamar atau penghuni<input
        type="search"
        name="q"
        value="{{ request('q') }}" /></label
    ><label
      >Tipe<select name="type">
        <option value="" @selected ((string)(request('type')) === '')>
          Semua tipe
        </option>
        <option value="AC" @selected ((string)(request('type')) === 'AC')>
          AC
        </option>
        <option
          value="Non-AC"
          @selected ((string)(request('type')) === 'Non-AC')
        >
          Non-AC
        </option>
      </select></label
    ><label
      >Status<select name="status">
        <option value="" @selected ((string)(request('status')) === '')>
          Semua status
        </option>
        <option
          value="Aktif"
          @selected ((string)(request('status')) === 'Aktif')
        >
          Aktif
        </option>
        <option
          value="Tidak Aktif"
          @selected ((string)(request('status')) === 'Tidak Aktif')
        >
          Tidak Aktif
        </option>
      </select></label
    ><label
      >Masuk sejak<input
        type="date"
        name="from"
        value="{{ request('from') }}" /></label
    ><label
      >Sampai<input type="date" name="to" value="{{ request('to') }}" /></label
    ><label
      >Urutkan<select name="sort">
        <option value="name" @selected ((string)(request('sort')) === 'name')>
          Nama
        </option>
        <option
          value="number"
          @selected ((string)(request('sort')) === 'number')
        >
          Nomor kamar
        </option>
        <option
          value="start_date"
          @selected ((string)(request('sort')) === 'start_date')
        >
          Tanggal masuk
        </option>
      </select></label
    ><label
      >Urutan<select name="dir">
        <option value="asc" @selected ((string)(request('dir')) === 'asc')>
          Menaik
        </option>
        <option value="desc" @selected ((string)(request('dir')) === 'desc')>
          Menurun
        </option>
      </select></label
    ><button>Terapkan</button>
  </form>
  <a class="action" href="/penghuni">Reset filter</a>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nama</th>
          <th>Nomor HP</th>
          <th>Kamar</th>
          <th>Tanggal masuk</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse ($rows as $r)
          <tr>
            <td>{{ $r->name }}</td>
            <td>{{ $r->phone }}</td>
            <td>{{ $r->number }}</td>
            <td>{{ $r->start_date }}</td>
            <td>{{ $r->end_date ? 'Tidak Aktif':'Aktif' }}</td>
            <td><a class="action" href="/penghuni/{{ $r->id }}">Detail</a></td>
          </tr>
        @empty
          <tr>
            <td colspan="6">Belum ada data.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @include ('pagination',['rows'=>$rows])
@endsection
