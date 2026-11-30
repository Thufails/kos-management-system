@extends ('layout')
@section ('title','Log aktivitas')
@section ('content')
  <h1>Log aktivitas</h1>
  <form class="entry" method="get" action="/aktivitas">
    <label
      >Cari aktivitas atau pengguna<input
        type="search"
        name="q"
        value="{{ request('q') }}" /></label
    ><label
      >Dari<input
        type="date"
        name="from"
        value="{{ request('from') }}" /></label
    ><label
      >Sampai<input type="date" name="to" value="{{ request('to') }}" /></label
    ><label
      >Urutan<select name="sort">
        <option value="desc" @selected ((string)(request('sort')) === 'desc')>
          Terbaru
        </option>
        <option value="asc" @selected ((string)(request('sort')) === 'asc')>
          Terlama
        </option>
      </select></label
    ><button>Terapkan</button>
  </form>
  <a class="action" href="/aktivitas">Reset filter</a>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Waktu (WIB)</th>
          <th>Pengguna</th>
          <th>Aktivitas</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($logs as $r)
          <tr>
            <td>{{ $r->created_at }}</td>
            <td>{{ $r->name ?? 'Sistem' }}</td>
            <td>{{ $r->description }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="3">Belum ada data.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @include ('pagination',['rows'=>$logs])
@endsection
