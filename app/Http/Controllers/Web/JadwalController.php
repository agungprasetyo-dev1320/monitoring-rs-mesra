<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Penugasan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function index(Request $request): View
    {
        $bulan = (int) $request->input('bulan', now('Asia/Jakarta')->month);
        $tahun = (int) $request->input('tahun', now('Asia/Jakarta')->year);
        $petugasId = $request->input('petugas');

        $query = Penugasan::with([
            'petugas:id,nama_lengkap',
            'area:id,nama_area',
            'laporanPekerjaan:id,id_penugasan,status_laporan',
        ])
            ->whereMonth('tanggal_tugas', $bulan)
            ->whereYear('tanggal_tugas', $tahun);

        if ($petugasId) {
            $query->where('id_petugas', $petugasId);
        }

        $penugasans = $query->orderBy('tanggal_tugas')->orderBy('jam_mulai_rencana')->get();

        /**
         * Agregasi per tanggal untuk sel kalender.
         * Format: ['Y-m-d' => ['dijadwalkan'=>n,'dikerjakan'=>n,'selesai'=>n,'terlambat'=>n,'total'=>n]]
         *
         * @var array<string,array{dijadwalkan:int,dikerjakan:int,selesai:int,terlambat:int,total:int}>
         */
        $agPerTanggal = [];
        foreach ($penugasans as $p) {
            $key = $p->tanggal_tugas instanceof Carbon
                ? $p->tanggal_tugas->format('Y-m-d')
                : Carbon::parse($p->tanggal_tugas)->format('Y-m-d');

            $status = $p->status_efektif;
            if (! isset($agPerTanggal[$key])) {
                $agPerTanggal[$key] = [
                    'dijadwalkan' => 0,
                    'dikerjakan' => 0,
                    'selesai' => 0,
                    'terlambat' => 0,
                    'total' => 0,
                ];
            }
            $agPerTanggal[$key][$status] = ($agPerTanggal[$key][$status] ?? 0) + 1;
            $agPerTanggal[$key]['total']++;
        }

        /**
         * Data detail per tanggal untuk panel kanan (JSON ke Alpine.js).
         * Format: ['Y-m-d' => [['id'=>...,'area'=>...,'jam'=>...,'petugas'=>...,'status'=>...], ...]]
         *
         * @var array<string,list<array{id:int,area:string,jam:string,petugas:string,status:string}>>
         */
        $detailPerTanggal = [];
        foreach ($penugasans as $p) {
            $key = $p->tanggal_tugas instanceof Carbon
                ? $p->tanggal_tugas->format('Y-m-d')
                : Carbon::parse($p->tanggal_tugas)->format('Y-m-d');

            $detailPerTanggal[$key][] = [
                'id' => $p->id,
                'area' => $p->area->nama_area ?? '—',
                'jam' => substr((string) $p->jam_mulai_rencana, 0, 5),
                'petugas' => $p->petugas->nama_lengkap ?? '—',
                'status' => $p->status_efektif,
            ];
        }

        $petugasList = User::where('peran', 'petugas')->where('status_aktif', true)
            ->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']);

        return view('web.supervisor.jadwal.index', [
            'penugasans' => $penugasans,
            'agPerTanggal' => $agPerTanggal,
            'detailPerTanggal' => $detailPerTanggal,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'petugasList' => $petugasList,
            'petugasId' => $petugasId,
            'pageTitle' => 'Penjadwalan Bulanan',
        ]);
    }
}
