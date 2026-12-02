<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProdukController extends Controller
{
    public function index()
    {
        $produk = Produk::with('relasiKategori')->get();

        return response()->json([
            'status' => 'success',
            'data' => $produk,
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_produk' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'numeric', 'min:0', Rule::when(Str::lower((string) $request->input('tipe_produk')) === 'custom', ['min:50000'])],
            'tipe_produk' => ['required', 'string', 'max:50'],
            'jumlah_stok' => ['required', 'integer', 'min:0'],
            'id_kategori' => ['nullable', 'exists:kategori,id_kategori'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'foto' => ['nullable', 'string', 'max:255'],
            'status_ketersediaan' => ['sometimes', Rule::in(['Tersedia', 'Tidak Tersedia'])],
        ]);

        if (Str::lower($validated['tipe_produk']) === 'custom') {
            $validated['kategori'] = null;
            $validated['id_kategori'] = null;
        }

        if ($validated['tipe_produk'] !== 'Custom'
            && ($validated['status_ketersediaan'] ?? 'Tersedia') === 'Tersedia'
            && $validated['jumlah_stok'] < 1) {
            throw ValidationException::withMessages([
                'jumlah_stok' => 'Stok harus lebih dari 0 agar produk ready-stock dapat ditampilkan sebagai tersedia.',
            ]);
        }

        $produk = Produk::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Produk berhasil ditambahkan',
            'data' => $produk,
        ], 201);
    }
}
