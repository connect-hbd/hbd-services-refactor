<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class LocationService
{
    private function getLocations(): array
    {
        return Cache::rememberForever('bangladesh_locations', function () {
            $path = resource_path('data/bangladesh-locations.json');

            if (!File::exists($path)) {
                return ['data' => []];
            }

            return json_decode(File::get($path), true) ?? ['data' => []];
        });
    }

    public function getDivisions(): array
    {
        return $this->getLocations()['data'] ?? [];
    }

    public function getDistricts(string $divisionId): array
    {
        $division = collect($this->getDivisions())
            ->firstWhere('id', $divisionId);

        return $division['district'] ?? [];
    }

    public function getUpazilas(string $districtId): array
    {
        foreach ($this->getDivisions() as $division) {
            $district = collect($division['district'])
                ->firstWhere('id', $districtId);

            if ($district) {
                return $district['upazila'] ?? [];
            }
        }

        return [];
    }

    public function getAllDistricts(): array
    {
        return collect($this->getDivisions())
            ->flatMap(fn($division) => $division['district'] ?? [])
            ->map(fn($district) => [
                'id' => $district['id'],
                'name' => $district['name']['en'],
            ])
            ->values()
            ->toArray();
    }
}
