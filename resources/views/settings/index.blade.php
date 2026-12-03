@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto space-y-6 m-4">

    {{-- Notifikasi Sukses / Error --}}
    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl relative" role="alert">
            <span class="block sm:inline font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl relative" role="alert">
            <span class="block sm:inline font-medium">{{ session('error') }}</span>
        </div>
    @endif

    {{-- Bagian Paling Atas: Pembersihan Data Absensi Lama (Default Cut-Off Bulan Lalu 25 - 24) --}}
    @php
        $now = now();
        if ($now->day >= 25) {
            $defaultDeleteStart = $now->copy()->subMonthNoOverflow()->day(25)->toDateString();
            $defaultDeleteEnd   = $now->copy()->day(24)->toDateString();
        } else {
            $defaultDeleteStart = $now->copy()->subMonthsNoOverflow(2)->day(25)->toDateString();
            $defaultDeleteEnd   = $now->copy()->subMonthNoOverflow()->day(24)->toDateString();
        }
    @endphp

    <div class="bg-white rounded-xl shadow-md border border-red-100 overflow-hidden">
        <div class="p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h3 class="text-lg font-bold text-red-600">🧹 Hapus Data Absensi Lama</h3>
                <p class="text-sm text-gray-500 mt-1">
                    Hapus permanen data absensi berdasarkan rentang tanggal (default otomatis periode cut-off bulan lalu). Pastikan rekap/PDF sudah diunduh terlebih dahulu.
                </p>
            </div>

            <form action="{{ route('setting.cleanupAttendances') }}" method="POST"
                  onsubmit="return confirm('PERINGATAN: Semua data absensi dari tanggal ' + this.start_date.value + ' sampai ' + this.end_date.value + ' akan dihapus permanen. Lanjutkan?');"
                  class="flex flex-wrap items-end gap-3">
                @csrf
                @method('DELETE')

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date"
                           value="{{ $defaultDeleteStart }}"
                           class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:border-red-500"
                           required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date"
                           value="{{ $defaultDeleteEnd }}"
                           class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:border-red-500"
                           required>
                </div>

                <button type="submit"
                        class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200 text-sm">
                    🗑️ Hapus Data Lama
                </button>
            </form>
        </div>
    </div>

    {{-- Bagian Utama: Daftar Kantor & Cabang --}}
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-800">🏢 Daftar Kantor & Cabang</h2>
                <a href="{{ route('setting.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded transition duration-200">
                    + Tambah Kantor
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="py-2 px-4 border-b text-left text-gray-600 font-semibold">Nama Kantor</th>
                            <th class="py-2 px-4 border-b text-left text-gray-600 font-semibold">Koordinat (Lat, Long)</th>
                            <th class="py-2 px-4 border-b text-left text-gray-600 font-semibold">Radius</th>
                            <th class="py-2 px-4 border-b text-center text-gray-600 font-semibold">Jumlah Shift</th>
                            <th class="py-2 px-4 border-b text-center text-gray-600 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($offices as $office)
                        <tr class="hover:bg-gray-50 transition duration-150">
                            <td class="py-3 px-4 border-b text-gray-800 font-medium">{{ $office->name }}</td>
                            <td class="py-3 px-4 border-b text-gray-600 text-sm">{{ $office->latitude }}, <br> {{ $office->longitude }}</td>
                            <td class="py-3 px-4 border-b text-gray-600">{{ $office->radius }} m</td>
                            
                            <td class="py-3 px-4 border-b text-center text-gray-600">
                                <span class="bg-blue-100 text-blue-800 text-xs font-semibold px-2.5 py-0.5 rounded">
                                    {{ $office->shifts->count() }} Shift
                                </span>
                            </td>
                            
                            <td class="py-3 px-4 border-b text-center">
                                <div class="flex flex-wrap items-center justify-center gap-2">
                                    <a href="{{ route('setting.shift', $office->id) }}" class="bg-green-500 hover:bg-green-600 text-white text-sm py-1.5 px-3 rounded transition duration-200">
                                        ⏱️ Kelola Shift
                                    </a>
                                    <a href="{{ route('setting.edit', $office->id) }}" class="bg-yellow-500 hover:bg-yellow-600 text-white text-sm py-1.5 px-3 rounded transition duration-200">
                                        ✏️ Edit
                                    </a>
                                    
                                    <form action="{{ route('setting.destroy', $office->id) }}" method="POST" class="inline-block" onsubmit="return confirm('PERINGATAN: Menghapus kantor ini juga akan menghapus semua shift di dalamnya. Lanjutkan?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bg-red-500 hover:bg-red-600 text-white text-sm py-1.5 px-3 rounded transition duration-200">
                                            🗑️ Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-gray-500">Belum ada data kantor yang ditambahkan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection[cite: 16]