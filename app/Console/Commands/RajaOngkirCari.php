<?php

namespace App\Console\Commands;

use App\Services\RajaOngkirService;
use Illuminate\Console\Command;
use Throwable;

class RajaOngkirCari extends Command
{
    protected $signature = 'rajaongkir:cari {kata : Kecamatan/kelurahan/kode pos, mis. Bululawang}';
    protected $description = 'Cari ID tujuan RajaOngkir (untuk diisi ke RAJAONGKIR_ORIGIN di .env)';

    public function handle(RajaOngkirService $ro): int
    {
        try {
            $rows = $ro->searchDestination($this->argument('kata'), 20);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (! $rows) {
            $this->warn('Tidak ada hasil.');

            return self::SUCCESS;
        }

        $this->table(['ID', 'Lokasi'], array_map(fn ($r) => [$r['id'], $r['label']], $rows));
        $this->line('Isi RAJAONGKIR_ORIGIN dengan ID lokasi toko, lalu jalankan: php artisan config:clear');

        return self::SUCCESS;
    }
}
