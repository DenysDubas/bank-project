<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Bank;
use App\Models\Branch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BranchService
{
    public function __construct(private readonly string $baseUrl)
    {
    }

    /** Sync all banks' branches from finance.ua */
    public function syncAll(): void
    {
        Bank::active()->each(fn(Bank $bank) => $this->syncBank($bank));
    }

    public function syncBank(Bank $bank): void
    {
        try {
            $response = Http::timeout(30)->get(
                "{$this->baseUrl}/api/organization/v1/branches",
                ['slug' => $bank->slug, 'locale' => 'uk']
            );

            if (!$response->successful()) {
                Log::warning("Branch fetch failed for {$bank->slug}", ['status' => $response->status()]);
                return;
            }

            $payload = $response->json() ?? [];
            $items = $payload['data'] ?? $payload;

            if (empty($items)) {
                return;
            }

            // finance.ua payload is grouped by city: [{ name, slug, data: [{lat,lng,address,branch_name,phone,...}] }]
            $branch_data = collect($items)
                ->flatMap(function ($group) use ($bank) {
                    if (!is_array($group)) {
                        return [];
                    }

                    $city = $group['name'] ?? null;
                    $rows = $group['data'] ?? [];
                    if (!is_array($rows)) {
                        return [];
                    }

                    return collect($rows)->map(function ($item) use ($bank, $city) {
                        if (!is_array($item) || !isset($item['lat'], $item['lng'])) {
                            return null;
                        }

                        return [
                            'bank_id'       => $bank->id,
                            'name'          => (string) ($item['branch_name'] ?? $item['name'] ?? $bank->name),
                            'address'       => (string) ($item['address'] ?? ''),
                            'city'          => is_string($city) ? $city : ($item['city'] ?? null),
                            'latitude'      => (float) $item['lat'],
                            'longitude'     => (float) $item['lng'],
                            'phone'         => $item['phone'] ?? null,
                            'working_hours' => $item['workTime'] ?? $item['work_time'] ?? null,
                            'is_active'     => true,
                            'created_at'    => now(),
                            'updated_at'    => now(),
                        ];
                    })->filter()->values();
                })
                ->values()
                ->toArray();

            if (!empty($branch_data)) {
                Branch::where('bank_id', $bank->id)->delete();
                Branch::insert($branch_data);
            }
        } catch (\Throwable $e) {
            Log::error("Branch sync failed for {$bank->slug}: {$e->getMessage()}");
        }
    }

    /**
     * Find nearest branches using Haversine formula.
     * Returns branches ordered by distance with a `distance` attribute in km.
     */
    public function findNearest(
        float $lat,
        float $lng,
        float $radiusKm = 5,
        ?int $bankId = null
    ) {
        // SQLite (default) doesn't have trig functions; fallback to PHP distance.
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $deltaLat = $radiusKm / 111.0;
            $deltaLng = $radiusKm / max(1e-6, (111.0 * cos(deg2rad($lat))));

            $query = Branch::query()
                ->with('bank')
                ->whereBetween('latitude', [$lat - $deltaLat, $lat + $deltaLat])
                ->whereBetween('longitude', [$lng - $deltaLng, $lng + $deltaLng]);

            if ($bankId) {
                $query->where('bank_id', $bankId);
            }

            $candidates = $query->limit(2000)->get();

            $withDistance = $candidates->map(function (Branch $b) use ($lat, $lng) {
                $b->distance = $this->haversineKm($lat, $lng, (float) $b->latitude, (float) $b->longitude);
                return $b;
            })->filter(fn(Branch $b) => $b->distance <= $radiusKm)
              ->sortBy('distance')
              ->values()
              ->take(50);

            return $withDistance;
        }

        $query = Branch::nearby($lat, $lng, $radiusKm)->with('bank');
        if ($bankId) {
            $query->where('bank_id', $bankId);
        }
        return $query->limit(50)->get();
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371.0 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
