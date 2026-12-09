@props(['status'])

@php
    $color = match ($status) {
        'Selesai', 'Lunas', 'Semua Siap', 'Deal', 'Terverifikasi' => 'text-emerald-700 bg-emerald-50 border-emerald-200',
        'Berjalan' => 'text-amber-900 bg-amber-100 border-amber-200',
        'Edit belum selesai', 'Belum Ploting Kru' => 'text-white bg-red-700 border-red-800',
        'Follow Up', 'Nunggu DP' => 'text-gray-800 bg-gray-100 border-gray-200',
        'Dibayar Sebagian', 'DP' => 'text-[#D04A0A] bg-orange-50 border-orange-200',
        'Belum Dibayar', 'Dibatalkan', 'Tidak Jadi', 'Tinggi' => 'text-rose-700 bg-rose-50 border-rose-200',
        'Terjadwal', 'Sudah Dihubungi', 'Leads Baru', 'Sedang' => 'text-[#28596B] bg-sky-50 border-sky-200',
        default => 'text-[#64748B] bg-[#F4F6F7] border-[#E5E9ED]',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium border {$color}"]) }}>
    {{ $status }}
</span>
