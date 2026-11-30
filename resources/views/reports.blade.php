@extends ('layout')
@section ('title','Laporan & Ekspor')
@section ('content')
  <style>
    .report-page {
      max-width: 960px;
    }
    .report-page h1 {
      font-size: clamp(1.8rem, 4vw, 2.5rem);
      margin: 0.3rem 0;
    }
    .report-page p {
      color: #68756B;
      line-height: 1.55;
    }
    .report-sheet {
      background: white;
      border: 1px solid #DFE5DC;
      border-radius: 16px;
      padding: clamp(1rem, 3vw, 2rem);
      margin-top: 1.6rem;
    }
    .report-sheet label,
    .report-sheet legend {
      font-weight: 650;
      font-size: 0.94rem;
      color: #26332A;
    }
    .report-sheet fieldset {
      border: 0;
      padding: 0;
      margin: 0 0 1.6rem;
    }
    .report-choice,
    .report-fields {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 1rem;
    }
    .report-choice {
      margin-top: 0.75rem;
    }
    .report-choice label {
      display: flex;
      gap: 0.65rem;
      align-items: flex-start;
      border: 1px solid #DFE5DC;
      padding: 1rem;
      border-radius: 10px;
      cursor: pointer;
    }
    .report-choice label:has(:checked) {
      border-color: #849B83;
      background: #E8EDE3;
    }
    .report-choice input {
      width: 1rem;
      height: 1rem;
      accent-color: #46594B;
    }
    .report-choice small {
      display: block;
      font-weight: 400;
      color: #68756B;
      margin-top: 0.3rem;
    }
    .report-fields label {
      display: grid;
      gap: 0.4rem;
    }
    .report-fields input,
    .report-fields select {
      padding: 0.7rem;
      border: 1px solid #C8D1C6;
      border-radius: 7px;
      font: inherit;
      color: #26332A;
      min-width: 0;
      width: 100%;
      box-sizing: border-box;
      background: #fff;
    }
    .report-sheet button {
      padding: 0.8rem 1.2rem;
      border-radius: 8px;
      border: 0;
      background: #849B83;
      color: #26332A;
      font: inherit;
      font-weight: 650;
      cursor: pointer;
    }
    .report-bottom {
      margin-top: 1.4rem;
      display: flex;
      gap: 1rem;
      align-items: center;
      flex-wrap: wrap;
    }
    .report-alert {
      background: #fff1ed;
      color: #8b3123;
      border-radius: 8px;
      padding: 0.7rem 1rem;
    }
    @media (max-width: 680px) {
      .report-choice,
      .report-fields {
        grid-template-columns: 1fr;
      }
    }
  </style>
  <section class="report-page">
    <h1>Laporan &amp; Ekspor</h1>
    <p>Unduh buku kerja Excel untuk dokumentasi administrasi kos.</p>
    @if ($errors->any())
      <div class="report-alert" role="alert">{{ $errors->first() }}</div>
    @endif
    <form
      class="report-sheet"
      method="get"
      action="{{ url('/laporan/export') }}"
    >
      <fieldset>
        <legend>Jenis laporan</legend>
        <div class="report-choice">
          @foreach ($reports as $key => $report)
            <label
              ><input
                type="radio"
                name="laporan"
                value="{{ $key }}"
                @checked (old('laporan','penghuni') === $key)
              /><span
                >{{ $report[0] }}<small
                  >{{ ['penghuni'=>'Masa huni, kontak, dan data kamar.', 'pembayaran'=>'Saldo tagihan dan rincian setiap cicilan.', 'keuangan'=>'Pemasukan bersih dan rekapitulasi periode.', 'transaksi'=>'Buku transaksi beserta ID dan pencatat.'][$key] }}</small
                ></span
              ></label
            >
          @endforeach
        </div>
      </fieldset>
      <fieldset>
        <legend>Filter laporan</legend>
        <p>Bulan laporan menentukan periode awal. Isi rentang tanggal untuk menyesuaikannya. Saldo dihitung hingga tanggal akhir.</p>
        <div class="report-fields">
          <label
            >Bulan laporan<input
              required
              type="month"
              name="bulan"
              value="{{ old('bulan', now('Asia/Jakarta')->format('Y-m')) }}"
          /></label>
          <label
            >Tipe kamar<select name="tipe">
              <option value="">Semua tipe</option>
              @foreach (['AC','Non-AC'] as $type)
                <option @selected (old('tipe') === $type)>{{ $type }}</option>
              @endforeach</select
          ></label>
          <label
            >Dari tanggal<input
              type="date"
              name="dari"
              value="{{ old('dari') }}"
          /></label>
          <label
            >Sampai tanggal<input
              type="date"
              name="sampai"
              value="{{ old('sampai') }}"
          /></label>
          <label
            >Nama penghuni<input
              type="search"
              name="nama"
              maxlength="120"
              value="{{ old('nama') }}"
              placeholder="Semua penghuni"
          /></label>
          <label id="report-payment-status"
            >Status pembayaran<select name="status">
              <option value="">Semua status</option>
              @foreach (['Lunas','Pembayaran Sebagian','Belum Bayar','Terlambat'] as $status)
                <option @selected (old('status') === $status)>
                  {{ $status }}
                </option>
              @endforeach</select
          ></label>
        </div>
      </fieldset>
      <div class="report-bottom">
        <button type="submit">Unduh Excel (.xlsx)</button
        ><a href="{{ url('/laporan') }}">Reset filter</a>
      </div>
    </form>
  </section>
  <script>
    (() => {
      const form = document.querySelector(".report-sheet");
      const status = document.getElementById("report-payment-status");
      const toggle = () => {
        const residentReport = form.elements.laporan.value === "penghuni";
        status.style.display = residentReport ? "none" : "";
        status.querySelector("select").disabled = residentReport;
      };
      form.addEventListener("change", toggle);
      toggle();
    })();
  </script>
@endsection
