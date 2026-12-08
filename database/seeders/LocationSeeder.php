<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Models\Location;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            'Kathmandu' => ['Thamel', 'New Baneshwor', 'Lazimpat', 'Koteshwor', 'Balaju', 'Kalanki', 'Boudha', 'Maharajgunj', 'Ratnapark', 'Swayambhu'],
            'Lalitpur' => ['Patan Durbar Square', 'Jawalakhel', 'Kupondole', 'Pulchowk', 'Satdobato', 'Imadol'],
            'Bhaktapur' => ['Bhaktapur Durbar Square', 'Suryabinayak', 'Thimi'],
            'Pokhara' => ['Lakeside', 'Mahendrapul', 'Chipledhunga', 'Bagar'],
            'Butwal' => ['Traffic Chowk', 'Golpark', 'Milanchowk', 'Devinagar'],
            'Chitwan' => ['Bharatpur', 'Sauraha', 'Narayangarh'],
        ];

        foreach ($tree as $cityName => $areas) {
            $city = Location::query()->updateOrCreate(
                ['slug' => Str::slug($cityName)],
                ['name' => $cityName, 'type' => 'city', 'parent_id' => null],
            );

            foreach ($areas as $areaName) {
                Location::query()->updateOrCreate(
                    ['slug' => Str::slug($cityName.' '.$areaName)],
                    ['name' => $areaName, 'type' => 'area', 'parent_id' => $city->id],
                );
            }
        }
    }
}
