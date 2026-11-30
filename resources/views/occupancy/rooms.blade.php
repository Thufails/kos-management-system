@extends ('layout')
@section ('title','Data Kamar')
@section ('content')
  <h1>Data Kamar</h1>
  @if (auth()->user()->role !== 'Viewer')
    <a class="action" href="/kamar/tambah">Tambah kamar</a>
  @endif
  <form class="entry" method="get" action="/kamar">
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
          value="Kosong"
          @selected ((string)(request('status')) === 'Kosong')
        >
          Kosong
        </option>
        <option
          value="Terisi"
          @selected ((string)(request('status')) === 'Terisi')
        >
          Terisi
        </option>
        <option
          value="Dalam Perbaikan"
          @selected ((string)(request('status')) === 'Dalam Perbaikan')
        >
          Dalam Perbaikan
        </option>
      </select></label
    ><label
      >Tarif (Rp)<input
        type="number"
        name="rate"
        value="{{ request('rate') }}" /></label
    ><label
      >Urutkan<select name="sort">
        <option
          value="number"
          @selected ((string)(request('sort')) === 'number')
        >
          Nomor kamar
        </option>
        <option value="rate" @selected ((string)(request('sort')) === 'rate')>
          Tarif
        </option>
        <option
          value="status"
          @selected ((string)(request('sort')) === 'status')
        >
          Status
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
  <a class="action" href="/kamar">Reset filter</a>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Kamar</th>
          <th>Tipe</th>
          <th>Tarif bulanan</th>
          <th>Status</th>
          <th>Penghuni</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse ($rows as $r)
          <tr>
            <td>{{ $r->number }}</td>
            <td>{{ $r->type }}</td>
            <td>Rp{{ number_format($r->rate,0,',','.') }}</td>
            <td>{{ $r->status }}</td>
            <td>{{ $r->name ?? '—' }}</td>
            <td><a class="action" href="/kamar/{{ $r->id }}">Detail</a></td>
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
