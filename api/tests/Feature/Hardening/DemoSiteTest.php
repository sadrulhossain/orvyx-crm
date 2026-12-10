<?php

use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\User;
use App\Support\Settings;
use Database\Seeders\DemoSeeder;

it('is off by default: no demo logins, no noindex header', function () {
    $this->getJson('/api/v1/meta/demo')->assertOk()->assertJsonPath('data.enabled', false)->assertHeaderMissing('X-Robots-Tag');
    $this->get('/login')->assertOk()->assertDontSee('Sample data');
});

it('lists the demo logins, shows the notice and asks not to be indexed when on', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-2026']);

    $this->getJson('/api/v1/meta/demo')->assertOk()->assertJsonPath('data.enabled', true)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/login')->assertOk()->assertSee('Sample data')->assertSee('demo.admin@example.test')->assertSee('demo.manager@example.test')->assertSee('demo.rep1@example.test')
        ->assertSee('name="robots"', false)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('refuses to seed without a demo password', function () {
    config(['demo.password' => null]);

    expect(fn () => $this->seed(DemoSeeder::class))->toThrow(RuntimeException::class, 'DEMO_PASSWORD');
});

it('seeds the full demo once, with consistent relations and nine months of history', function () {
    config(['demo.password' => 'demo-password-2026']);
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(Settings::get('currency'))->toBe('BDT')
        ->and(User::where('email', 'like', 'demo.%@example.test')->count())->toBe(7)
        ->and(Company::count())->toBe(80)->and(Contact::count())->toBe(250)->and(Lead::count())->toBe(120)
        ->and(Pipeline::count())->toBe(2)->and(Deal::count())->toBe(90)->and(Activity::count())->toBe(1500)
        ->and(Deal::min('created_at'))->toBeLessThan(now()->subMonths(8))
        ->and(Deal::where('status', 'won')->count())->toBeGreaterThan(10)
        ->and(Deal::where('status', 'lost')->whereNull('lost_reason')->count())->toBe(0)
        ->and(Deal::whereNotNull('closed_at')->whereColumn('closed_at', '<', 'created_at')->count())->toBe(0)
        ->and(Deal::where('amount', '<', 20000)->orWhere('amount', '>', 1200000)->count())->toBe(0)
        ->and(Activity::where('type', 'task')->whereDate('due_at', today())->count())->toBeGreaterThan(0)
        ->and(Activity::where('type', 'task')->whereNull('completed_at')->where('due_at', '<', now()->startOfDay())->count())->toBeGreaterThan(0)
        ->and(Activity::where('type', 'task')->where('due_at', '>', now()->endOfDay())->count())->toBeGreaterThan(0)
        ->and(Deal::whereColumn('owner_id', '!=', 'owner_id')->count())->toBe(0)
        // every deal's contact belongs to the deal's company
        ->and(Deal::join('contacts', 'contacts.id', '=', 'deals.contact_id')->whereColumn('contacts.company_id', '!=', 'deals.company_id')->count())->toBe(0)
        // every activity belongs to the owner of its record
        ->and(Activity::where('related_type', 'deal')->join('deals', 'deals.id', '=', 'activities.related_id')->whereColumn('deals.owner_id', '!=', 'activities.owner_id')->count())->toBe(0);
});
