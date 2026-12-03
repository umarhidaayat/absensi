<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Absensi - {{ $user->name }}</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #333; }
        .header { text-align: center; margin-bottom: 15px; border-bottom: 2px solid #333; padding-bottom: 8px; }
        .title { font-size: 16px; font-weight: bold; margin: 0; }
        .subtitle { font-size: 12px; margin: 4px 0 0 0; color: #555; }
        .info-table { width: 100%; margin-bottom: 12px; }
        .info-table td { padding: 2px 0; }

        .summary-title { font-size: 11px; font-weight: bold; text-transform: uppercase; margin: 10px 0 5px 0; color: #222; }
        table.summary { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.summary th, table.summary td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: center; }
        table.summary th { background-color: #f3f4f6; font-size: 10px; text-transform: uppercase; color: #4b5563; }
        table.summary td { font-size: 11px; }
        .sub-metric { font-size: 9px; display: block; margin-bottom: 2px; font-weight: bold; }
        .val-metric { font-size: 12px; font-weight: bold; }
        .bg-total { background-color: #eef2ff; }
        
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th, table.data td { border: 1px solid #ddd; padding: 6px 8px; text-align: center; }
        table.data th { background-color: #f4f4f4; font-weight: bold; }
        table.data td.left { text-align: left; }
        
        .weekend { background-color: #ffeeee; }
        .text-red { color: #d32f2f; font-weight: bold; }
        .text-green { color: #2e7d32; font-weight: bold; }
        .text-blue { color: #1565c0; font-weight: bold; }
        .text-amber { color: #b45309; font-weight: bold; }
    </style>
</head>
<body>
    @php
        $summary = $detailSummary ?? [
            'late_mins'         => 0,
            'early_mins'        => 0,
            'over_mins'         => 0,
            'over_days'         => 0,
            'potongan_telat'    => 0,
            'bonus_awal'        => 0,
            'bonus_lebih_jam'   => 0,
            'bonus_lembur_hari' => 0,
            'net_total'         => 0,
        ];

        $totalHadir = $attendances->whereIn('status', ['present', 'hadir'])->count();
        $totalAlpha = $attendances->where('status', 'alpha')->count();
        $totalIzin  = $attendances->where('status', 'izin')->count();
        $totalSakit = $attendances->where('status', 'sakit')->count();
        $totalCuti  = $attendances->where('status', 'cuti')->count();
    @endphp

    <div class="header">
        <p class="title">REKAPITULASI DETAIL ABSENSI KARYAWAN</p>
        <p class="subtitle">Sistem Absensi</p>
    </div>

    <table class="info-table">
        <tr>
            <td width="15%"><strong>Nama Karyawan</strong></td>
            <td width="2%">:</td>
            <td width="33%">{{ strtoupper($user->name) }}</td>
            <td width="15%"><strong>Periode</strong></td>
            <td width="2%">:</td>
            <td width="33%">{{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }} - {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</td>
        </tr>
    </table>

    {{-- Ringkasan Kehadiran --}}
    <div class="summary-title">Ringkasan Kehadiran</div>
    <table class="summary">
        <thead>
            <tr>
                <th width="20%">Hadir</th>
                <th width="20%">Alpha</th>
                <th width="20%">Izin</th>
                <th width="20%">Sakit</th>
                <th width="20%">Cuti</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-green">{{ $totalHadir }} Hari</td>
                <td class="text-red">{{ $totalAlpha }} Hari</td>
                <td class="text-blue">{{ $totalIzin }} Hari</td>
                <td class="text-amber">{{ $totalSakit }} Hari</td>
                <td><strong>{{ $totalCuti }} Hari</strong></td>
            </tr>
        </tbody>
    </table>

    {{-- Ringkasan Bonus & Potongan --}}
    <div class="summary-title">Ringkasan Bonus &amp; Potongan</div>
    <table class="summary">
        <thead>
            <tr>
                <th width="20%">Potongan Telat</th>
                <th width="20%">Bonus Datang Awal</th>
                <th width="20%">Bonus Kelebihan Jam</th>
                <th width="20%">Bonus Lembur Hari</th>
                <th width="20%" class="bg-total">Total Bersih</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <span class="sub-metric text-red">{{ $summary['late_mins'] }} Menit</span>
                    <span class="val-metric text-red">-Rp {{ number_format($summary['potongan_telat'], 0, ',', '.') }}</span>
                </td>
                <td>
                    <span class="sub-metric text-green">{{ $summary['early_mins'] }} Menit</span>
                    <span class="val-metric text-green">+Rp {{ number_format($summary['bonus_awal'], 0, ',', '.') }}</span>
                </td>
                <td>
                    <span class="sub-metric text-blue">{{ $summary['over_mins'] }} Menit</span>
                    <span class="val-metric text-blue">+Rp {{ number_format($summary['bonus_lebih_jam'], 0, ',', '.') }}</span>
                </td>
                <td>
                    <span class="sub-metric text-amber">{{ $summary['over_days'] }} Hari</span>
                    <span class="val-metric text-amber">+Rp {{ number_format($summary['bonus_lembur_hari'], 0, ',', '.') }}</span>
                </td>
                <td class="bg-total">
                    <span class="sub-metric" style="color: #555;">Diterima</span>
                    <span class="val-metric {{ $summary['net_total'] >= 0 ? 'text-blue' : 'text-red' }}">
                        Rp {{ number_format($summary['net_total'], 0, ',', '.') }}
                    </span>
                </td>
            </tr>
        </tbody>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>Hari / Tanggal</th>
                <th>Status</th>
                <th>Kantor & Shift</th>
                <th>Masuk</th>
                <th>Pulang</th>
                <th>Telat (Mnt)</th>
                <th>Kelebihan (Mnt)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($dates as $date)
                @php
                    $dateStr = $date->format('Y-m-d');
                    $isWeekend = $date->isWeekend(); 
                    $absen = $attendances[$dateStr] ?? null;
                    
                    $matchedShift = null;
                    if($absen && $absen->location && $absen->location !== '-'){
                        foreach($offices as $office) {
                            foreach($office->shifts as $shift) {
                                if($office->name . ' - ' . $shift->name === $absen->location) {
                                    $matchedShift = $shift;
                                }
                            }
                        }
                    }

                    $late = 0; $over = 0;
                    if ($matchedShift && $absen->time_in) {
                        $inParts = explode(':', $absen->time_in);
                        $inMins = ((int) ($inParts[0] ?? 0) * 60) + (int) ($inParts[1] ?? 0);

                        $startParts = explode(':', $matchedShift->start_time);
                        $startMins = ((int) ($startParts[0] ?? 0) * 60) + (int) ($startParts[1] ?? 0);

                        if ($inMins > $startMins) {
                            $late = $inMins - $startMins;
                        }

                        if ($absen->time_out) {
                            $outParts = explode(':', $absen->time_out);
                            $outMins = ((int) ($outParts[0] ?? 0) * 60) + (int) ($outParts[1] ?? 0);

                            $endParts = explode(':', $matchedShift->end_time);
                            $endMins = ((int) ($endParts[0] ?? 0) * 60) + (int) ($endParts[1] ?? 0);

                            if ($outMins > $endMins) {
                                $over = $outMins - $endMins;
                            }
                        }
                    }
                @endphp

                <tr class="{{ $isWeekend ? 'weekend' : '' }}">
                    <td class="left">
                        <strong class="{{ $isWeekend ? 'text-red' : '' }}">{{ $date->translatedFormat('l') }}</strong><br>
                        <span style="font-size: 10px; color: #555;">{{ $date->translatedFormat('d M Y') }}</span>
                    </td>
                    <td>{{ $absen ? ucfirst($absen->status) : '-' }}</td>
                    <td class="left">{{ $absen ? $absen->location : '-' }}</td>
                    <td class="{{ $absen && $absen->time_in ? 'text-green' : '' }}">
                        {{ $absen && $absen->time_in ? substr($absen->time_in, 0, 5) : '-' }}
                    </td>
                    <td class="{{ $absen && $absen->time_out ? 'text-red' : '' }}">
                        {{ $absen && $absen->time_out ? substr($absen->time_out, 0, 5) : '-' }}
                    </td>
                    <td class="text-red">{{ $late > 0 ? $late : '-' }}</td>
                    <td class="text-blue">{{ $over > 0 ? '+' . $over : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

</body>
</html>