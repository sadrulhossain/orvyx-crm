<?php

namespace App\Models\Concerns;

use App\Models\Tag;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/** Tags on a CRM record. The pivot has no model events, so changes are audited here. */
trait HasTags
{
    public static function bootHasTags(): void
    {
        static::deleted(fn ($model) => $model->tags()->detach());
    }

    /** @return MorphToMany<Tag, $this> */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->orderBy('tags.name');
    }

    /** @param  array<int, int|string>  $ids */
    public function syncTags(array $ids): void
    {
        $before = $this->tags()->pluck('tags.name')->all();
        $this->tags()->sync($ids);
        $after = $this->tags()->pluck('tags.name')->all();

        if ($before !== $after) {
            Audit::record('tags_changed', $this, ['tags' => $before], ['tags' => $after]);
        }

        $this->unsetRelation('tags');
    }
}
