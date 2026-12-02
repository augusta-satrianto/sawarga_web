<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Penduduk;
use App\Models\Surat;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    // GET /dashboard - ringkasan sesuai peran.
    public function index(Request $request): View
    {
        $user = $request->user();

        if (! $user->isRt()) {
            return view('warga.dashboard', [
                'jumlahSurat' => Surat::where('user_id', $user->id)->count(),
                'jumlahLaporan' => Laporan::where('user_id', $user->id)->count(),
                'laporanSelesai' => Laporan::where('user_id', $user->id)->where('status', 'Selesai')->count(),
            ]);
        }

        // Laporan aktif dikelompokkan menurut prioritas hasil pembobotan.
        $aktif = Laporan::where('status', '!=', 'Selesai')->get();
        $perPrioritas = ['Tinggi' => 0, 'Sedang' => 0, 'Rendah' => 0];
        foreach ($aktif as $l) {
            $perPrioritas[$l->rincianPrioritas()['prioritas']]++;
        }

        $menunggu = Surat::with('user')->where('status', 'Menunggu Verifikasi')->get()
            ->sortBy([fn ($a, $b) => Surat::URUT_PRIORITAS[$a->rincianPrioritas()['prioritas']] <=> Surat::URUT_PRIORITAS[$b->rincianPrioritas()['prioritas']], ['id', 'asc']]);

        return view('rt.dashboard', [
            'jumlahWarga' => Penduduk::count(),
            'jumlahKk' => Penduduk::where('hubungan', 'Kepala Keluarga')->count(),
            'jumlahSurat' => Surat::count(),
            'menunggu' => $menunggu,
            'jumlahLaporan' => Laporan::count(),
            'jumlahAktif' => $aktif->count(),
            'perPrioritas' => $perPrioritas,
        ]);
    }
}
