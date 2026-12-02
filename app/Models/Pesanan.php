<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    use HasFactory;

    public const CANCELLED_STATUSES = ['Batal', 'Dibatalkan', 'Cancelled'];

    protected $table = 'pesanan';

    protected $primaryKey = 'id_pesanan';

    protected $fillable = [
        'id_pelanggan',
        'id_admin',
        'nama_pelanggan_snapshot',
        'email_pelanggan_snapshot',
        'no_hp_pelanggan_snapshot',
        'alamat_pelanggan_snapshot',
        'jenis_pesanan',
        'budget_buket',
        'tema_pilihan',
        'catatan_pelanggan',
        'tgl_waktu_delivery_pickup',
        'lokasi_kirim',
        'ongkir_doi',
        'total_pesanan',
        'status_pembayaran',
        'metode_pembayaran',
        'stok_direservasi',
        'status_pesanan',
    ];

    protected function casts(): array
    {
        return [
            'stok_direservasi' => 'boolean',
        ];
    }

    public function scopeCountsTowardQuota(Builder $query): Builder
    {
        return $query
            ->whereNotIn('status_pesanan', self::CANCELLED_STATUSES)
            ->where(function (Builder $builder): void {
                $builder->whereNull('metode_pembayaran')
                    ->orWhere('metode_pembayaran', '!=', 'Tunai di toko')
                    ->orWhere('status_pembayaran', '!=', 'Belum Dibayar')
                    ->orWhere('stok_direservasi', true);
            });
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function komposisiBuket(): HasMany
    {
        return $this->hasMany(KomposisiBuket::class, 'id_pesanan', 'id_pesanan');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_pesanan', 'id_pesanan');
    }

    public function getNamaPelangganAttribute(): ?string
    {
        return $this->nama_pelanggan_snapshot ?? $this->pelanggan?->nama_pelanggan;
    }

    public function getEmailPelangganAttribute(): ?string
    {
        return $this->email_pelanggan_snapshot ?? $this->pelanggan?->email;
    }

    public function getNoHpPelangganAttribute(): ?string
    {
        return $this->no_hp_pelanggan_snapshot ?? $this->pelanggan?->no_hp;
    }

    public function getAlamatPelangganAttribute(): ?string
    {
        return $this->alamat_pelanggan_snapshot ?? $this->pelanggan?->alamat;
    }
}
