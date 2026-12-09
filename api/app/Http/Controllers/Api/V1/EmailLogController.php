<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreEmailLogRequest;
use App\Http\Resources\Api\V1\EmailLogResource;
use App\Models\Activity;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Support\EmailLogList;
use App\Support\ListQuery;
use App\Support\MergeFields;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailLogController extends Controller
{
    private const WITH = ['owner'];

    /**
     * List sent emails
     *
     * Only your own unless you hold `email_logs.view_all`. `sort` takes `created_at` or `to_email`; filters: `related_type`, `related_id`, `status`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', EmailLog::class);

        return EmailLogResource::collection(
            EmailLogList::query($request)->visibleTo($request->user())->with(self::WITH)->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show a sent email */
    public function show(EmailLog $emailLog): EmailLogResource
    {
        Gate::authorize('view', $emailLog);

        return new EmailLogResource($emailLog->load(self::WITH));
    }

    /**
     * Send an email
     *
     * Renders the template for a contact or lead, sends it through the configured mailer and records it, also as an email activity on the record.
     * A mailer failure is recorded as `failed` (the response is still 201), so nothing is lost.
     */
    public function store(StoreEmailLogRequest $request): EmailLogResource
    {
        $template = EmailTemplate::query()->findOrFail($request->integer('email_template_id'));
        $record = EmailLog::RELATED[$request->string('related_type')->toString()]::query()->findOrFail($request->integer('related_id'));
        $values = MergeFields::values($record, $request->user());
        $subject = MergeFields::render($template->subject, $values);
        $body = MergeFields::render($template->body, $values);

        $status = 'sent';
        $error = null;

        try {
            Mail::raw($body, fn ($message) => $message->to($record->email)->subject($subject));
        } catch (Throwable $e) {
            $status = 'failed';
            $error = mb_substr($e->getMessage(), 0, 255);
        }

        $log = EmailLog::query()->create([
            'email_template_id' => $template->id,
            'related_type' => $request->input('related_type'),
            'related_id' => $record->id,
            'to_email' => $record->email,
            'subject' => $subject,
            'body' => $body,
            'status' => $status,
            'error' => $error,
            'owner_id' => $request->user()->id,
            'sent_at' => $status === 'sent' ? now() : null,
        ]);

        if ($status === 'sent') {
            Activity::query()->create([
                'type' => 'email',
                'subject' => $subject,
                'body' => $body,
                'related_type' => $log->related_type,
                'related_id' => $record->id,
                'completed_at' => now(),
                'owner_id' => $request->user()->id,
            ]);
        }

        return new EmailLogResource($log->load(self::WITH));
    }
}
