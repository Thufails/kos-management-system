@extends ('layout')
@section ('title','Cadangan dan pemulihan')
@section ('content')
  <style>
    .bk {
      display: grid;
      gap: 18px;
    }
    .bk h1,
    .bk h2,
    .bk p {
      margin: 0;
    }
    .bk .sub,
    .bk small {
      color: #68756B;
    }
    .bk section {
      padding: 20px;
      border: 1px solid #DFE5DC;
      background: white;
      border-radius: 14px;
      display: grid;
      gap: 14px;
    }
    .bk h2 {
      font-size: 1.18rem;
    }
    .bk form {
      display: flex;
      flex-wrap: wrap;
      align-items: end;
      gap: 14px;
    }
    .bk label {
      display: grid;
      gap: 5px;
    }
    .bk input,
    .bk select,
    .bk button {
      font: inherit;
      border: 1px solid #C8D1C6;
      border-radius: 7px;
      padding: 8px 12px;
    }
    .bk button {
      background: #849B83;
      color: #26332A;
      cursor: pointer;
    }
    .bk table {
      width: 100%;
      border-collapse: collapse;
    }
    .bk th,
    .bk td {
      text-align: left;
      padding: 10px;
      border-bottom: 1px solid #DFE5DC;
    }
    .bk .bad {
      color: #8A3D3D;
    }
    .bk .scroll {
      overflow: auto;
    }
    .bk .confirm {
      display: block;
    }
    .bk code {
      overflow-wrap: anywhere;
    }
    .bk .pager {
      display: flex;
      gap: 12px;
    }
    .bk header {
      display: grid;
      gap: 6px;
    }
  </style>
  <div class="bk">
    <header>
      <h1>Cadangan & pemulihan</h1>
      <p class="sub">Kelola salinan data operasional kos dan riwayat pencadangan.</p>
    </header>
    @if ($backups->first()?->status === 'Gagal')
      <section role="alert" class="bad">
        Pencadangan terakhir gagal. Periksa ruang penyimpanan dan log server.
      </section>
    @endif
    <section>
      <h2>Cadangan manual</h2>
      <p>Arsip terenkripsi mencakup data pengguna, kamar, penghuni, tagihan, pembayaran, pengaturan, dan aktivitas.</p>
      <small>Lokasi server <code>{{ $directory }}</code></small>
      <form method="post" action="/backup">
        @csrf
        <button>Buat cadangan</button>
      </form>
    </section>
    <section>
      <h2>Riwayat cadangan</h2>
      <div class="scroll">
        <table>
          <thead>
            <tr>
              <th>Waktu</th>
              <th>Arsip</th>
              <th>Ukuran</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($backups as $item)
              <tr>
                <td>{{ $item->created_at }}</td>
                <td>{{ $item->filename }}</td>
                <td>{{ number_format($item->size / 1024,1,',','.') }} KB</td>
                <td>{{ $item->status }}</td>
                <td>
                  @if ($item->status==='Berhasil')
                    <a href="/backup/{{ $item->id }}/unduh">Unduh</a>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5">Belum ada cadangan.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="pager">
        @if ($backups->previousPageUrl())
          <a href="{{ $backups->previousPageUrl() }}">Sebelumnya</a>
        @endif
        @if ($backups->nextPageUrl())
          <a href="{{ $backups->nextPageUrl() }}">Berikutnya</a>
        @endif
      </div>
    </section>
    <section>
      <h2>Pulihkan database</h2>
      <p>Pemulihan mengganti data aktif dengan isi arsip. Sistem menyimpan cadangan sebelum perubahan. Setelah berhasil, masuk kembali dengan akun yang tercantum dalam arsip.</p>
      <form
        method="post"
        enctype="multipart/form-data"
        action="/backup/pulihkan"
      >
        @csrf
        <label
          >Arsip cadangan<input
            required
            type="file"
            name="archive"
            accept=".kosbackup" /></label
        ><label
          >Kata sandi saat ini<input
            type="password"
            required
            name="password"
            autocomplete="current-password" /></label
        ><label class="confirm"
          ><input type="checkbox" name="confirm" value="1" required /> Saya
          menyetujui penggantian data aktif.</label
        ><button>Pulihkan database</button>
      </form>
    </section>
  </div>
@endsection
