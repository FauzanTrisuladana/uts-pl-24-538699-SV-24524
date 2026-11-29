<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class PengajuanDana extends Model
{
    protected $table = 'pengajuan_dana';

    protected $fillable = [
        'kode_pengajuan',
        'akun_id',
        'penanggung_jawab_id',
        'penginput_id',
        'judul_kegiatan',
        'jumlah_diajukan',
        'tanggal_pencairan',
        'status',
        'catatan',
    ];

    protected $casts = [
        'jumlah_diajukan' => 'integer',
        'tanggal_pencairan' => 'date:Y-m-d',
    ];

    public function setTanggalPencairanAttribute($value): void
    {
        $this->attributes['tanggal_pencairan'] = $value ? Carbon::parse($value)->format('Y-m-d') : null;
    }

    public function akun()
    {
        return $this->belongsTo(Akun::class, 'akun_id')->withTrashed();
    }

    public function penanggungJawab()
    {
        return $this->belongsTo(PenanggungJawab::class, 'penanggung_jawab_id')->withTrashed();
    }

    public function penginput()
    {
        return $this->belongsTo(User::class, 'penginput_id')->withTrashed();
    }
}
