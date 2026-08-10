@props(['status'])
{{ match ($status) {
    'approved' => 'Disetujui',
    'rejected' => 'Ditolak',
    'pending' => 'Menunggu',
    'fulfilled' => 'Terpenuhi',
    'cancelled' => 'Dibatalkan',
    default => ucfirst($status),
} }}
