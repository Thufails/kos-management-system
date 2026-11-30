@extends ('layout')
@section ('title','Detail kamar')
@section ('content')
  <h1>Detail kamar</h1>
  <section class="panel">
    <h2>Kamar {{ $room->number }}</h2>
    <p>{{ $room->type }} · {{ $room->status }} · Rp{{ number_format($room->rate,0,',','.') }} / bulan</p>
    <p>{{ $room->notes }}</p>
    @if (auth()->user()->role !== 'Viewer')
      <a class="action" href="/kamar/{{ $room->id }}/edit">Edit kamar</a>
    @endif
  </section>
  <h2>Riwayat penghuni</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Penghuni</th>
          <th>Mulai</th>
          <th>Selesai</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($history as $h)
          <tr>
            <td>
              <a
                class="action"
                href="/penghuni/{{ $h->tenant_id }}"
                >{{ $h->name }}</a
              >
            </td>
            <td>{{ $h->start_date }}</td>
            <td>{{ $h->end_date ?? 'Aktif' }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="3">Belum ada data.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <h2>Riwayat tarif</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Berlaku sejak</th>
          <th>Tarif bulanan</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($rates as $r)
          <tr>
            <td>
              {{ $r->effective_date === '1970-01-01' ? 'Tarif awal' : $r->effective_date }}
            </td>
            <td>Rp{{ number_format($r->rate,0,',','.') }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="2">Belum ada data.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
@endsection
