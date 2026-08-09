<div class="row">
    <div>
        <label for="name">Nama</label>
        <input id="name" name="name" value="{{ old('name', $user->name ?? '') }}" required>
    </div>
    <div>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $user->email ?? '') }}" required>
    </div>
</div>
<div class="row">
    <div>
        <label for="role">Role</label>
        <select id="role" name="role" required>
            @foreach ($roles as $value => $label)
                <option value="{{ $value }}" @selected(old('role', $user->role ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status" required>
            <option value="pending" @selected(old('status', $user->status ?? 'approved') === 'pending')>Menunggu</option>
            <option value="approved" @selected(old('status', $user->status ?? 'approved') === 'approved')>Disetujui</option>
            <option value="rejected" @selected(old('status', $user->status ?? 'approved') === 'rejected')>Ditolak</option>
        </select>
    </div>
    <div>
        <input type="hidden" name="is_active" value="0">
        <label>
            <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $user->is_active ?? true))>
            Pengguna aktif dan dapat masuk
        </label>
    </div>
    <div>
        <label for="password">Password {{ isset($user) ? 'Baru' : '' }}</label>
        <input id="password" name="password" type="password" {{ isset($user) ? '' : 'required' }} placeholder="{{ isset($user) ? 'Kosongkan jika tidak diganti' : 'Minimal 8 karakter' }}">
    </div>
</div>
<div class="actions" style="margin-top: 16px;">
    <button class="button" type="submit">Simpan</button>
    <a class="button secondary" href="{{ route('users.index') }}">Batal</a>
</div>
