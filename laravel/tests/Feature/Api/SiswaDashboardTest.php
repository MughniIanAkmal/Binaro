<?php

namespace Tests\Feature\Api;

use App\Models\Siswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SiswaDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_dapat_dimuat_oleh_siswa_terautentikasi(): void
    {
        $siswa = Siswa::create([
            'nisn' => '111222333',
            'nama_siswa' => 'Siswa Uji',
            'password' => 'rahasia123',
        ]);
        Sanctum::actingAs($siswa);

        $this->getJson('/api/siswa/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.siswa.id_siswa', $siswa->id_siswa);
    }
}
