<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public contact form: a visitor becomes a lead (source `website`, no owner, so people with `leads.view_all` assign it).
 * Spam protection: CSRF token, a honeypot field real visitors never see, a hidden-field time check and a per-address
 * limit (`throttle:form`). A bot that trips the honeypot or the time check gets the normal thank-you page and no lead.
 */
class ContactFormController extends Controller
{
    /** Fewer seconds than this between showing and sending the form means a script. */
    public const MIN_SECONDS = 3;

    public function show(Request $request): View
    {
        $request->session()->put('contact_form_shown_at', now()->timestamp);

        return view('forms.contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+()\-\s.]*$/'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'string', 'max:255'],
        ]);

        $shown = (int) $request->session()->pull('contact_form_shown_at', 0);
        $bot = filled($data['website'] ?? null) || $shown === 0 || now()->timestamp - $shown < self::MIN_SECONDS;

        if (! $bot) {
            Lead::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'company_name' => $data['company_name'] ?? null,
                'notes' => $data['message'] ?? null,
                'source' => 'website',
            ]);
        }

        return redirect()->route('contact-form')->with('sent', true);
    }
}
