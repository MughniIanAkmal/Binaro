<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Bab;
use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Models\Materi;
use App\Models\SubBab;

class JelajahMateriController extends Controller
{
    private function authenticatedGuru(): Guru
    {
        return Guru::findOrFail(session('user_id'));
    }

    private function abortIfCannotTeachMapel(?int $idMapel): void
    {
        if (! $this->authenticatedGuru()->canTeachMapel($idMapel)) {
            abort(403, 'Anda tidak memiliki akses ke mata pelajaran ini.');
        }
    }

    public function mapelGrid()
    {
        $taughtIds = $this->authenticatedGuru()->taughtMapelIds();
        $mapels = $taughtIds->isNotEmpty()
            ? MataPelajaran::whereIn('id_mapel', $taughtIds)->withCount(['bab'])->orderBy('nama_mapel')->get()
            : collect();

        return view('guru.mapel.index', compact('mapels'));
    }

    public function babList($idMapel)
    {
        $this->abortIfCannotTeachMapel((int) $idMapel);
        $mapel = MataPelajaran::with(['bab.subBab.materi'])->findOrFail($idMapel);

        return view('guru.bab.index', compact('mapel'));
    }

    public function subBabList($idBab)
    {
        $bab = Bab::with(['mataPelajaran', 'subBab.materi.quiz'])->findOrFail($idBab);
        $this->abortIfCannotTeachMapel((int) $bab->id_mapel);

        return view('guru.sub_bab.index', compact('bab'));
    }

    public function materiList($idSubBab)
    {
        $subBab = SubBab::with(['bab.mataPelajaran', 'materi.quiz'])->findOrFail($idSubBab);
        $this->abortIfCannotTeachMapel((int) $subBab->bab?->id_mapel);

        return view('guru.materi.sub_bab_view', compact('subBab'));
    }

    public function getBabsByMapel($idMapel)
    {
        $this->abortIfCannotTeachMapel((int) $idMapel);
        $babs = Bab::where('id_mapel', $idMapel)->get(['id_bab', 'nama_bab']);

        return response()->json($babs);
    }

    public function getSubBabsByBab($idBab)
    {
        $bab = Bab::findOrFail($idBab);
        $this->abortIfCannotTeachMapel((int) $bab->id_mapel);
        $subBabs = SubBab::where('id_bab', $idBab)->get(['id_sub_bab', 'nama_sub_bab']);

        return response()->json($subBabs);
    }

    public function getMaterisBySubBab($idSubBab)
    {
        $subBab = SubBab::with('bab')->findOrFail($idSubBab);
        $this->abortIfCannotTeachMapel((int) $subBab->bab?->id_mapel);
        $materis = Materi::where('id_sub_bab', $idSubBab)->get(['id_materi', 'judul_materi', 'tipe_materi']);

        return response()->json($materis);
    }

    public function getMateriDetail($idMateri)
    {
        $materi = Materi::with(['subBab.bab.mataPelajaran', 'quiz'])->findOrFail($idMateri);
        $this->abortIfCannotTeachMapel((int) $materi->subBab?->bab?->id_mapel);

        return response()->json($materi);
    }
}
