@extends ('layout')
@section ('title','Detail penghuni')
@section ('content')
  <h1>Detail penghuni</h1>
  <section class="panel">
    <h2>{{ $tenant->name }}</h2>
    <p>{{ $tenant->phone }} · {{ $tenant->end_date ? 'Tidak Aktif':'Aktif' }}</p>
    <p>{{ $tenant->origin }} {{ $tenant->gender }} {{ $tenant->notes }}</p>
    @if (auth()->user()->role !== 'Viewer')
      <a class="action" href="/penghuni/{{ $tenant->id }}/edit"
        >Edit penghuni</a
      >
    @endif
  </section>
  @if (auth()->user()->role !== 'Viewer') @unless ($tenant->end_date)
    <details>
      <summary>Pindah kamar</summary>
      <form
        class="entry"
        method="post"
        action="/penghuni/{{ $tenant->id }}/pindah"
      >
        @csrf
        <label
          >Kamar tersedia<select name="room_id" required>
            <option value="">Pilih kamar</option>
            @foreach ($rooms as $r)
              <option value="{{ $r->id }}" @selected (old('room_id')==$r->id)>
                Kamar {{ $r->number }} · {{ $r->type }}
              </option>
            @endforeach</select></label
        ><label
          >Tanggal efektif<input
            type="date"
            name="date"
            required
            value="{{ today()->toDateString() }}" /></label
        ><button>Simpan perpindahan</button>
      </form>
    </details>
    <details>
      <summary>Catat penghuni keluar</summary>
      <form
        class="entry"
        method="post"
        action="/penghuni/{{ $tenant->id }}/keluar"
        onsubmit="return confirm('Akhiri masa huni ini?');"
      >
        @csrf
        <label
          >Tanggal efektif<input
            type="date"
            name="date"
            required
            value="{{ today()->toDateString() }}" /></label
        ><button>Nonaktifkan penghuni</button>
      </form>
    </details>
  @endunless @endif
  <h2>Riwayat kamar</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Kamar</th>
          <th>Mulai</th>
          <th>Selesai</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($history as $h)
          <tr>
            <td>{{ $h->number }}</td>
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
  <h2>Tagihan</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Periode</th>
          <th>Tagihan</th>
          <th>Dibayar</th>
          <th>Sisa</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($invoices as $i)
          <tr>
            <td>
              <a
                class="action"
                href="/tagihan/{{ $i->id }}"
                >{{ $i->period }}</a
              >
            </td>
            <td>Rp{{ number_format($i->amount,0,',','.') }}</td>
            <td>Rp{{ number_format($i->paid,0,',','.') }}</td>
            <td>Rp{{ number_format($i->amount-$i->paid,0,',','.') }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="4">Belum ada data.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <h2>Riwayat pembayaran</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Periode</th>
          <th>Nominal</th>
          <th>Bukti</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($payments as $p)
          <tr>
            <td>{{ $p->paid_at }}</td>
            <td>{{ $p->period }}</td>
            <td>Rp{{ number_format($p->amount,0,',','.') }}</td>
            <td><a class="action" href="/bukti/{{ $p->id }}">Buka bukti</a></td>
          </tr>
        @empty
          <tr>
            <td colspan="4">Belum ada data.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
@endsection
