<?php

namespace App\Support;

use App\Models\Pipeline;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Saves a pipeline with its stages, keeping exactly one default pipeline. */
final class PipelineWriter
{
    /** @param  array<string, mixed>  $data  validated pipeline fields, optionally with `stages` */
    public static function save(Pipeline $pipeline, array $data): Pipeline
    {
        return DB::transaction(function () use ($pipeline, $data): Pipeline {
            if ($pipeline->exists && $pipeline->is_default && array_key_exists('is_default', $data) && ! $data['is_default']) {
                throw ValidationException::withMessages(['is_default' => 'Make another pipeline the default instead.']);
            }

            $pipeline->fill(collect($data)->only(['name', 'is_default'])->all());

            if (! Pipeline::query()->where('is_default', true)->exists()) {
                $pipeline->is_default = true;
            }

            $pipeline->save();

            if ($pipeline->is_default) {
                // One by one so each change is audited.
                Pipeline::query()->whereKeyNot($pipeline->id)->where('is_default', true)->get()
                    ->each(fn (Pipeline $other) => $other->update(['is_default' => false]));
            }

            if (isset($data['stages'])) {
                self::stages($pipeline, $data['stages']);
            }

            return $pipeline->load('stages');
        });
    }

    /**
     * The list replaces the stages: an `id` keeps that stage, array order is the position.
     *
     * @param  list<array{id?: int, name: string, probability?: int}>  $stages
     */
    private static function stages(Pipeline $pipeline, array $stages): void
    {
        $existing = $pipeline->stages()->get()->toBase()->keyBy('id');
        $removed = $existing->except(array_column($stages, 'id'));

        if ($pipeline->deals()->whereIn('stage_id', $removed->keys())->exists()) {
            throw ValidationException::withMessages(['stages' => 'Move the deals out of a stage before removing it.']);
        }

        foreach ($stages as $position => $stage) {
            $values = ['name' => $stage['name'], 'position' => $position];

            if (isset($stage['probability'])) {
                $values['probability'] = $stage['probability'];
            }

            isset($stage['id'])
                ? $existing[(int) $stage['id']]->update($values)
                : $pipeline->stages()->create($values);
        }

        $removed->each->delete();
    }
}
