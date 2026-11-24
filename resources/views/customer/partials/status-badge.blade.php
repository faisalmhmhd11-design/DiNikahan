@php
    $labels = [
        'pending_payment' => 'Menunggu Pembayaran',
        'deposit_paid' => 'DP Dibayar',
        'confirmed' => 'Dikonfirmasi',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
    ];
@endphp
<span class="status status-{{ $status }}">{{ $labels[$status] ?? ucfirst($status) }}</span>
