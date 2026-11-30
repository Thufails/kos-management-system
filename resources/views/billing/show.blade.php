@extends ('layout')
@section ('title','Detail tagihan')
@section ('content')
  <h1>Detail tagihan</h1>
  <section class="panel">
    <h2>{{ $bill->name }}</h2>
    <p>Kamar {{ $bill->room_number }} · {{ $bill->room_type }} · {{ $bill->period }}</p>
    <p>Tagihan Rp{{ number_format($bill->amount,0,',','.') }} · Dibayar Rp{{ number_format($bill->paid,0,',','.') }} · Sisa <b>Rp{{ number_format($bill->balance,0,',','.') }}</b></p>
    @include ('billing.status')
    <p>Jatuh tempo {{ $bill->due_date }}</p>
  </section>
  @if (auth()->user()->role !== 'Viewer') @if ($bill->balance>0)
    <h2 id="catat">Catat pembayaran</h2>
    <form class="entry" method="post" action="/tagihan/{{ $bill->id }}/bayar">
      @csrf
      <input type="hidden" name="request_id" value="{{ Str::uuid() }}" /><label
        >Nominal (Rp)<input
          type="number"
          name="amount"
          required
          value="{{ $bill->balance }}" /></label
      ><label
        >Tanggal transaksi<input
          type="date"
          name="paid_at"
          required
          value="{{ $today }}" /></label
      ><label
        >Metode pembayaran<select name="method">
          @foreach ($methods as $m)
            <option>{{ $m }}</option>
          @endforeach</select></label
      ><label
        >Catatan<input
          type="text"
          name="note"
          value="{{ old('note') }}" /></label
      ><button>Simpan pembayaran</button>
    </form>
  @endif @endif
  @if (auth()->user()->role === 'Super Admin')
    <details>
      <summary>Ubah jatuh tempo</summary>
      <form
        class="entry"
        method="post"
        action="/tagihan/{{ $bill->id }}/jatuh-tempo"
      >
        @csrf
        <label
          >Jatuh tempo<input
            type="date"
            name="due_date"
            required
            value="{{ $bill->due_date }}" /></label
        ><button>Simpan tanggal</button>
      </form>
    </details>
  @endif
  <h2>Riwayat transaksi</h2>
  @forelse ($transactions as $p)
    <section class="panel">
      <h3>
        Transaksi #{{ $p->id }} · Rp{{ number_format($p->amount,0,',','.') }}
      </h3>
      <p>{{ $p->paid_at }} · {{ $p->method }} · {{ $p->actor }} · {{ $p->note }}</p>
      <a class="action" href="/bukti/{{ $p->id }}">Bukti pembayaran</a>
      @if (auth()->user()->role !== 'Viewer') @if (!$p->reversal && $p->amount>0)
        <details>
          <summary>Koreksi transaksi</summary>
          <form
            class="entry"
            method="post"
            action="/tagihan/{{ $bill->id }}/pembayaran/{{ $p->id }}/koreksi"
          >
            @csrf
            <input
              type="hidden"
              name="request_id"
              value="{{ Str::uuid() }}"
            /><label
              >Nominal (Rp)<input
                type="number"
                name="amount"
                required
                value="{{ $p->amount }}" /></label
            ><label
              >Tanggal transaksi<input
                type="date"
                name="paid_at"
                required
                value="{{ $p->paid_at }}" /></label
            ><label
              >Metode pembayaran<select name="method">
                @foreach ($methods as $m)
                  <option @selected ($p->method===$m)>{{ $m }}</option>
                @endforeach</select></label
            ><label
              >Catatan<input
                type="text"
                name="note"
                value="{{ old('note',$p->note) }}" /></label
            ><label
              >Alasan koreksi<input
                type="text"
                name="reason"
                required
                value="{{ old('reason') }}" /></label
            ><button>Simpan koreksi</button>
          </form>
        </details>
        <details>
          <summary>Batalkan transaksi</summary>
          <form
            class="entry"
            method="post"
            action="/tagihan/{{ $bill->id }}/pembayaran/{{ $p->id }}/batalkan"
            onsubmit="
              return confirm('Catat transaksi pembalik untuk pembayaran ini?');
            "
          >
            @csrf
            <input
              type="hidden"
              name="request_id"
              value="{{ Str::uuid() }}"
            /><label
              >Alasan pembatalan<input
                type="text"
                name="reason"
                required
                value="{{ old('reason') }}" /></label
            ><button>Catat pembatalan</button>
          </form>
        </details>
      @endif @endif
    </section>
  @empty
    <p>Belum ada pembayaran.</p>
  @endforelse
@endsection
