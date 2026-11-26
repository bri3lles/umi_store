<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien RajaOngkir (Komerce) v1.
 *  - GET  /destination/domestic-destination?search=...   cari kecamatan/kelurahan/kode pos
 *  - POST /calculate/domestic-cost                       hitung ongkir (form-urlencoded)
 *
 * Semua kegagalan yang perlu dibaca pembeli dilempar sebagai RuntimeException (pesan Indonesia).
 * Gangguan jaringan dilempar Laravel sebagai ConnectionException.
 */
class RajaOngkirService
{
    private function http(): PendingRequest
    {
        $key = (string) config('services.rajaongkir.api_key');

        if ($key === '') {
            throw new RuntimeException('API key RajaOngkir belum diisi (RAJAONGKIR_API_KEY di .env).');
        }

        return Http::withHeaders(['key' => $key])->acceptJson()->timeout(20);
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.rajaongkir.base_url'), '/') . $path;
    }

    /** Pastikan respons sukses. Komerce kadang membalas HTTP 200 dengan meta.code error. */
    private function ensureOk(Response $response): void
    {
        $code = (int) ($response->json('meta.code') ?? $response->status());

        if ($code >= 200 && $code < 300) {
            return;
        }

        if (in_array($code, [401, 403], true)) {
            throw new RuntimeException('Layanan ongkir menolak API key. Periksa RAJAONGKIR_API_KEY.');
        }

        throw new RuntimeException($response->json('meta.message') ?: 'Layanan ongkir sedang bermasalah.');
    }

    /** @return array<int, array{id:int,label:string}> */
    public function searchDestination(string $term, int $limit = 10): array
    {
        $response = $this->http()->get($this->url('/destination/domestic-destination'), [
            'search' => $term,
            'limit' => $limit,
            'offset' => 0,
        ]);

        if ((int) ($response->json('meta.code') ?? $response->status()) === 404) {
            return [];
        }

        $this->ensureOk($response);

        return collect($response->json('data') ?? [])
            ->filter(fn ($d) => isset($d['id']))
            ->map(fn ($d) => [
                'id' => (int) $d['id'],
                'label' => (string) ($d['label'] ?? collect([
                    $d['subdistrict_name'] ?? null, $d['district_name'] ?? null,
                    $d['city_name'] ?? null, $d['province_name'] ?? null, $d['zip_code'] ?? null,
                ])->filter()->implode(', ')),
            ])
            ->values()
            ->all();
    }

    /**
     * Ongkir termurah untuk item keranjang ke tujuan pembeli.
     *
     * @param  Collection<int, \App\Models\CartItem>  $items
     * @return array{cost:int,courier:string,service:string,etd:string,weight:int}
     */
    public function quoteForCart(?int $destinationId, Collection $items): array
    {
        if (! $destinationId) {
            throw new RuntimeException('Pilih kecamatan/kota pada alamat pengiriman terlebih dahulu.');
        }

        $origin = (string) config('services.rajaongkir.origin');
        if ($origin === '') {
            throw new RuntimeException('Asal pengiriman toko belum diatur (RAJAONGKIR_ORIGIN di .env).');
        }

        $fallback = max(1, (int) config('services.rajaongkir.default_weight', 300));
        $weight = (int) $items->sum(
            fn ($i) => ((int) ($i->product->weight ?: $fallback)) * (int) $i->quantity
        );

        return $this->quote((int) $origin, $destinationId, max(1, $weight));
    }

    /** @return array{cost:int,courier:string,service:string,etd:string,weight:int} */
    public function quote(int $origin, int $destination, int $weight): array
    {
        $response = $this->http()->asForm()->post($this->url('/calculate/domestic-cost'), [
            'origin' => $origin,
            'destination' => $destination,
            'weight' => $weight,
            'courier' => (string) config('services.rajaongkir.couriers', 'jne'),
        ]);

        $this->ensureOk($response);

        $best = collect($response->json('data') ?? [])
            ->filter(fn ($r) => is_numeric($r['cost'] ?? null) && (int) $r['cost'] > 0)
            ->sortBy(fn ($r) => (int) $r['cost'])
            ->first();

        if (! $best) {
            throw new RuntimeException('Tidak ada layanan pengiriman untuk tujuan ini. Coba pilih kecamatan lain.');
        }

        return [
            'cost' => (int) $best['cost'],
            'courier' => strtoupper((string) ($best['code'] ?? $best['name'] ?? '')),
            'service' => (string) ($best['service'] ?? ''),
            'etd' => $this->formatEtd($best['etd'] ?? null),
            'weight' => $weight,
        ];
    }

    private function formatEtd(mixed $etd): string
    {
        $etd = trim((string) $etd);

        if ($etd === '') {
            return '-';
        }

        $etd = trim(str_ireplace(['days', 'day', 'hari'], '', $etd));

        return $etd === '' ? '-' : $etd . ' hari';
    }
}
