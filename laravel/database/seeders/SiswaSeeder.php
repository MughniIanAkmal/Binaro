<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Database\Seeder;

class SiswaSeeder extends Seeder
{
    public function run(): void
    {
        $kelas4A = Kelas::firstOrCreate(['paralel' => 'Kelas 4A']);
        $kelas5A = Kelas::firstOrCreate(['paralel' => 'Kelas 5A']);
        $kelas4B = Kelas::firstOrCreate(['paralel' => 'Kelas 4B']);
        $kelas4AId = (int) $kelas4A->getKey();
        $kelas5AId = (int) $kelas5A->getKey();
        $kelas4BId = (int) $kelas4B->getKey();
        $siswas = [
            [
                'id_kelas' => $kelas4AId,
                'nisn' => '0012345601',
                'nama_siswa' => 'Aditya Pratama',
                'nomor_hp' => '08111111111',
                'email' => 'aditya123@gmail.com',
                'alamat' => null,
                'jenis_kelamin' => 'L',
                'username' => 'ADIT',
                'password' => 'siswa1234',
            ],
            [
                'id_kelas' => $kelas4AId,
                'nisn' => '0012345602',
                'nama_siswa' => 'Bella Safitri',
                'nomor_hp' => '08111111112',
                'email' => null,
                'alamat' => null,
                'jenis_kelamin' => 'P',
                'username' => null,
                'password' => '$2y$12$2u4GwxrHc2aGiPSX.6SQQ./YWEWIE8/lWNJmj7h6FBP6yODKOnxmm',
            ],
            [
                'id_kelas' => $kelas4AId,
                'nisn' => '0012345603',
                'nama_siswa' => 'Candra Wijaya',
                'nomor_hp' => '08111111113',
                'email' => null,
                'alamat' => null,
                'jenis_kelamin' => 'L',
                'username' => null,
                'password' => '$2y$12$bYLvx6rLyTNJ1IZaE7IupuHch./40YsS0hWxEWyWv9GBSyjQjZf66',
            ],
            [
                'id_kelas' => $kelas5AId,
                'nisn' => '0012345604',
                'nama_siswa' => 'Dina Mariana',
                'nomor_hp' => '08111111114',
                'email' => null,
                'alamat' => null,
                'jenis_kelamin' => 'P',
                'username' => null,
                'password' => '$2y$12$XDTo3in9iOQd4MVy7x0rFOzzSZNc0aGDyY78Zm6qH62DqHKfjtkc.',
            ],
            [
                'id_kelas' => $kelas5AId,
                'nisn' => '0012345605',
                'nama_siswa' => 'Eko Prasetyo',
                'nomor_hp' => '08111111115',
                'email' => null,
                'alamat' => null,
                'jenis_kelamin' => 'L',
                'username' => null,
                'password' => '$2y$12$ZHnL514lQ0cJZ0q71rfEvOBADEYoQfiwqpKgiTm9jbT78xEPgJJXK',
            ],
            [
                'id_kelas' => $kelas4BId,
                'nisn' => '0012345678',
                'nama_siswa' => 'Budi Santoso',
                'nomor_hp' => '089876543210',
                'email' => 'budi.santoso@siswa.kalitapen01.sch.id',
                'alamat' => 'Jl. Merdeka No. 45',
                'jenis_kelamin' => 'L',
                'username' => 'budisiswa',
                'password' => 'siswa123',
            ],
        ];

        foreach ($siswas as $data) {
            Siswa::updateOrCreate(
                ['nisn' => $data['nisn']],
                $data
            );
        }
    }
}
