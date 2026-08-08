@props(['status'])
{{ match ($status) {
    'approved' => 'Disetujui',
    'rejected' => 'Ditolak',
    'pending' => 'Menunggu',
    'fulfilled' => 'Terpenuhi',
    default => ucfirst($status),
} }}
