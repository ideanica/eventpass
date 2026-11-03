@php
    $categories = ['Pernikahan','Ulang Tahun','Seminar','Konferensi','Pesta','Reuni','Wisuda','Corporate','Lainnya'];
    $statuses = ['draft','upcoming','ongoing','completed','archived'];
    $ev = $event ?? null;
@endphp
<div class="form-grid">
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Nama Event <span style="color:red">*</span></label>
            <input type="text" name="name" class="form-control @error('name') error @enderror"
                value="{{ old('name', $ev?->name) }}" required>
            @error('name')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label class="form-label">Kategori <span style="color:red">*</span></label>
            <select name="category" class="form-control" required>
                @foreach($categories as $cat)
                <option value="{{ $cat }}" {{ old('category', $ev?->category) == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>
            @error('category')<div class="form-error">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="form-group">
        <label class="form-label">Deskripsi</label>
        <textarea name="description" class="form-control" rows="3">{{ old('description', $ev?->description) }}</textarea>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Tanggal &amp; Waktu Mulai <span style="color:red">*</span></label>
            <input type="datetime-local" name="starts_at" class="form-control @error('starts_at') error @enderror"
                value="{{ old('starts_at', $ev?->starts_at?->format('Y-m-d\TH:i')) }}" required>
            @error('starts_at')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label class="form-label">Tanggal &amp; Waktu Selesai</label>
            <input type="datetime-local" name="ends_at" class="form-control @error('ends_at') error @enderror"
                value="{{ old('ends_at', $ev?->ends_at?->format('Y-m-d\TH:i')) }}">
            @error('ends_at')<div class="form-error">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Nama Venue</label>
            <input type="text" name="venue_name" class="form-control" value="{{ old('venue_name', $ev?->venue_name) }}">
        </div>
        <div class="form-group">
            <label class="form-label">Status Event <span style="color:red">*</span></label>
            <select name="status" class="form-control" required>
                @foreach($statuses as $s)
                <option value="{{ $s }}" {{ old('status', $ev?->status ?? 'draft') == $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <span class="form-hint">Status non-draft mengaktifkan alokasi paket event.</span>
        </div>
    </div>

    <div class="form-group">
        <label class="form-label">Alamat Venue</label>
        <textarea name="venue_address" class="form-control" rows="2">{{ old('venue_address', $ev?->venue_address) }}</textarea>
    </div>

    <div class="form-group">
        <label class="form-label">Plus One</label>
        <input type="hidden" name="allow_plus_one" value="0">
        <label style="display:flex;align-items:center;gap:8px;font-size:13.5px;">
            <input type="checkbox" name="allow_plus_one" value="1" {{ old('allow_plus_one', $ev?->allow_plus_one ?? false) ? 'checked' : '' }}>
            Izinkan pendamping (+1)
        </label>
    </div>
</div>
