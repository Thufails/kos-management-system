@extends ('layout')
@section ('title','Formulir kamar')
@section ('content')
  <h1>Formulir kamar</h1>
  <form
    class="entry"
    method="post"
    action="{{ $room ? '/kamar/'.$room->id : '/kamar' }}"
  >
    @csrf
    @if ($room) @method ('PUT') @endif
    <label
      >Nomor kamar<input
        type="text"
        name="number"
        required
        value="{{ old('number', $room?->number) }}" /></label
    ><label
      >Tipe<select name="type">
        <option
          value="AC"
          @selected ((string)(old('type', $room?->type)) === 'AC')
        >
          AC
        </option>
        <option
          value="Non-AC"
          @selected ((string)(old('type', $room?->type)) === 'Non-AC')
        >
          Non-AC
        </option>
      </select></label
    >
    @if (auth()->user()->role === 'Super Admin')
      <label
        >Tarif bulanan (Rp)<input
          type="number"
          name="rate"
          value="{{ old('rate', $room?->rate) }}"
      /></label>
    @endif
    <label
      >Status<select name="status">
        <option
          value="Kosong"
          @selected ((string)(old('status', $room?->status)) === 'Kosong')
        >
          Kosong
        </option>
        <option
          value="Terisi"
          @selected ((string)(old('status', $room?->status)) === 'Terisi')
        >
          Terisi
        </option>
        <option
          value="Dalam Perbaikan"
          @selected ((string)(old('status', $room?->status)) === 'Dalam Perbaikan')
        >
          Dalam Perbaikan
        </option>
      </select></label
    ><label
      >Catatan<input
        type="text"
        name="notes"
        value="{{ old('notes', $room?->notes) }}" /></label
    ><button>Simpan kamar</button>
  </form>
@endsection
