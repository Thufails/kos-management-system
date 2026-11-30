@if ($bill->balance<=0)
  <span class="pill ok">Lunas</span>
@else
  <span
    class="pill"
    >{{ $bill->paid>0?'Pembayaran Sebagian':'Belum Bayar' }}</span
  >
  <span
    class="pill {{ $bill->due_date <= $today ? 'warn':'' }}"
    >{{ $bill->due_date < $today?'Terlambat':($bill->due_date===$today?'Jatuh Tempo':'Belum Jatuh Tempo') }}</span
  >
@endif
