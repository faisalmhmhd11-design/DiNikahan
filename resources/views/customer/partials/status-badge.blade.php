@php
    $labels = [
        'pending_vendor_approval' => 'Menunggu Persetujuan Vendor',
        'approved' => 'Disetujui Vendor',
        'rejected' => 'Ditolak Vendor',
        'pending_payment' => 'Menunggu Pembayaran',
        'deposit_paid' => 'DP Dibayar',
        'confirmed' => 'Dikonfirmasi',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
    ];
@endphp
<span class="status status-{{ $status }}">{{ $labels[$status] ?? ucfirst($status) }}</span>
