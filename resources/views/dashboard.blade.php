@extends ('layout')
@section ('title','Dashboard')
@push ('styles')
  <style>
    .dash {
      display: grid;
      gap: 22px;
    }
    .dash-head,
    .section-head,
    .hero-left,
    .trend-key,
    .list-row,
    .amount-line {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 15px;
    }
    .dash-head p {
      margin-top: 7px;
      color: var(--dim);
    }
    .period-form {
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .period-form input {
      min-width: 0;
    }
    .occupancy {
      position: relative;
      overflow: hidden;
      background: #DFE8D9;
      border: 1px solid #CAD6C7;
      border-radius: 18px;
      padding: 25px 29px;
      display: grid;
      grid-template-columns: minmax(190px, 0.83fr) minmax(0, 1.4fr);
      align-items: center;
      gap: 28px;
    }
    .hero-title {
      display: flex;
      gap: 9px;
      align-items: center;
      font-weight: 660;
      font-size: 17px;
      color: #46594B;
    }
    .hero-title .ui-icon {
      width: 22px;
      height: 22px;
    }
    .hero-number {
      font-size: clamp(42px, 5vw, 70px);
      font-weight: 650;
      letter-spacing: -4px;
      line-height: 1.08;
      margin: 8px 0;
      color: #26332A;
    }
    .hero-number small {
      font-size: 20px;
      letter-spacing: -0.7px;
      font-weight: 500;
      color: #68756B;
    }
    .room-grid {
      display: grid;
      grid-template-columns: repeat(11, minmax(0, 1fr));
      gap: 5px;
    }
    .room-tile {
      border: 1px solid #849B83;
      border-radius: 6px;
      text-align: center;
      display: grid;
      align-content: center;
      position: relative;
      min-height: 37px;
      font: 600 13px/1.1 monospace;
      color: #46594B;
      background: #F5F6F0;
    }
    .room-tile.occupied {
      background: #46594B;
      color: white;
      border-color: #46594B;
    }
    .room-tile.repair {
      background: repeating-linear-gradient(
        -45deg,
        #C8D6C6 0 5px,
        #849B83 5px 9px
      );
      color: #46594B;
    }
    .key {
      display: flex;
      align-items: center;
      gap: 15px;
      flex-wrap: wrap;
      font-size: 13px;
      margin-top: 13px;
      color: #68756B;
    }
    .key span {
      display: flex;
      gap: 6px;
      align-items: center;
    }
    .dot {
      display: inline-block;
      width: 10px;
      height: 10px;
      border-radius: 3px;
      background: #F5F6F0;
      border: 1px solid #849B83;
    }
    .dot.occupied {
      background: #46594B;
      border-color: #46594B;
    }
    .dot.repair {
      background: #849B83;
    }
    .room-map-link {
      font-size: 14px;
      font-weight: 600;
      color: #46594B;
      text-underline-offset: 3px;
    }
    .metric-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 14px;
    }
    .metric {
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      align-items: flex-start;
      gap: 13px;
    }
    .metric-label {
      font-size: 14px;
      color: #53594d;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .metric-icon {
      display: grid;
      place-items: center;
      width: 32px;
      height: 32px;
      border-radius: 9px;
      background: #DFE8D9;
      color: #46594B;
    }
    .metric:nth-child(2) .metric-icon {
      background: #EDF1E9;
      color: #536858;
    }
    .metric:nth-child(3) .metric-icon {
      background: #E9EFE6;
      color: #46594B;
    }
    .metric:nth-child(4) .metric-icon {
      background: #EDF1EB;
      color: #46594B;
    }
    .metric b {
      font-size: clamp(21px, 2.2vw, 35px);
      letter-spacing: -1.2px;
      font-weight: 650;
      line-height: 1.15;
      overflow-wrap: anywhere;
    }
    .metric small,
    .list-row small,
    .meta {
      color: var(--dim);
      font-size: 13px;
    }
    .two-cols {
      display: grid;
      grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr);
      gap: 16px;
    }
    .two-cols.even {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .section-head {
      align-items: flex-start;
      margin-bottom: 14px;
    }
    .section-head p {
      color: var(--dim);
      margin-top: 4px;
      font-size: 14px;
    }
    .section-head a,
    .list-link {
      font-size: 14px;
      color: #46594B;
      text-underline-offset: 3px;
      font-weight: 600;
    }
    .trend-chart {
      display: flex;
      height: 170px;
      align-items: stretch;
      padding: 9px 0 0;
      gap: 14px;
    }
    .yaxis {
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      font-size: 12px;
      color: var(--dim);
      text-align: right;
      padding-bottom: 25px;
    }
    .bars {
      flex: 1;
      position: relative;
      display: flex;
      min-width: 0;
      justify-content: space-around;
      gap: 8px;
    }
    .bars:before {
      content: "";
      position: absolute;
      inset: 0 0 25px;
      background: repeating-linear-gradient(
        to bottom,
        #e7e9e2 0 1px,
        transparent 1px calc(33.333% - 0.35px)
      );
      border-bottom: 1px solid #dadfd4;
    }
    .bar-col {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: flex-end;
      flex-direction: column;
      min-width: 0;
      z-index: 1;
    }
    .bar {
      width: 51%;
      max-width: 32px;
      border-radius: 5px 5px 0 0;
      background: #849B83;
    }
    .bar-col small {
      font-size: 12px;
      color: var(--dim);
      height: 25px;
      padding-top: 6px;
    }
    .trend-key {
      margin-top: 8px;
      justify-content: flex-end;
      font-size: 13px;
      color: var(--dim);
      gap: 7px;
    }
    .trend-key i {
      background: #849B83;
    }
    .pay-count {
      font-size: 28px;
      font-weight: 650;
      letter-spacing: -1.2px;
    }
    .status-bar {
      height: 13px;
      border-radius: 8px;
      overflow: hidden;
      display: flex;
      background: #eceee8;
      margin: 12px 0 14px;
    }
    .status-bar i {
      height: 100%;
    }
    .status-line {
      font-size: 14px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin: 6px 0;
    }
    .status-line span {
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .status-dot {
      width: 9px;
      height: 9px;
      border: 0;
      border-radius: 50%;
      display: inline-block;
    }
    .list-row,
    .amount-line {
      border-bottom: 1px solid var(--line);
      padding: 11px 0;
      font-size: 14px;
    }
    .list-row:last-child,
    .amount-line:last-child {
      border: 0;
    }
    .list-row span small {
      display: block;
      margin-top: 2px;
    }
    .empty {
      padding: 19px 0 7px;
      font-size: 14px;
      color: var(--dim);
    }
    .money {
      white-space: nowrap;
    }
    @media (max-width: 1120px) {
      .room-grid {
        grid-template-columns: repeat(8, minmax(0, 1fr));
      }
      .occupancy {
        grid-template-columns: 0.8fr 1.2fr;
      }
      .metric-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }
    @media (max-width: 800px) {
      .two-cols {
        grid-template-columns: 1fr;
      }
      .two-cols.even {
        grid-template-columns: 1fr;
      }
    }
    @media (max-width: 590px) {
      .dash {
        gap: 15px;
      }
      .dash-head {
        align-items: flex-start;
        flex-direction: column;
      }
      .occupancy {
        grid-template-columns: 1fr;
        gap: 18px;
        padding: 20px;
      }
      .room-grid {
        grid-template-columns: repeat(8, minmax(0, 1fr));
      }
      .hero-number {
        font-size: 48px;
      }
      .card {
        padding: 16px;
      }
      .metric-grid {
        gap: 10px;
      }
      .metric {
        gap: 9px;
      }
      .metric-label {
        align-items: flex-start;
        flex-direction: column;
        gap: 6px;
      }
      .section-head {
        gap: 7px;
      }
    }
  </style>
@endpush
@section ('content')
  @php
$rooms=collect($rooms); $bills=collect($bills); $payments=collect($payments); $logs=collect($logs);
$roomCounts=$rooms->countBy('status'); $occupied=$roomCounts->get('Terisi',0); $totalRooms=$rooms->count();
$rupiah = fn($v) => 'Rp'.number_format((float)$v,0,',','.');
$balance=fn($b)=>max(0,$b->amount-$b->paid);
$unpaid=$bills->filter(fn($b)=>$b->paid==0 && $b->amount>0);
$partial=$bills->filter(fn($b)=>$b->paid>0 && $b->paid<$b->amount);
$lunas=$bills->filter(fn($b)=>$b->paid >= $b->amount);
$overdue=$bills->filter(fn($b)=>$balance($b)>0 && substr((string)$b->due_date,0,10)<now('Asia/Jakarta')->toDateString());
$trend=collect($trend); $maxVal=max(1,(int)$trend->max()); $chartMax=$maxVal<=1?0:$maxVal;
$monthNames=['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun','07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
$periodName=\Carbon\Carbon::parse($period.'-01')->locale('id')->translatedFormat('F Y');
$categories=[['Lunas',$lunas->count(),'#46594B'],['Pembayaran sebagian',$partial->count(),'#A8B994'],['Belum bayar',$unpaid->count(),'#C5CEC2']];
@endphp
  <div class="dash">
    <div class="dash-head">
      <div>
        <h1>Dashboard kos</h1>
        <p>Ringkasan operasional dan keuangan kos.</p>
      </div>
      <form class="period-form" method="get">
        <input
          type="month"
          name="period"
          aria-label="Periode dashboard"
          value="{{ $period }}"
          required
        /><button type="submit" class="secondary">Terapkan</button>
      </form>
    </div>
    <section class="occupancy">
      <div>
        <div class="hero-title">
          <svg class="ui-icon"><use href="#ico-room" /></svg>Keterisian kamar
        </div>
        <div class="hero-number">
          {{ $occupied }}<small> / {{ $totalRooms }} kamar terisi</small>
        </div>
        <a class="room-map-link" href="/kamar">Kelola kamar</a>
      </div>
      <div>
        <div class="room-grid">
          @foreach ($rooms as $room)
            <span
              class="room-tile {{ $room->status==='Terisi'?'occupied':($room->status==='Dalam Perbaikan'?'repair':'') }}"
              title="Kamar {{ $room->number ?? $room->room_number }} · {{ $room->status }}"
              >{{ $room->number ?? $room->room_number }}</span
            >
          @endforeach
        </div>
        <div class="key">
          @foreach ([['Terisi','occupied'],['Kosong',''],['Dalam Perbaikan','repair']] as [$label,$class])
            <span
              ><i class="dot {{ $class }}"></i
              >{{ $roomCounts->get($label,0) }} {{ strtolower($label) }}</span
            >
          @endforeach
        </div>
      </div>
    </section>
    <div class="metric-grid">
      @foreach ([['wallet','Pendapatan',$rupiah($payments->sum('amount')),$periodName],['receipt','Total tagihan',$rupiah($bills->sum('amount')),$bills->count().' tagihan periode ini'],['activity','Tunggakan',$rupiah($overdue->sum($balance)),$overdue->count().' tagihan terlambat'],['people','Penghuni aktif',$activeCount,'Penghuni saat ini']] as [$icon,$label,$value,$desc])
        <article class="metric card">
          <span class="metric-label"
            ><span class="metric-icon"
              ><svg class="ui-icon"><use href="#ico-{{ $icon }}" /></svg></span
            >{{ $label }}</span
          ><b>{{ $value }}</b><small>{{ $desc }}</small>
        </article>
      @endforeach
    </div>
    @if ($overdue->isNotEmpty())
      <div class="notice error" role="alert">
        Ada {{ $overdue->count() }} tagihan yang melewati jatuh tempo dengan
        total sisa {{ $rupiah($overdue->sum($balance)) }}.
        <a href="/tagihan?status=Terlambat">Lihat tagihan terlambat</a>.
      </div>
    @endif
    <div class="two-cols">
      <section class="card">
        <div class="section-head">
          <div>
            <h2>Pendapatan bulanan</h2>
            <p>Transaksi pembayaran yang diterima.</p>
          </div>
        </div>
        <div class="trend-chart">
          <div class="yaxis">
            @foreach ([1,0.6667,0.3333,0] as $step)
              <span
                >{{ $chartMax?number_format($chartMax*$step/1000,0,',','.').' rb':'0' }}</span
              >
            @endforeach
          </div>
          <div class="bars">
            @foreach ($trend as $month=>$value)
              <div class="bar-col" title="{{ $month }} · {{ $rupiah($value) }}">
                <div
                  class="bar"
                  style="height:calc((100% - 25px) * {{ max(0,$value/$maxVal) }})"
                  aria-label="{{ $month }} {{ $rupiah($value) }}"
                ></div>
                <small>{{ $monthNames[substr($month,-2)] ?? $month }}</small>
              </div>
            @endforeach
          </div>
        </div>
        <div class="trend-key"><i class="status-dot"></i>Pendapatan (Rp)</div>
      </section>
      <section class="card">
        <div class="section-head">
          <div>
            <h2>Status pembayaran</h2>
            <p>{{ $periodName }}</p>
          </div>
        </div>
        <div>
          <strong class="pay-count">{{ $bills->count() }}</strong> tagihan
        </div>
        <div class="status-bar" aria-hidden="true">
          @foreach ($categories as [$label,$count,$color])
            <i
              style="background:{{ $color }};width:{{ 100*$count/max(1,$bills->count()) }}%"
            ></i>
          @endforeach
        </div>
        @foreach ($categories as [$label,$count,$color])
          <div class="status-line">
            <span
              ><i class="status-dot" style="background:{{ $color }}"></i
              >{{ $label }}</span
            ><b>{{ $count }}</b>
          </div>
        @endforeach
      </section>
    </div>
    <div class="two-cols even">
      <section class="card">
        <div class="section-head">
          <div>
            <h2>Tagihan terlambat</h2>
            <p>{{ $periodName }}</p>
          </div>
          <a href="/tagihan">Lihat tagihan</a>
        </div>
        @forelse ($overdue->sortBy('due_date')->take(5) as $b)
          <div class="list-row">
            <span
              ><b>{{ $b->name }}</b
              ><small
                >Kamar {{ $b->room_number }} · {{ \Carbon\Carbon::parse($b->due_date)->format('d/m/Y') }}</small
              ></span
            ><strong>{{ $rupiah($balance($b)) }}</strong>
          </div>
        @empty
          <p class="empty">Tidak ada tagihan terlambat pada periode ini.</p>
        @endforelse
      </section>
      <section class="card">
        <div class="section-head">
          <div>
            <h2>Pembayaran terbaru</h2>
            <p>{{ $periodName }}</p>
          </div>
          <a href="/pembayaran">Lihat pembayaran</a>
        </div>
        @forelse ($payments->sortByDesc('paid_at')->take(5) as $p)
          <div class="list-row">
            <span
              ><b>{{ $p->name }}</b
              ><small
                >{{ \Carbon\Carbon::parse($p->paid_at)->format('d/m/Y') }}</small
              ></span
            ><strong>{{ $rupiah($p->amount) }}</strong>
          </div>
        @empty
          <p class="empty">Belum ada transaksi pembayaran pada periode ini.</p>
        @endforelse
      </section>
      <section class="card">
        <div class="section-head">
          <div>
            <h2>Pemasukan per tipe kamar</h2>
            <p>{{ $periodName }}</p>
          </div>
        </div>
        @foreach (['AC','Non-AC'] as $type)
          <div class="amount-line">
            <span>Kamar {{ $type }}</span
            ><b>{{ $rupiah($incomeTypes[$type] ?? 0) }}</b>
          </div>
        @endforeach
      </section>
      <section class="card">
        <div class="section-head">
          <div>
            <h2>Penghuni belum membayar</h2>
            <p>{{ $periodName }}</p>
          </div>
        </div>
        @forelse ($unpaid->take(5) as $b)
          <div class="list-row">
            <span>{{ $b->name }}<small>Kamar {{ $b->room_number }}</small></span
            ><b>{{ $rupiah($balance($b)) }}</b>
          </div>
        @empty
          <p class="empty">Tidak ada penghuni dengan tagihan belum dibayar.</p>
        @endforelse
      </section>
    </div>
    @if (auth()->user()->role === "Super Admin")
      <section class="card">
        <div class="section-head">
          <div>
            <h2>Aktivitas pengelola</h2>
            <p>Aktivitas terbaru yang tercatat.</p>
          </div>
        </div>
        @forelse ($logs->take(5) as $entry)
          <div class="list-row">
            <span>{{ $entry->description }}</span
            ><small
              >{{ \Carbon\Carbon::parse($entry->created_at)->format('d/m/Y H:i') }}</small
            >
          </div>
        @empty
          <p class="empty">Belum ada aktivitas pengelola.</p>
        @endforelse
      </section>
    @endif
  </div>
@endsection
