<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KuotaHarian;
use App\Models\Pesanan;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananController extends Controller
{
    public function index()
    {
        $pesanan = Pesanan::with(['pelanggan', 'admin', 'komposisiBuket', 'pembayaran'])->get();

        return response()->json([
            'status' => 'success',
            'data' => $pesanan,
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_pelanggan' => 'required|exists:pelanggan,id_pelanggan',
            'jenis_pesanan' => 'required|string',
            'tgl_waktu_delivery_pickup' => 'required|date',
            'lokasi_kirim' => 'required|string',
            'total_pesanan' => 'required|numeric',
        ]);

        $pesanan = DB::transaction(function () use ($validated) {
            $date = CarbonImmutable::parse($validated['tgl_waktu_delivery_pickup'])->toDateString();

            KuotaHarian::query()->firstOrCreate(
                ['tanggal' => $date],
                [
                    'max_kuota' => KuotaHarian::DEFAULT_MAX_KUOTA,
                    'kuota_terpakai' => 0,
                    'status_kuota' => 'Tersedia',
                ]
            );

            $quota = KuotaHarian::query()
                ->where('tanggal', $date)
                ->lockForUpdate()
                ->firstOrFail();

            $usedQuota = Pesanan::query()
                ->countsTowardQuota()
                ->whereDate('tgl_waktu_delivery_pickup', $date)
                ->count();

            if ($usedQuota >= $quota->max_kuota) {
                throw ValidationException::withMessages([
                    'tgl_waktu_delivery_pickup' => 'Kuota pesanan pada tanggal tersebut sudah penuh.',
                ]);
            }

            $order = Pesanan::create($validated);
            $usedQuota++;

            $quota->update([
                'kuota_terpakai' => $usedQuota,
                'status_kuota' => $usedQuota >= $quota->max_kuota ? 'Penuh' : 'Tersedia',
            ]);

            return $order;
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Pesanan berhasil dibuat',
            'data' => $pesanan,
        ], 201);
    }
}
