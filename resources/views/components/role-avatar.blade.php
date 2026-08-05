@php
    $roleAvatar = in_array($role, ['admin', 'pengelola', 'pengguna', 'verifikator'], true) ? $role : 'pengguna';
@endphp

<div class="role-avatar role-avatar--{{ $roleAvatar }} {{ ($large ?? false) ? 'role-avatar--large' : '' }}" role="img" aria-label="Avatar {{ ucfirst($roleAvatar) }}">
    @switch($roleAvatar)
        @case('admin')
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 3 19 6v5c0 4.6-2.8 8-7 10-4.2-2-7-5.4-7-10V6l7-3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            @break
        @case('pengelola')
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="m4 8 8-4 8 4-8 4-8-4Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                <path d="M4 8v8l8 4 8-4V8M12 12v8" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
            </svg>
            @break
        @case('verifikator')
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/>
                <path d="m8 12 2.5 2.5L16.5 9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            @break
        @default
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="1.8"/>
                <path d="M5 20c.8-4 3.1-6 7-6s6.2 2 7 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
    @endswitch
</div>
