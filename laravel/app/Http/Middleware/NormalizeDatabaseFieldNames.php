<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeDatabaseFieldNames
{
    private const LEGACY_TO_CANONICAL = [
        'id_rooms' => 'id_kelas',
        'nm_siswa' => 'nama_siswa',
        'no_hp' => 'nomor_hp',
        'pararel' => 'paralel',
        'tgl_tenggat' => 'tanggal_tenggat',
        'time_slot_id' => 'id_slot_waktu',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $input = $request->isJson() ? $request->json() : $request->request;
        $input->replace($this->renameKeys($input->all(), self::LEGACY_TO_CANONICAL));
        $request->query->replace(
            $this->renameKeys($request->query->all(), self::LEGACY_TO_CANONICAL)
        );

        $response = $next($request);

        if ($request->is('api/*') && $response instanceof JsonResponse) {
            $response->setData($this->renameKeys(
                $response->getData(true),
                array_flip(self::LEGACY_TO_CANONICAL)
            ));
        }

        return $response;
    }

    private function renameKeys($data, array $map)
    {
        if (! is_array($data)) {
            return $data;
        }

        $renamed = [];

        foreach ($data as $key => $value) {
            $newKey = $map[$key] ?? $key;
            if ($newKey !== $key && array_key_exists($newKey, $data)) {
                continue;
            }

            $renamed[$newKey] = is_array($value)
                ? $this->renameKeys($value, $map)
                : $value;
        }

        return $renamed;
    }
}
