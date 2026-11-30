@extends ('layout')
@section ('title','Bukti pembayaran')
@section ('content')
  <h1>Bukti pembayaran</h1>
  <section class="panel">
    <h2>{{ $kos }}</h2>
    <p>Transaksi #{{ $receipt->id }} · {{ $receipt->paid_at }}</p>
    <h2>Rp{{ number_format($receipt->amount,0,',','.') }}</h2>
    <p>{{ $receipt->name }} · Kamar {{ $receipt->room_number }} · Periode {{ $receipt->period }}</p>
    <p>{{ $receipt->method }} · Dicatat oleh {{ $receipt->actor }}</p>
    <p>{{ $receipt->note }}</p>
    @if ($receipt->reversal)
      <b>Transaksi ini telah dibalik.</b>
    @endif
  </section>
  <button class="action no-print" onclick="window.print()">
    Cetak / simpan PDF
  </button>
@endsection
