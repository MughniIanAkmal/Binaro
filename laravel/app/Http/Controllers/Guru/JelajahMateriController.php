<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Bab;
use App\Models\MataPelajaran;
use App\Models\Materi;
use App\Models\SubBab;

class JelajahMateriController extends Controller
{
    public function mapelGrid()
    {
        $mapels = MataPelajaran::withCount(['bab'])->get();

        return view('guru.mapel.index', compact('mapels'));
    }

    public function babList($idMapel)
    {
        $mapel = MataPelajaran::with(['bab.subBab.materi'])->findOrFail($idMapel);

        return view('guru.bab.index', compact('mapel'));
    }

    public function subBabList($idBab)
    {
        $bab = Bab::with(['mataPelajaran', 'subBab.materi.quiz'])->findOrFail($idBab);

        return view('guru.sub_bab.index', compact('bab'));
    }

    public function materiList($idSubBab)
    {
        $subBab = SubBab::with(['bab.mataPelajaran', 'materi.quiz'])->findOrFail($idSubBab);

        return view('guru.materi.sub_bab_view', compact('subBab'));
    }

    public function getBabsByMapel($idMapel)
    {
        $babs = Bab::where('id_mapel', $idMapel)->get(['id_bab', 'nama_bab']);

        return response()->json($babs);
    }

    public function getSubBabsByBab($idBab)
    {
        $subBabs = SubBab::where('id_bab', $idBab)->get(['id_sub_bab', 'nama_sub_bab']);

        return response()->json($subBabs);
    }

    public function getMaterisBySubBab($idSubBab)
    {
        $materis = Materi::where('id_sub_bab', $idSubBab)->get(['id_materi', 'judul_materi', 'tipe_materi']);

        return response()->json($materis);
    }

    public function getMateriDetail($idMateri)
    {
        $materi = Materi::with(['subBab.bab.mataPelajaran', 'quiz'])->findOrFail($idMateri);

        return response()->json($materi);
    }
}
