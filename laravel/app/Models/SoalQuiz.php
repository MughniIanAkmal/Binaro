<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SoalQuiz extends Model
{
    protected $table = 'soal_quiz';

    protected $primaryKey = 'id_soal';

    protected $guarded = ['id_soal'];

    protected $casts = [
        'bobot_nilai' => 'integer',
        'urutan' => 'integer',
    ];

    public function quiz()
    {
        return $this->belongsTo(Quiz::class, 'id_quiz', 'id_quiz');
    }

    public function jawabanSiswa()
    {
        return $this->hasMany(JawabanQuiz::class, 'id_soal', 'id_soal');
    }
}
