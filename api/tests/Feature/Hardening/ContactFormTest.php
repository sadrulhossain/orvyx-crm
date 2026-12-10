<?php

use App\Models\Lead;
use Illuminate\Support\Facades\RateLimiter;

const FORM = ['name' => 'Visitor', 'email' => 'visitor@example.test', 'phone' => '+880 1000-000001', 'company_name' => 'Acme', 'message' => 'Hello'];

beforeEach(fn () => RateLimiter::clear('form'));

/** Show the form, then wait out the time check. */
function shownForm($test, int $secondsAgo = 10): void
{
    $test->get('/forms/contact')->assertOk()->assertSee('Contact us');
    session(['contact_form_shown_at' => now()->subSeconds($secondsAgo)->timestamp]);
}

it('turns a visitor into an unowned website lead', function () {
    shownForm($this);

    $this->post('/forms/contact', FORM)->assertRedirect(route('contact-form'));

    $lead = Lead::sole();
    expect($lead->source)->toBe('website')->and($lead->status)->toBe('new')->and($lead->owner_id)->toBeNull()->and($lead->notes)->toBe('Hello');
});

it('shows the thank-you page but keeps no lead when the honeypot is filled', function () {
    shownForm($this);

    $this->post('/forms/contact', FORM + ['website' => 'https://spam.test'])->assertRedirect(route('contact-form'));
    $this->followingRedirects()->get('/forms/contact')->assertOk();

    expect(Lead::count())->toBe(0);
});

it('keeps no lead from a script that posts at once or never loaded the form', function () {
    $this->get('/forms/contact');
    $this->post('/forms/contact', FORM)->assertRedirect(route('contact-form'));
    expect(Lead::count())->toBe(0);

    $this->flushSession();
    $this->post('/forms/contact', FORM)->assertRedirect(route('contact-form'));
    expect(Lead::count())->toBe(0);
});

it('validates the input and limits each address to five posts an hour', function () {
    shownForm($this);
    $this->post('/forms/contact', ['name' => '', 'email' => 'nope', 'phone' => '<script>'])->assertSessionHasErrors(['name', 'email', 'phone']);

    RateLimiter::clear('form');

    foreach (range(1, 5) as $i) {
        $this->post('/forms/contact', FORM);
    }

    $this->post('/forms/contact', FORM)->assertStatus(429);
});
