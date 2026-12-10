<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Attachment;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Lead;
use App\Support\Audit;
use App\Support\Duplicates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Duplicate contacts and companies (same email or phone) and the merge of a group into one record. */
class DuplicateController extends Controller
{
    private const MODELS = ['contacts' => Contact::class, 'companies' => Company::class];

    private const FIELDS = [
        'contacts' => ['name', 'email', 'phone', 'job_title', 'company_id', 'owner_id'],
        'companies' => ['name', 'industry', 'website', 'email', 'phone', 'address', 'owner_id'],
    ];

    /** Duplicate groups: records that share an email or a phone number. Each group lists the full records to compare. */
    public function index(Request $request, string $type): JsonResponse
    {
        $model = self::MODELS[$type];
        $user = $request->user();
        abort_unless($user->can("{$type}.update"), 403);

        $groups = array_map(fn (array $group): array => [
            'records' => $model::query()->visibleTo($user)->whereIn('id', array_column($group, 'id'))->orderBy('id')->get(['id', ...self::FIELDS[$type]])->all(),
        ], Duplicates::groups($model, $user));

        return response()->json(['data' => $groups]);
    }

    /**
     * Merge duplicates
     *
     * Keeps `keep_id`, removes `merge_ids` and moves their deals, leads, activities, files and tags to the kept record.
     * `values` sets the kept record's fields (pick each from any record); fields left out stay as they are, empty ones
     * are filled from the merged records.
     */
    public function merge(Request $request, string $type): JsonResponse
    {
        $model = self::MODELS[$type];
        $user = $request->user();
        abort_unless($user->can("{$type}.update") && $user->can("{$type}.delete"), 403);
        $fields = self::FIELDS[$type];

        $data = $request->validate([
            'keep_id' => ['required', 'integer', "exists:{$type},id"],
            'merge_ids' => ['required', 'array', 'min:1', 'max:20'],
            'merge_ids.*' => ['integer', 'distinct', "exists:{$type},id", 'different:keep_id'],
            'values' => ['sometimes', 'array:'.implode(',', $fields)],
            'values.name' => ['sometimes', 'string', 'max:255'],
            'values.email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'values.phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'values.job_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'values.industry' => ['sometimes', 'nullable', 'string', 'max:255'],
            'values.website' => ['sometimes', 'nullable', 'string', 'max:255'],
            'values.address' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'values.company_id' => ['sometimes', 'nullable', 'integer', 'exists:companies,id'],
            'values.owner_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
        ]);

        $kept = DB::transaction(function () use ($model, $type, $data, $fields, $user): Model {
            $kept = $model::query()->visibleTo($user)->lockForUpdate()->findOrFail($data['keep_id']);
            $others = $model::query()->visibleTo($user)->whereIn('id', $data['merge_ids'])->orderBy('id')->get();

            if ($others->count() !== count($data['merge_ids'])) {
                abort(404);
            }

            $update = $data['values'] ?? [];

            foreach ($fields as $field) {
                if (! array_key_exists($field, $update) && blank($kept->getAttribute($field))) {
                    $update[$field] = $others->first(fn (Model $o) => filled($o->getAttribute($field)))?->getAttribute($field);
                }
            }

            $tagIds = $kept->tags()->pluck('tags.id')->all();

            foreach ($others as $other) {
                $tagIds = [...$tagIds, ...$other->tags()->pluck('tags.id')->all()];
                $this->repoint($type, $other->id, $kept->id);
                $other->delete();
            }

            $kept->update(array_filter($update, fn ($v, $k) => in_array($k, $fields, true), ARRAY_FILTER_USE_BOTH));
            $kept->syncTags(array_values(array_unique($tagIds)));
            Audit::record('merged', $kept, ['merged_ids' => $data['merge_ids']], []);

            return $kept;
        });

        return response()->json(['data' => ['id' => $kept->id, 'merged' => count($data['merge_ids'])]]);
    }

    /** Point everything that references `$from` at `$to`. Bulk updates skip model events, so each move is not audited row by row. */
    private function repoint(string $type, int $from, int $to): void
    {
        $morph = $type === 'contacts' ? 'contact' : 'company';

        if ($type === 'contacts') {
            Deal::query()->where('contact_id', $from)->update(['contact_id' => $to]);
            Lead::query()->where('contact_id', $from)->update(['contact_id' => $to]);
        } else {
            Deal::query()->where('company_id', $from)->update(['company_id' => $to]);
            Contact::query()->where('company_id', $from)->update(['company_id' => $to]);
        }

        Activity::query()->where('related_type', $morph)->where('related_id', $from)->update(['related_id' => $to]);
        Attachment::query()->where('attachable_type', (new (self::MODELS[$type]))->getMorphClass())->where('attachable_id', $from)->update(['attachable_id' => $to]);
    }
}
