@php
    $roleAvatar = in_array($role, ['admin', 'pengelola', 'pengguna', 'verifikator'], true) ? $role : 'pengguna';
    $avatarGender = in_array($gender ?? null, ['male', 'female'], true) ? $gender : 'male';
    $avatarFile = $roleAvatar.($avatarGender === 'female' ? '-female' : '').'.png';
@endphp

<div class="role-avatar role-avatar--{{ $roleAvatar }} {{ ($large ?? false) ? 'role-avatar--large' : '' }}">
    <img
        src="{{ asset('icons/roles/'.$avatarFile) }}"
        alt="Foto profil {{ $avatarGender === 'female' ? 'perempuan' : 'laki-laki' }} untuk role {{ ucfirst($roleAvatar) }}"
        width="{{ ($large ?? false) ? 82 : 44 }}"
        height="{{ ($large ?? false) ? 82 : 44 }}"
    >
</div>
