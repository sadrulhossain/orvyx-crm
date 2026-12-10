<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;

it('limits export, import and merge to ten calls a minute per account', function () {
    $user = actingAsRole('rep', ['contacts.view']);
    RateLimiter::clear('heavy');

    foreach (range(1, 10) as $i) {
        $this->get('/api/v1/contacts/export')->assertOk();
    }

    $this->get('/api/v1/contacts/export')->assertStatus(429);
    $this->postJson('/api/v1/contacts/merge', [])->assertStatus(429);
    expect($user->id)->not->toBeNull();
});

it('rejects an import that is not text, whatever its name says', function () {
    actingAsRole('rep', ['contacts.create']);
    RateLimiter::clear('heavy');

    // A real file on disk, so its type is read from the content (a fake upload takes it from the name).
    $path = tempnam(sys_get_temp_dir(), 'png');
    file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
    $png = new UploadedFile($path, 'contacts.csv', 'text/csv', null, true);

    $this->postJson('/api/v1/contacts/import', ['file' => $png])->assertUnprocessable();
});
