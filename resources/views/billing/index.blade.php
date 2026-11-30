@extends ('layout')
@section ('title',$paymentsMode ? 'Pembayaran' : 'Tagihan & Tunggakan')
@section ('content')
  @include ('billing.style')
  @php
$canWrite=in_array(auth()->user()->role,['Super Admin','Pengelola'],true);
$money=fn($v)=>'Rp'.number_format($v,0,',','.');
$title=$paymentsMode?'Pembayaran':'Tagihan & Tunggakan';
@endphp
  <div class="bil">
    <header>
      <div>
        <h1>{{ $title }}</h1>
        <p>{{ $paymentsMode?'Catat pelunasan dan cicilan sewa per penghuni.':'Pantau jatuh tempo dan sisa tagihan sewa.' }}</p>
      </div>
      @if ($canWrite && !$paymentsMode)
        <details class="panel">
          <summary>Terbitkan tagihan</summary>
          <form method="post" action="/tagihan/terbitkan" class="toolbar">
            @csrf
            <label
              >Periode<input
                type="month"
                name="period"
                max="{{ substr($today,0,7) }}"
                value="{{ $period ?: substr($today,0,7) }}"
                required /></label
            ><button class="primary">Terbitkan</button>
          </form>
        </details>
      @endif
    </header>
    @include ('billing.alerts')
    <div class="kpis">
      @foreach (['amount'=>'Total tagihan','paid'=>'Sudah dibayar','balance'=>'Sisa pembayaran','overdue'=>'Tunggakan terlambat'] as $field=>$label)
        <div>
          <small>{{ $label }}</small
          ><strong class="money">{{ $money($sum->$field) }}</strong>
        </div>
      @endforeach
    </div>
    <div class="panel">
      <form method="get">
        <div class="toolbar">
          <label
            >Nama atau kamar<input
              type="search"
              name="q"
              value="{{ request('q') }}"
              placeholder="Cari penghuni atau nomor" /></label
          ><label
            >Periode<input type="month" name="period" value="{{ $period }}"
          /></label>
          <label
            >Status<select name="status">
              <option value="">Semua status</option>
              @foreach (['Lunas','Belum Bayar','Pembayaran Sebagian','Belum Jatuh Tempo','Jatuh Tempo','Terlambat'] as $s)
                <option @selected (request('status')===$s)>{{ $s }}</option>
              @endforeach</select></label
          ><button class="primary">Terapkan</button
          ><a href="{{ request()->url() }}">Reset filter</a>
        </div>
        <details
          @if (request()->anyFilled(['type','method','from','until','sort','dir'])) open @endif
        >
          <summary>Filter lainnya dan urutan</summary>
          <div class="toolbar">
            <label
              >Tipe kamar<select name="type">
                <option value="">Semua tipe</option>
                @foreach (['AC','Non-AC'] as $s)
                  <option @selected (request('type')===$s)>{{ $s }}</option>
                @endforeach</select
            ></label>
            <label
              >Metode<select name="method">
                <option value="">Semua metode</option>
                @foreach ($methods as $s)
                  <option @selected (request('method')===$s)>{{ $s }}</option>
                @endforeach</select
            ></label>
            <label
              >Jatuh tempo dari<input
                name="from"
                type="date"
                value="{{ request('from') }}" /></label
            ><label
              >Sampai<input
                name="until"
                type="date"
                value="{{ request('until') }}"
            /></label>
            <label
              >Urutkan<select name="sort">
                @foreach (['due'=>'Jatuh tempo','name'=>'Penghuni','room'=>'Nomor kamar','period'=>'Periode','amount'=>'Total tagihan','balance'=>'Sisa'] as $v=>$l)
                  <option value="{{ $v }}" @selected (request('sort')===$v)>
                    {{ $l }}
                  </option>
                @endforeach</select
            ></label>
            <label
              >Arah<select name="dir">
                <option value="asc">Menaik</option>
                <option value="desc" @selected (request('dir')==='desc')>
                  Menurun
                </option>
              </select></label
            >
          </div>
        </details>
      </form>
    </div>
    <div class="panel">
      <div class="tablewrap">
        <table>
          <thead>
            <tr>
              @if ($paymentsMode)
                <th>Pelunasan</th>
              @endif
              <th>Penghuni</th>
              <th>Kamar</th>
              <th>Tipe</th>
              <th>Periode</th>
              <th>Total tagihan</th>
              <th>Dibayar</th>
              <th>Sisa</th>
              <th>Status</th>
              <th>Jatuh tempo</th>
              @if ($paymentsMode)
                <th>Pembayaran terakhir</th>
              @endif
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($bills as $b)
              <tr>
                @if ($paymentsMode)
                  <td>
                    @if ($b->balance>0 && $canWrite)
                      <form method="get" action="/tagihan/{{ $b->id }}#catat">
                        <button
                          type="submit"
                          title="Buka konfirmasi pelunasan"
                          aria-label="Siapkan pelunasan {{ $b->name }}"
                        >
                          ☐ Lunasi
                        </button>
                      </form>
                    @else
                      <input
                        class="check"
                        type="checkbox"
                        aria-label="Status lunas"
                        disabled
                        @checked ($b->balance<=0)
                      />
                    @endif
                  </td>
                @endif
                <td>{{ $b->name }}</td>
                <td>{{ $b->room_number }}</td>
                <td>{{ $b->room_type }}</td>
                <td>{{ $b->period }}</td>
                <td>{{ $money($b->amount) }}</td>
                <td>{{ $money($b->paid) }}</td>
                <td>{{ $money($b->balance) }}</td>
                <td>@include ('billing.status',['bill'=>$b])</td>
                <td>{{ date('d/m/Y',strtotime($b->due_date)) }}</td>
                @if ($paymentsMode)
                  <td>
                    {{ $b->last_payment ? date('d/m/Y',strtotime($b->last_payment)) : '—' }}
                  </td>
                @endif
                <td><a href="/tagihan/{{ $b->id }}">Detail</a></td>
              </tr>
            @empty
              <tr>
                <td colspan="13" class="empty">
                  Belum ada tagihan yang sesuai.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="pagenav">
        <small
          >{{ $bills->total() }} tagihan · Halaman {{ $bills->currentPage() }} dari {{ $bills->lastPage() }}</small
        >
        <div class="actions">
          @if ($bills->previousPageUrl())
            <a class="btn" href="{{ $bills->previousPageUrl() }}">Sebelumnya</a>
          @endif
          @if ($bills->nextPageUrl())
            <a class="btn" href="{{ $bills->nextPageUrl() }}">Berikutnya</a>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
