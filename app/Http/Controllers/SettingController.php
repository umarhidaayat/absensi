<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Office;
use App\Models\Shift;
use App\Models\Attendance;
use Carbon\Carbon;

class SettingController extends Controller
{
    public function index()
    {
        $offices = Office::all(); 
        return view('settings.index', compact('offices'));
    }

    public function create()
    {
        return view('settings.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'latitude' => 'required|string',
            'longitude' => 'required|string',
            'radius' => 'required|integer|min:10',
        ]);

        Office::create($request->all());

        return redirect()->route('setting.index')->with('success', 'Kantor baru berhasil ditambahkan!');
    }

    public function edit($id)
    {
        $office = Office::findOrFail($id);
        return view('settings.edit', compact('office'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'latitude' => 'required|string',
            'longitude' => 'required|string',
            'radius' => 'required|integer|min:10',
        ]);

        $office = Office::findOrFail($id);
        $office->update($request->all());

        return redirect()->route('setting.index')->with('success', 'Data kantor berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $office = Office::findOrFail($id);
        
        // Hapus juga semua shift yang terhubung dengan kantor ini agar database bersih
        $office->shifts()->delete(); 
        
        // Baru hapus data kantornya
        $office->delete();

        return redirect()->route('setting.index')->with('success', 'Data kantor beserta shift-nya berhasil dihapus permanen!');
    }

    public function shiftIndex(Office $office)
    {
        $shifts = $office->shifts;
        return view('settings.shift', compact('office', 'shifts'));
    }

    public function shiftStore(Request $request, Office $office)
    {
        $request->validate([
            'name' => 'required|string',
            'start_time' => 'required',
            'end_time' => 'required',
        ]);

        $office->shifts()->create($request->all());

        return back()->with('success', 'Shift berhasil ditambahkan!');
    }

    public function shiftDestroy(Shift $shift)
    {
        $shift->delete();
        return back()->with('success', 'Shift berhasil dihapus!');
    }

    public function cleanupAttendances(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Akses Ditolak! Hanya Admin yang dapat menghapus data absensi.');
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $startDate = Carbon::parse($validated['start_date'])->toDateString();
        $endDate   = Carbon::parse($validated['end_date'])->toDateString();

        // Hitung awal periode cut-off 25-24 aktif saat ini agar data berjalan aman
        $now = Carbon::now();
        $activeStart = $now->day >= 25
            ? $now->copy()->day(25)->toDateString()
            : $now->copy()->subMonthNoOverflow()->day(25)->toDateString();

        if ($endDate >= $activeStart) {
            return back()->with(
                'error',
                'Tanggal akhir tidak boleh masuk ke periode aktif saat ini (mulai ' . Carbon::parse($activeStart)->format('d M Y') . ').'
            );
        }

        $deletedCount = Attendance::whereBetween('date', [$startDate, $endDate])->delete();

        return back()->with(
            'success',
            "Berhasil menghapus {$deletedCount} data absensi periode "
            . Carbon::parse($startDate)->format('d M Y') . ' s/d '
            . Carbon::parse($endDate)->format('d M Y') . '.'
        );
    }
}