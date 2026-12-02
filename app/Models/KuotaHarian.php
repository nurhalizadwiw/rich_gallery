<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KuotaHarian extends Model
{
    use HasFactory;

    public const DEFAULT_MAX_KUOTA = 12;

    protected $table = 'kuota_harian';

    protected $primaryKey = 'tanggal';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'tanggal',
        'max_kuota',
        'kuota_terpakai',
        'status_kuota',
    ];
}
