<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JawabanQuiz extends Model
{
    protected $table = 'jawaban_quiz';

    protected $primaryKey = 'id_jawaban';

    protected $guarded = ['id_jawaban'];

    protected $casts = [
        'nilai_diperoleh' => 'decimal:2',
        'dinilai_pada' => 'datetime',
    ];

    public function hasil()
    {
        return $this->belongsTo(HasilKuisSiswa::class, 'id_hasil', 'id_hasil');
    }

    public function soal()
    {
        return $this->belongsTo(SoalQuiz::class, 'id_soal', 'id_soal');
    }

    public function penilai()
    {
        return $this->belongsTo(Guru::class, 'dinilai_oleh', 'id_guru');
    }
}
