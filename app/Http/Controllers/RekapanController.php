<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Office;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class RekapanController extends Controller
{
    // Fungsi bantuan untuk mendapatkan default tanggal (Smart Cut-Off 25 - 24)
    private function getDefaultDateRange()
    {
        $now = Carbon::now();
        if ($now->day >= 25) {
            // Jika hari ini tanggal 25 atau lebih: 25 Bulan Ini - 24 Bulan Depan
            $start = $now->copy()->day(25)->toDateString();
            $end = $now->copy()->addMonthNoOverflow()->day(24)->toDateString();
        } else {
            // Jika hari ini sebelum tanggal 25: 25 Bulan Lalu - 24 Bulan Ini
            $start = $now->copy()->subMonthNoOverflow()->day(25)->toDateString();
            $end = $now->copy()->day(24)->toDateString();
        }
        return ['start' => $start, 'end' => $end];
    }

    private function buildShiftLookup($offices)
    {
        $shiftLookup = [];
        foreach ($offices as $office) {
            foreach ($office->shifts as $shift) {
                $label = $office->name . ' - ' . $shift->name;
                $shiftLookup[$label] = $shift;
            }
        }
        return $shiftLookup;
    }

    public function index(Request $request)
    {
        $defaultDates = $this->getDefaultDateRange();
        $startDate = $request->input('start_date', $defaultDates['start']);
        $endDate = $request->input('end_date', $defaultDates['end']);
        
        if (auth()->user()->role === 'admin') {
            // Tambahkan orderBy di sini agar urut A-Z
            $users = User::where('role', 'karyawan')->orderBy('name', 'asc')->get();
        } else {
            $users = User::where('id', auth()->id())->get();
        }

        $attendances = Attendance::whereBetween('date', [$startDate, $endDate])->get();

        $offices = Office::with('shifts')->get();
        $shiftLookup = $this->buildShiftLookup($offices);

        $bonusSummaries = [];
        foreach ($users as $user) {
            $userAbsen = $attendances->where('user_id', $user->id);
            $bonusSummaries[$user->id] = $this->calculateUserBonusSummary($userAbsen, $shiftLookup);
        }

        return view('attendance.rekapan', compact('users', 'attendances', 'startDate', 'endDate', 'bonusSummaries'));
    }

    public function detail(Request $request, $id)
    {
        if (auth()->user()->role === 'karyawan' && auth()->id() != $id) {
            abort(403, 'Akses Ditolak! Anda hanya diizinkan melihat data absensi Anda sendiri.');
        }

        $user = User::findOrFail($id);
        
        $defaultDates = $this->getDefaultDateRange();
        $startDate = $request->input('start_date', $defaultDates['start']);
        $endDate = $request->input('end_date', $defaultDates['end']);

        $attendances = Attendance::where('user_id', $id)
            ->whereBetween('date', [$startDate, $endDate])
            ->get()
            ->keyBy('date'); 

        $offices = Office::with('shifts')->get();
        $shiftLookup = $this->buildShiftLookup($offices);
        $detailSummary = $this->calculateUserBonusSummary($attendances->values(), $shiftLookup);

        $dates = [];
        $currentDate = Carbon::parse($startDate);
        $lastDate = Carbon::parse($endDate);

        while ($currentDate->lte($lastDate)) {
            $dates[] = $currentDate->copy();
            $currentDate->addDay();
        }

        return view('attendance.detail', compact('user', 'attendances', 'startDate', 'endDate', 'dates', 'offices', 'detailSummary'));
    }

    public function exportPdf(Request $request, $id)
    {
        // Pengecekan akses
        if (auth()->user()->role === 'karyawan' && auth()->id() != $id) {
            abort(403, 'Akses Ditolak!');
        }

        $user = User::findOrFail($id);
        
        $defaultDates = $this->getDefaultDateRange();
        $startDate = $request->input('start_date', $defaultDates['start']);
        $endDate = $request->input('end_date', $defaultDates['end']);

        $attendances = Attendance::where('user_id', $id)
            ->whereBetween('date', [$startDate, $endDate])
            ->get()
            ->keyBy('date'); 

        $offices = Office::with('shifts')->get();
        $shiftLookup = $this->buildShiftLookup($offices);
        $detailSummary = $this->calculateUserBonusSummary($attendances->values(), $shiftLookup);

        $dates = [];
        $currentDate = Carbon::parse($startDate);
        $lastDate = Carbon::parse($endDate);

        while ($currentDate->lte($lastDate)) {
            $dates[] = $currentDate->copy();
            $currentDate->addDay();
        }

        // Generate PDF menggunakan view khusus
        $pdf = Pdf::loadView('attendance.pdf', compact('user', 'attendances', 'startDate', 'endDate', 'dates', 'offices', 'detailSummary'))
                  ->setPaper('a4', 'landscape'); // Menggunakan format A4 Lanskap agar tabel muat

        // Download file PDF
        return $pdf->download('Detail_Absensi_' . str_replace(' ', '_', $user->name) . '_' . $startDate . '_' . $endDate . '.pdf');
    }

    public function updateDetail(Request $request, $id)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Akses Ditolak! Hanya Admin yang dapat mengubah log absensi.');
        }

        $logs = $request->input('logs', []);

        foreach ($logs as $date => $data) {
            $timeIn = $data['time_in'] ?? null;
            $timeOut = $data['time_out'] ?? null;
            $shiftInfo = $data['shift_info'] ?? null;
            $status = $data['status'] ?? null;

            if (empty($timeIn) && empty($timeOut) && empty($status)) {
                Attendance::where('user_id', $id)->where('date', $date)->delete();
                continue; 
            }

            $finalStatus = !empty($status) ? $status : 'present';

            Attendance::updateOrCreate(
                ['user_id' => $id, 'date' => $date],
                [
                    // Gunakan strtotime agar format waktu selalu terbaca benar (H:i:s)
                    'time_in' => !empty($timeIn) ? date('H:i:s', strtotime($timeIn)) : null,
                    'time_out' => !empty($timeOut) ? date('H:i:s', strtotime($timeOut)) : null,
                    'location' => !empty($shiftInfo) ? $shiftInfo : '-', 
                    'status' => $finalStatus
                ]
            );
        }

        return back()->with('success', 'Perubahan log absensi & status berhasil disimpan ke database!');
    }

    private function calculateUserBonusSummary($userAbsen, array $shiftLookup, array $rates = [])
    {
        $rateLate    = $rates['rate_late'] ?? 166;
        $rateEarly   = $rates['rate_early'] ?? 0;
        $rateOverMin = $rates['rate_over_min'] ?? 209;
        $rateOverDay = $rates['rate_over_day'] ?? 55000;

        $lateMins = 0;
        $earlyMins = 0;
        $overMins = 0;
        $overDays = 0;

        foreach ($userAbsen as $absen) {
            if ((stripos((string) $absen->location, 'LEMBUR') !== false || Carbon::parse($absen->date)->isWeekend()) && $absen->time_in) {
                $overDays++;
            }

            $shift = $shiftLookup[$absen->location] ?? null;
            if ($shift && $absen->time_in) {
                $inParts = explode(':', $absen->time_in);
                $inMins = ((int) ($inParts[0] ?? 0) * 60) + (int) ($inParts[1] ?? 0);

                $startParts = explode(':', $shift->start_time);
                $startMins = ((int) ($startParts[0] ?? 0) * 60) + (int) ($startParts[1] ?? 0);

                if ($inMins > $startMins) {
                    $lateMins += ($inMins - $startMins);
                } elseif ($inMins < $startMins) {
                    $earlyMins += ($startMins - $inMins);
                }

                if ($absen->time_out) {
                    $outParts = explode(':', $absen->time_out);
                    $outMins = ((int) ($outParts[0] ?? 0) * 60) + (int) ($outParts[1] ?? 0);

                    $endParts = explode(':', $shift->end_time);
                    $endMins = ((int) ($endParts[0] ?? 0) * 60) + (int) ($endParts[1] ?? 0);

                    if ($outMins > $endMins) {
                        $overMins += ($outMins - $endMins);
                    }
                }
            }
        }

        $potonganTelat = $lateMins * $rateLate;
        $bonusAwal = $earlyMins * $rateEarly;
        $bonusLebihJam = $overMins * $rateOverMin;
        $bonusLemburHari = $overDays * $rateOverDay;
        $netTotal = ($bonusAwal + $bonusLebihJam + $bonusLemburHari) - $potonganTelat;

        return [
            'late_mins'         => $lateMins,
            'early_mins'        => $earlyMins,
            'over_mins'         => $overMins,
            'over_days'         => $overDays,
            'potongan_telat'    => $potonganTelat,
            'bonus_awal'        => $bonusAwal,
            'bonus_lebih_jam'   => $bonusLebihJam,
            'bonus_lembur_hari' => $bonusLemburHari,
            'net_total'         => $netTotal,
        ];
    }
}