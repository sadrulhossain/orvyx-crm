<?php

namespace Database\Seeders;

use App\Models\Pipeline;
use App\Support\PipelineWriter;

/** Permissions are declared in config/permissions.php; this adds the menu entry and a first pipeline. */
class PipelineModuleSeeder extends ModuleSeeder
{
    public function run(): void
    {
        parent::run();

        // Only when there is none, so re-seeding never overwrites edits.
        if (Pipeline::query()->doesntExist()) {
            PipelineWriter::save(new Pipeline, ['name' => 'Sales', 'stages' => [
                ['name' => 'Qualification', 'probability' => 10],
                ['name' => 'Needs analysis', 'probability' => 30],
                ['name' => 'Proposal', 'probability' => 60],
                ['name' => 'Negotiation', 'probability' => 80],
            ]]);
        }
    }

    protected function menus(): array
    {
        return [
            ['title' => 'Sales', 'sort' => 15, 'children' => [
                ['title' => 'Pipelines', 'permission' => 'pipelines.view', 'path' => '/pipelines', 'icon' => 'list', 'sort' => 50],
            ]],
        ];
    }
}
