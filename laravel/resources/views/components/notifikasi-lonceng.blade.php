@props([
    'varian' => 'header',
    'linkSemua' => null,
])

<div class="{{ $varian === 'sidebar' ? 'relative w-full' : 'relative' }}" data-notifikasi-lonceng
     data-notifikasi-varian="{{ $varian }}"
     data-daftar-url="{{ route('notifikasi.index') }}"
     data-jumlah-url="{{ route('notifikasi.jumlah') }}"
     data-baca-url="{{ route('notifikasi.baca', ['id' => '__id__']) }}"
     data-baca-semua-url="{{ route('notifikasi.baca_semua') }}">
    <button type="button" data-notifikasi-pemicu aria-expanded="false" aria-controls="panel-notifikasi"
            aria-haspopup="true" aria-label="Buka notifikasi"
            class="{{ $varian === 'sidebar' ? 'nav-item flex w-full items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] '.(request()->routeIs('siswa.notifikasi_pr.*') ? 'nav-item-active' : 'text-slate-600 hover:bg-slate-50').' text-left' : 'relative w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 flex items-center justify-center text-slate-600 text-sm transition shrink-0' }}">
        <i class="far fa-bell text-sm" aria-hidden="true"></i>
        @if($varian === 'sidebar')
            <span class="flex-1 text-left">Notifikasi PR</span>
            <span data-notifikasi-badge hidden class="min-w-[18px] h-[18px] px-1 rounded-full bg-amber-400 text-slate-900 text-[10px] font-extrabold items-center justify-center"></span>
        @else
            <span data-notifikasi-badge hidden class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-extrabold ring-2 ring-white items-center justify-center"></span>
        @endif
    </button>

    <section id="panel-notifikasi" data-notifikasi-panel hidden role="region" aria-label="Daftar notifikasi"
             class="absolute {{ $varian === 'sidebar' ? '' : 'right-0 top-full mt-3' }} w-[min(22rem,calc(100vw-2rem))] bg-white border border-slate-200 rounded-2xl shadow-xl z-[60] overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-4 py-3 bg-primary text-white">
            <div>
                <h2 class="text-sm font-extrabold text-white">Notifikasi</h2>
                <p class="text-xs text-white/75"><span data-notifikasi-ringkasan>Memuat...</span></p>
            </div>
            <button type="button" data-notifikasi-baca-semua class="text-xs font-bold text-white/90 hover:text-white hover:underline disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                Tandai semua dibaca
            </button>
        </div>
        <div data-notifikasi-daftar class="max-h-[min(24rem,65vh)] overflow-y-auto" aria-live="polite" aria-busy="true">
            <p data-notifikasi-status class="px-4 py-8 text-center text-sm text-slate-500">Memuat notifikasi...</p>
        </div>
        @if($linkSemua)
            <a href="{{ $linkSemua }}" class="block px-4 py-3 text-center text-xs font-bold text-primary border-t border-slate-100 hover:bg-slate-50">
                Lihat semua notifikasi PR
            </a>
        @endif
    </section>
</div>
