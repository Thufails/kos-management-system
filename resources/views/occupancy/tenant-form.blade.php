@extends ('layout')
@section ('title','Formulir penghuni')
@section ('content')
  <h1>Formulir penghuni</h1>
  <form
    class="entry"
    method="post"
    action="{{ $tenant ? '/penghuni/'.$tenant->id : '/penghuni' }}"
  >
    @csrf
    @if ($tenant) @method ('PUT') @endif
    <label
      >Nama lengkap<input
        type="text"
        name="name"
        required
        value="{{ old('name', $tenant?->name) }}" /></label
    ><label
      >Nomor HP / WhatsApp<input
        type="tel"
        name="phone"
        required
        value="{{ old('phone', $tenant?->phone) }}" /></label
    ><label
      >Jenis kelamin<select name="gender">
        <option
          value=""
          @selected ((string)(old('gender', $tenant?->gender)) === '')
        >
          Pilih jika perlu
        </option>
        <option
          value="Laki-laki"
          @selected ((string)(old('gender', $tenant?->gender)) === 'Laki-laki')
        >
          Laki-laki
        </option>
        <option
          value="Perempuan"
          @selected ((string)(old('gender', $tenant?->gender)) === 'Perempuan')
        >
          Perempuan
        </option>
      </select></label
    ><label
      >Asal daerah<input
        type="text"
        name="origin"
        value="{{ old('origin', $tenant?->origin) }}"
    /></label>
    @if (auth()->user()->role === 'Super Admin')
      <label
        >Hari jatuh tempo khusus (1–31)<input
          type="number"
          name="due_day"
          value="{{ old('due_day', $tenant?->due_day) }}"
      /></label>
    @endif
    <label
      >Catatan<input
        type="text"
        name="notes"
        value="{{ old('notes', $tenant?->notes) }}"
    /></label>
    @unless ($tenant)
      <label
        >Kamar tersedia<select name="room_id" required>
          <option value="">Pilih kamar</option>
          @foreach ($rooms as $r)
            <option value="{{ $r->id }}" @selected (old('room_id')==$r->id)>
              Kamar {{ $r->number }} · {{ $r->type }}
            </option>
          @endforeach</select></label
      ><label
        >Tanggal masuk<input
          type="date"
          name="start_date"
          required
          value="{{ old('start_date',today()->toDateString()) }}"
      /></label>
    @endunless
    <button>Simpan penghuni</button>
  </form>
@endsection
