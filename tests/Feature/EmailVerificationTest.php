<?php

use App\Models\User;
use Illuminate\Support\Facades\URL;

it('generates email verification signed url without route not found exception', function () {
    config(['app.base_path' => '']);
    URL::forceRootUrl(config('app.url'));

    $user = User::factory()->create([
        'type' => 'eksternal',
        'email_verified_at' => null,
    ]);

    $url = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        [
            'uuid' => $user->uuid,
            'hash' => sha1($user->getEmailForVerification()),
        ]
    );

    expect($url)->toContain('/email/verify/');

    $response = $this->get($url);
    $response->assertRedirect(route('login'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});
