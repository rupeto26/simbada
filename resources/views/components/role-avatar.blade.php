@php
    $roleAvatar = in_array($role, ['admin', 'pengelola', 'pengguna', 'verifikator'], true) ? $role : 'pengguna';
@endphp

<div class="role-avatar role-avatar--{{ $roleAvatar }} {{ ($large ?? false) ? 'role-avatar--large' : '' }}">
    <img src="{{ asset('icons/roles/'.$roleAvatar.'.png') }}" alt="Foto profil {{ ucfirst($roleAvatar) }}">
</div>
