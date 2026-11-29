<?php

namespace App\Http\Controllers;

use App\Services\NotifikasiService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

class NotifikasiController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    public function index(Request $request): JsonResponse
    {
        $penerima = $this->penerimaAktif($request);
        $notifikasis = $penerima->notifications()->latest()->limit(20)->get();

        return response()->json([
            'jumlah_belum_dibaca' => $penerima->unreadNotifications()->count(),
            'notifikasi' => $notifikasis->map(fn (DatabaseNotification $notifikasi) => [
                'id' => $notifikasi->id,
                'judul' => $notifikasi->data['judul'] ?? 'Notifikasi',
                'pesan' => $notifikasi->data['pesan'] ?? '',
                'jenis' => $notifikasi->data['jenis'] ?? 'umum',
                'url' => $this->urlAplikasi($request, $notifikasi->data['url'] ?? null),
                'dibaca' => $notifikasi->read(),
                'dibuat_pada' => $notifikasi->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function jumlah(Request $request): JsonResponse
    {
        return response()->json([
            'jumlah_belum_dibaca' => $this->penerimaAktif($request)->unreadNotifications()->count(),
        ]);
    }

    public function tandaiBaca(Request $request, string $id): JsonResponse
    {
        $notifikasi = $this->penerimaAktif($request)->notifications()->findOrFail($id);
        $notifikasi->markAsRead();

        return response()->json(['berhasil' => true]);
    }

    public function tandaiSemuaBaca(Request $request): JsonResponse
    {
        $this->penerimaAktif($request)->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['berhasil' => true, 'jumlah_belum_dibaca' => 0]);
    }

    private function penerimaAktif(Request $request): Model
    {
        $penerima = $this->notifikasiService->penerima(
            (string) $request->session()->get('user_type'),
            (int) $request->session()->get('user_id'),
        );

        abort_unless($penerima, 404);

        return $penerima;
    }

    private function urlAplikasi(Request $request, ?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $bagian = parse_url($url);
        if ($bagian === false || str_contains($url, '\\') || preg_match('/[\x00-\x1F]/', $url)) {
            return null;
        }

        if (! isset($bagian['host'])) {
            return Str::startsWith($url, '/') && ! Str::startsWith($url, '//') ? $url : null;
        }

        $skema = strtolower($bagian['scheme'] ?? $request->getScheme());
        $portUrl = $bagian['port'] ?? ($skema === 'https' ? 443 : 80);

        if (
            isset($bagian['user'])
            || isset($bagian['pass'])
            || ! hash_equals(strtolower($request->getHost()), strtolower($bagian['host']))
            || $skema !== strtolower($request->getScheme())
            || $portUrl !== $request->getPort()
        ) {
            return null;
        }

        return $url;
    }
}
