<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    use HasFactory;

    public const PENDING_STATUSES = ['Pending', 'Menunggu Verifikasi', 'Perlu Verifikasi'];

    public const VERIFIED_STATUS = 'Terverifikasi';

    public const REJECTED_STATUS = 'Ditolak';

    public const RECEIVED_STATUSES = [self::VERIFIED_STATUS, 'Diterima'];

    public const DEPOSIT_STAGE = 'DP';

    public const SETTLEMENT_STAGE = 'Pelunasan';

    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    protected $fillable = [
        'id_pesanan',
        'metode_pembayaran',
        'tahap_pembayaran',
        'id_admin',
        'jumlah_pada_bukti',
        'tgl_unggah',
        'file_bukti_transfer',
        'status_verifikasi',
    ];

    protected $hidden = [
        'id_admin',
    ];

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }
}
