<?php

use App\Models\Deal;
use App\Models\User;
use Database\Seeders\DemoHistorySeeder;
use Database\Seeders\RolesSeeder;

it('seeds nine months of history once', function () {
    $this->seed(RolesSeeder::class);
    $this->seed(DemoHistorySeeder::class);
    $this->seed(DemoHistorySeeder::class);

    expect(User::where('email', 'like', 'demo.%@example.test')->count())->toBe(3)
        ->and(Deal::count())->toBe(70)
        ->and(Deal::min('created_at'))->toBeLessThan(now()->subMonths(8))
        ->and(Deal::where('status', 'won')->count())->toBeGreaterThan(5)
        ->and(Deal::where('status', 'lost')->count())->toBeGreaterThan(5)
        ->and(Deal::where('status', 'open')->count())->toBeGreaterThan(5)
        ->and(Deal::whereNotNull('closed_at')->whereColumn('closed_at', '<', 'created_at')->count())->toBe(0);
});
