<?php

use App\Models\AuditLog;
use App\Models\Company;
use Database\Seeders\CompanyModuleSeeder;
use Illuminate\Support\Facades\DB;

it('requires authentication', function () {
    $this->getJson('/api/v1/companies')->assertUnauthorized();
    $this->postJson('/api/v1/companies', [])->assertUnauthorized();
});

it('forbids a user without permission', function () {
    actingAsRole('nobody');
    $item = Company::create(['name' => 'A']);

    $this->getJson('/api/v1/companies')->assertForbidden();
    $this->getJson("/api/v1/companies/{$item->id}")->assertForbidden();
    $this->postJson('/api/v1/companies', ['name' => 'B'])->assertForbidden();
    $this->patchJson("/api/v1/companies/{$item->id}", ['name' => 'B'])->assertForbidden();
    $this->deleteJson("/api/v1/companies/{$item->id}")->assertForbidden();
});

it('creates, shows, updates and deletes, and audits each change', function () {
    actingAsRole('manager', ['companies.view', 'companies.create', 'companies.update', 'companies.delete']);

    $id = $this->postJson('/api/v1/companies', ['name' => 'First'])->assertSuccessful()->assertJsonPath('data.name', 'First')->json('data.id');
    $this->getJson('/api/v1/companies')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/companies/{$id}")->assertOk();
    $this->patchJson("/api/v1/companies/{$id}", ['name' => 'Second'])->assertOk()->assertJsonPath('data.name', 'Second');
    $this->deleteJson("/api/v1/companies/{$id}")->assertNoContent();

    expect(AuditLog::where('auditable_type', 'Company')->orderBy('id')->pluck('event')->all())->toBe(['created', 'updated', 'deleted']);
});

it('rejects invalid input with the field keys', function () {
    actingAsRole('manager', ['companies.create']);

    $this->postJson('/api/v1/companies', ['name' => ''])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['name']]]);
});

it('seeds its menu entry idempotently', function () {
    $this->seed(CompanyModuleSeeder::class);
    $this->seed(CompanyModuleSeeder::class);

    expect(DB::table('menus')->where('permission_name', 'companies.view')->count())->toBe(1);
});
