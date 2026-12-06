@extends(session('user_type') === 'admin' ? 'layouts.app' : 'layouts.guru')

@section('page_title', 'Rekapitulasi Absensi')
@section('page_subtitle', 'Laporan presensi harian siswa terintegrasi QR Code & form manual guru.')

@section('header_actions')
    @if(session('user_type') === 'admin')
    {{-- Pop-up pengaturan jam operasional absensi sekolah (admin saja). --}}
    <button type="button" onclick="openSettingsModal()"
            class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 transition">
        <i class="fas fa-clock text-[11px]"></i> Jam Absen
    </button>
    @endif
    <a href="{{ route('absensi.rekap.export.excel', ['tanggal' => $selectedDate, 'id_kelas' => $selectedKelas, 'status' => $selectedStatus]) }}"
       class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 transition">
        <i class="fas fa-file-excel text-[11px]"></i> Export Excel
    </a>
    <a href="{{ route('absensi.rekap.export.pdf', ['tanggal' => $selectedDate, 'id_kelas' => $selectedKelas, 'status' => $selectedStatus]) }}"
       target="_blank"
       class="inline-flex items-center gap-2 px-4 h-10 rounded-xl text-[12px] font-bold text-white shadow-sm hover:opacity-90 transition bg-primary"
       >
        <i class="fas fa-file-pdf text-[11px]"></i> Export PDF
    </a>
@endsection

@section('content')
<div class="space-y-5">

    @if($isTerkunciRekap ?? false)
    {{-- Presensi tanggal+kelas ini sudah difinalisasi guru --}}
    <div class="bg-slate-900 text-white rounded-2xl px-5 py-3.5 flex items-center gap-3">
        <i class="fas fa-lock text-sm"></i>
        <p class="text-xs font-bold">
            Presensi untuk tanggal {{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d F Y') }} {{ $selectedKelas ? 'dan kelas terpilih' : '' }} telah dikunci guru — data tidak dapat diubah lagi.
        </p>
    </div>
    @endif

    <!-- 5 KPI Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        <!-- Card 1: Total Siswa -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="text-[11px] font-bold text-slate-500 uppercase">Total Siswa</div>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ $summary['total_siswa'] ?? 0 }}</div>
            <div class="text-[10px] text-slate-400 mt-1">Terdaftar di sistem</div>
        </div>

        <!-- Card 2: Hadir -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between border-l-4 border-l-emerald-500">
            <div class="text-[11px] font-bold text-emerald-700 uppercase">Hadir</div>
            <div class="text-2xl font-black text-emerald-600 mt-1">{{ $summary['hadir'] ?? 0 }}</div>
            <div class="text-[10px] text-emerald-600 font-semibold mt-1"><i class="fas fa-check-circle"></i> Presensi tercatat</div>
        </div>

        <!-- Card 3: Izin -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between border-l-4 border-l-sky-500">
            <div class="text-[11px] font-bold text-sky-700 uppercase">Izin</div>
            <div class="text-2xl font-black text-sky-600 mt-1">{{ $summary['izin'] ?? 0 }}</div>
            <div class="text-[10px] text-sky-600 font-semibold mt-1"><i class="fas fa-info-circle"></i> Keterangan izin</div>
        </div>

        <!-- Card 4: Sakit -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between border-l-4 border-l-amber-500">
            <div class="text-[11px] font-bold text-amber-700 uppercase">Sakit</div>
            <div class="text-2xl font-black text-amber-600 mt-1">{{ $summary['sakit'] ?? 0 }}</div>
            <div class="text-[10px] text-amber-600 font-semibold mt-1"><i class="fas fa-plus-circle"></i> Surat keterangan</div>
        </div>

        <!-- Card 5: Alpa -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between border-l-4 border-l-rose-500">
            <div class="text-[11px] font-bold text-rose-700 uppercase">Alpa</div>
            <div class="text-2xl font-black text-rose-600 mt-1">{{ $summary['alpa'] ?? 0 }}</div>
            <div class="text-[10px] text-rose-500 font-bold mt-1"><i class="fas fa-exclamation-triangle"></i> Tanpa keterangan</div>
        </div>
    </div>

    <!-- Filter Bar & Table Presensi -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
        <div class="p-4 border-b border-slate-200 flex justify-between items-center flex-wrap gap-4">
            <form action="{{ url()->current() }}" method="GET" class="flex gap-3 items-center flex-wrap w-full md:w-auto">
                <div class="flex items-center gap-2">
                    <label class="text-xs font-bold text-slate-600">Tanggal:</label>
                    <input type="date" name="tanggal" value="{{ $selectedDate }}" onchange="this.form.submit()"
                           class="px-3 py-1.5 text-xs border border-slate-300 rounded-lg bg-slate-50 font-semibold text-slate-700 focus:outline-none">
                </div>

                <div class="flex items-center gap-2">
                    <label class="text-xs font-bold text-slate-600">Kelas:</label>
                    <select name="id_kelas" onchange="this.form.submit()"
                            class="px-3 py-1.5 text-xs border border-slate-300 rounded-lg bg-slate-50 font-semibold text-slate-700 focus:outline-none">
                        <option value="">Semua Kelas</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id_kelas }}" {{ $selectedKelas == $k->id_kelas ? 'selected' : '' }}>{{ $k->paralel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <label class="text-xs font-bold text-slate-600">Status:</label>
                    <select name="status" onchange="this.form.submit()"
                            class="px-3 py-1.5 text-xs border border-slate-300 rounded-lg bg-slate-50 font-semibold text-slate-700 focus:outline-none">
                        <option value="">Semua Status</option>
                        <option value="Hadir" {{ $selectedStatus == 'Hadir' ? 'selected' : '' }}>Hadir</option>
                        <option value="Izin" {{ $selectedStatus == 'Izin' ? 'selected' : '' }}>Izin</option>
                        <option value="Sakit" {{ $selectedStatus == 'Sakit' ? 'selected' : '' }}>Sakit</option>
                        <option value="Alpa" {{ $selectedStatus == 'Alpa' ? 'selected' : '' }}>Alpa</option>
                    </select>
                </div>
            </form>
        </div>

        <!-- Table Presensi -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
                        <th class="p-3.5 pl-6">NO</th>
                        <th class="p-3.5">SISWA</th>
                        <th class="p-3.5">NISN</th>
                        <th class="p-3.5">KELAS</th>
                        <th class="p-3.5">STATUS</th>
                        <th class="p-3.5">JAM MASUK</th>
                        <th class="p-3.5">GURU PENCATAT</th>
                        <th class="p-3.5">METODE</th>
                        <th class="p-3.5 text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($siswaList as $i => $s)
                    @php
                        $status = $s->status ?? $s->status_kehadiran ?? 'Alpa';
                        $isHighAlpa = in_array($s->id_siswa, $alpaAlertSiswaIds ?? []);
                        $isTerlambat = $status === 'Hadir' && isset($s->keterangan) && str_contains((string) $s->keterangan, 'Terlambat');
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition {{ $isHighAlpa ? 'bg-rose-50/40' : '' }}">
                        <td class="p-3.5 pl-6 text-slate-400 font-semibold">{{ $siswaList->firstItem() + $i }}</td>
                        <td class="p-3.5">
                            <div class="font-bold text-slate-900 flex items-center gap-2">
                                <span>{{ $s->nama_siswa }}</span>
                                @if($isHighAlpa)
                                    <span class="bg-[#EF4444] text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full shadow-sm">
                                        <i class="fas fa-exclamation-triangle"></i> Alpa &gt; 2 Hari
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="p-3.5 font-mono text-slate-600">{{ $s->nisn }}</td>
                        <td class="p-3.5 font-medium text-slate-700">{{ $s->nama_kelas ?? $s->kelas->paralel ?? '-' }}</td>
                        <td class="p-3.5">
                            @if($isTerlambat)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800"><i class="fas fa-clock text-[10px]"></i> Terlambat</span>
                            @elseif($status == 'Hadir')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800"><i class="fas fa-check text-[10px]"></i> Hadir</span>
                            @elseif($status == 'Sakit')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-violet-100 text-violet-800"><i class="fas fa-plus-circle text-[10px]"></i> Sakit</span>
                            @elseif($status == 'Izin')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-100 text-sky-800"><i class="fas fa-info-circle text-[10px]"></i> Izin</span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800"><i class="fas fa-times text-[10px]"></i> Alpa</span>
                            @endif
                        </td>
                        <td class="p-3.5 text-slate-600">
                            @if($s->waktu_absen)
                                {{ \Carbon\Carbon::parse($s->waktu_absen)->format('H:i:s') }} WIB
                            @else
                                <span class="text-slate-400 italic">-</span>
                            @endif
                        </td>
                        <td class="p-3.5 font-medium text-slate-700">
                            {{ $s->nama_guru_pencatat ?? $s->guru->nama_guru ?? 'Sistem / Guru Piket' }}
                        </td>
                        <td class="p-3.5">
                            @if(($s->metode ?? '') == 'scan_qr')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-50 text-emerald-700 font-bold rounded text-[10px]">
                                    <i class="fas fa-qrcode"></i> scan_qr
                                </span>
                            @elseif(($s->metode ?? '') == 'manual_guru' || ($s->metode ?? '') == 'manual')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-blue-50 text-blue-700 font-bold rounded text-[10px]">
                                    <i class="fas fa-user-edit"></i> manual
                                </span>
                            @else
                                <span class="text-slate-400 text-[10px]">-</span>
                            @endif
                        </td>
                        <td class="p-3.5 text-center">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button"
                                        onclick="openDetailModal({{ json_encode([
                                            'nama' => $s->nama_siswa,
                                            'nisn' => $s->nisn,
                                            'kelas' => $s->nama_kelas ?? '-',
                                            'status' => $isTerlambat ? 'Terlambat' : $status,
                                            'jam' => $s->waktu_absen ? \Carbon\Carbon::parse($s->waktu_absen)->format('H:i:s') . ' WIB' : '-',
                                            'guru' => $s->nama_guru_pencatat ?? 'Sistem / Guru Piket',
                                            'metode' => $s->metode ?? '-'
                                        ]) }})"
                                        class="px-2.5 py-1 text-xs border border-slate-200 rounded-lg hover:bg-slate-100 font-semibold text-slate-700 transition">
                                    <i class="fas fa-eye mr-1"></i> Detail
                                </button>
                                @if(!($isTerkunciRekap ?? false))
                                {{-- Hadir tidak bisa dipilih manual — hanya lewat scan QR / input kode --}}
                                <button type="button" data-edit-siswa="{{ json_encode(["id" => $s->id_siswa, "nama" => $s->nama_siswa, "status" => $status, "keterangan" => $s->keterangan]) }}"
                                        onclick="openEditRekapModal(JSON.parse(this.dataset.editSiswa))"
                                        class="px-2.5 py-1 text-xs border border-sky-200 bg-sky-50 text-primary rounded-lg hover:bg-sky-100 font-semibold transition">
                                    <i class="fas fa-pen mr-1"></i> Ubah
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="p-2"><x-empty-state icon="fa-inbox" title="Tidak ada data absensi ditemukan." /></td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200 flex justify-between items-center text-xs text-slate-500">
            <div>Menampilkan {{ $siswaList->firstItem() ?? 0 }} - {{ $siswaList->lastItem() ?? 0 }} dari {{ $siswaList->total() }} record</div>
            <div>{{ $siswaList->links() }}</div>
        </div>
    </div>
</div>

<!-- Modal Detail Absensi -->
<div id="detailModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200">
        <div class="flex justify-between items-center mb-4 pb-2 border-b border-slate-100">
            <h3 class="font-extrabold text-sm text-slate-900 flex items-center gap-2">
                <i class="fas fa-id-card text-blue-600"></i> Detail Absensi Siswa
            </h3>
            <button type="button" onclick="closeDetailModal()" class="text-slate-400 hover:text-slate-600"><i class="fas fa-times"></i></button>
        </div>
        <div class="space-y-3 text-xs">
            <div class="bg-slate-50 p-3 rounded-lg border border-slate-100 space-y-1">
                <div class="font-black text-sm text-slate-900" id="detailNama"></div>
                <div class="text-slate-500">NISN: <span id="detailNisn" class="font-mono text-slate-700"></span></div>
                <div class="text-slate-500">Kelas: <span id="detailKelas" class="font-bold text-slate-700"></span></div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                    <span class="text-slate-400 font-semibold block text-[10px]">STATUS KEHADIRAN</span>
                    <span id="detailStatus" class="font-bold text-slate-900 mt-0.5 block"></span>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                    <span class="text-slate-400 font-semibold block text-[10px]">JAM MASUK</span>
                    <span id="detailJam" class="font-bold text-slate-900 mt-0.5 block"></span>
                </div>
            </div>

            <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                <span class="text-slate-400 font-semibold block text-[10px]">GURU PENCATAT / PETUGAS</span>
                <span id="detailGuru" class="font-bold text-slate-900 mt-0.5 block"></span>
            </div>

            <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                <span class="text-slate-400 font-semibold block text-[10px]">METODE ABSENSI</span>
                <span id="detailMetode" class="font-bold text-slate-900 mt-0.5 block"></span>
            </div>

            <div class="flex justify-end pt-2">
                <button type="button" onclick="closeDetailModal()" class="px-4 py-2 bg-slate-800 text-white rounded-lg font-bold hover:bg-slate-900">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function openDetailModal(data) {
    document.getElementById('detailNama').innerText = data.nama;
    document.getElementById('detailNisn').innerText = data.nisn;
    document.getElementById('detailKelas').innerText = data.kelas;
    document.getElementById('detailStatus').innerText = data.status;
    document.getElementById('detailJam').innerText = data.jam;
    document.getElementById('detailGuru').innerText = data.guru;
    document.getElementById('detailMetode').innerText = data.metode;

    const modal = document.getElementById('detailModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeDetailModal() {
    const modal = document.getElementById('detailModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

<!-- Modal Ubah Presensi (menggantikan halaman Presensi Siswa lama) -->
<div id="editRekapModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200">
        <div class="flex justify-between items-center mb-4 pb-2 border-b border-slate-100">
            <h3 class="font-extrabold text-sm text-slate-900">Ubah Presensi: <span id="editNama" class="text-primary"></span></h3>
            <button type="button" onclick="closeEditRekapModal()" class="text-slate-400 hover:text-slate-600"><i class="fas fa-times"></i></button>
        </div>
        <div class="space-y-4 text-xs">
            <div>
                <label class="block font-bold text-slate-700 mb-1">Status Kehadiran</label>
                {{-- Hadir tidak tersedia: kehadiran hanya dicatat lewat scan QR / input kode --}}
                <select id="editStatus" onchange="sinkronKeteranganRekap()" class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-white font-semibold">
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                    <option value="Alpa">Alpa</option>
                </select>
                <p class="text-[10px] text-slate-400 mt-0.5">Hadir hanya dicatat otomatis lewat scan QR atau input kode QR.</p>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Keterangan <span id="editKetWajib" class="text-rose-500">*</span></label>
                <input type="text" id="editKeterangan" maxlength="255" placeholder="Contoh: Acara keluarga..."
                       class="w-full px-3 py-2 border border-slate-200 rounded-lg focus:outline-none focus:border-primary">
                <p id="editKetHint" class="text-[10px] text-slate-400 mt-0.5">Wajib diisi untuk status Izin atau Sakit. Maksimal 255 karakter.</p>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Upload Berkas/Surat (Opsional)</label>
                <input type="file" id="editBerkas" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                       class="w-full px-3 py-1.5 border border-slate-200 rounded-lg bg-slate-50 text-[11px]">
                <p class="text-[10px] text-slate-400 mt-0.5">Format: PDF, JPG, PNG (Maks. 5MB)</p>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditRekapModal()" class="px-4 py-2 border border-slate-200 rounded-lg font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                <button type="button" id="btnSimpanEditRekap" onclick="simpanEditRekap()" class="px-4 py-2 bg-primary text-white rounded-lg font-bold hover:bg-primary-hover">Simpan Presensi</button>
            </div>
        </div>
    </div>
</div>

<script>
const ENDPOINT_UPDATE_STATUS = @json(route('guru.absen.update_status'));
const KET_PLACEHOLDER_REKAP = {
    Izin: 'Contoh: Acara keluarga, keperluan keluar sekolah...',
    Sakit: 'Contoh: Demam, surat dokter terlampir...',
    Alpa: 'Contoh: Tidak hadir tanpa kabar (opsional)...'
};
let editRekapTanggal = '{{ $selectedDate }}';
let editRekapIdSiswa = null;

function openEditRekapModal(data) {
    editRekapIdSiswa = data.id;
    document.getElementById('editNama').innerText = data.nama;
    editRekapTanggal = '{{ $selectedDate }}';
    // Siswa berstatus Hadir tidak diubah lewat sini; default pilihan Izin.
    document.getElementById('editStatus').value = data.status === 'Hadir' || data.status === 'Terlambat' ? 'Izin' : data.status;
    document.getElementById('editKeterangan').value = data.keterangan && data.keterangan !== 'Belum Pindai' ? data.keterangan : '';
    sinkronKeteranganRekap();
    const modal = document.getElementById('editRekapModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function sinkronKeteranganRekap() {
    const st = document.getElementById('editStatus').value;
    const input = document.getElementById('editKeterangan');
    input.placeholder = KET_PLACEHOLDER_REKAP[st] || '';
    const wajib = st === 'Izin' || st === 'Sakit';
    document.getElementById('editKetWajib').classList.toggle('hidden', !wajib);
    document.getElementById('editKetHint').textContent = wajib
        ? 'Wajib diisi untuk status ' + st + '. Maksimal 255 karakter.'
        : 'Opsional untuk status Alpa. Maksimal 255 karakter.';
}

function closeEditRekapModal() {
    const modal = document.getElementById('editRekapModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

async function simpanEditRekap() {
    const status = document.getElementById('editStatus').value;
    const ket = document.getElementById('editKeterangan').value.trim();

    if ((status === 'Izin' || status === 'Sakit') && !ket) {
        alert('Keterangan wajib diisi untuk status ' + status + '. Jelaskan alasan ' + (status === 'Izin' ? 'izin' : 'sakit') + ' siswa.');
        document.getElementById('editKeterangan').focus();
        return;
    }

    const fd = new FormData();
    fd.append('id_siswa', editRekapIdSiswa);
    fd.append('status', status);
    fd.append('tanggal', editRekapTanggal);
    fd.append('keterangan', ket);
    const berkas = document.getElementById('editBerkas').files[0];
    if (berkas) fd.append('berkas_surat', berkas);

    const btn = document.getElementById('btnSimpanEditRekap');
    btn.disabled = true;
    try {
        const res = await fetch(ENDPOINT_UPDATE_STATUS, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: fd
        });
        const data = await res.json();
        if (data.status === 'ok') {
            closeEditRekapModal();
            location.reload();
        } else {
            alert(data.message || 'Gagal memperbarui status presensi.');
        }
    } catch (e) {
        alert('Gagal terhubung ke server.');
    } finally {
        btn.disabled = false;
    }
}
</script>

@if(session('user_type') === 'admin')
{{-- Modal pengaturan jam absen — dipindah ke sini setelah halaman /admin/qr-absensi dihapus. --}}
@include('absensi._settings_modal')
@endif
@endsection
