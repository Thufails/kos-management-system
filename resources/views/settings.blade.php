@extends ('layout')
@section ('title','Pengaturan kos')
@section ('content')
  <h1>Pengaturan kos</h1>
  <p>Perubahan tarif standar berlaku untuk seluruh kamar dengan tipe terkait. Tagihan yang sudah diterbitkan menyimpan tarif asalnya.</p>
  <form class="entry" method="post" action="/pengaturan">
    @csrf
    <label
      >Nama kos<input
        type="text"
        name="kos_name"
        required
        value="{{ old('kos_name',$settings['kos_name']) }}" /></label
    ><label
      >Pemilik<input
        type="text"
        name="owner"
        value="{{ old('owner',$settings['owner']) }}" /></label
    ><label
      >Kontak<input
        type="tel"
        name="contact"
        value="{{ old('contact',$settings['contact']) }}" /></label
    ><label
      >Alamat<input
        type="text"
        name="address"
        value="{{ old('address',$settings['address']) }}" /></label
    ><label
      >Tarif AC (Rp)<input
        type="number"
        name="default_ac"
        required
        value="{{ old('default_ac',$settings['default_ac']) }}" /></label
    ><label
      >Tarif Non-AC (Rp)<input
        type="number"
        name="default_nonac"
        required
        value="{{ old('default_nonac',$settings['default_nonac']) }}" /></label
    ><label
      >Hari penerbitan (1–31)<input
        type="number"
        name="billing_day"
        required
        value="{{ old('billing_day',$settings['billing_day']) }}" /></label
    ><label
      >Hari jatuh tempo (1–31)<input
        type="number"
        name="due_day"
        required
        value="{{ old('due_day',$settings['due_day']) }}" /></label
    ><label
      >Pembayaran sebagian<select name="partial_payments">
        <option
          value="1"
          @selected ((string)($settings['partial_payments']) === '1')
        >
          Diizinkan
        </option>
        <option
          value="0"
          @selected ((string)($settings['partial_payments']) === '0')
        >
          Pelunasan penuh
        </option>
      </select></label
    >
    <fieldset>
      <legend>Metode pembayaran</legend>
      @foreach (["Tunai","Transfer","Lainnya"] as $m)
        <label
          ><span
            ><input
              type="checkbox"
              name="methods[]"
              value="{{ $m }}"
              @checked (in_array($m,json_decode($settings["payment_methods"],true)))
            />
            {{ $m }}</span
          ></label
        >
      @endforeach
    </fieldset>
    <button>Simpan pengaturan</button>
  </form>
  <a class="action" href="/backup">Kelola backup dan pemulihan</a>
  <h2>Riwayat tarif</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Kamar</th>
          <th>Berlaku sejak</th>
          <th>Tarif</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($rates as $r)
          <tr>
            <td>{{ $r->number }}</td>
            <td>
              {{ $r->effective_date==='1970-01-01'?'Tarif awal':$r->effective_date }}
            </td>
            <td>Rp{{ number_format($r->rate,0,',','.') }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="3">Belum ada data.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @include ('pagination',['rows'=>$rates])
@endsection
