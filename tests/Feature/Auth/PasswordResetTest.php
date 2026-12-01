<?php

use App\Models\User;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\TransportInterface;

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('recovery reports the same conditional result for successful, failed, throttled and unknown addresses', function () {
    config(['mail.default' => 'array']);
    Event::fake([PasswordResetLinkSent::class]);
    Log::shouldReceive('warning')->once()->with('Password recovery mail delivery could not be confirmed.');
    $failing = $this->mock(TransportInterface::class);
    $failing->shouldReceive('send')->once()->andThrow(new TransportException('Synthetic transport failure with sensitive diagnostic data.'));
    Mail::mailer()->setSymfonyTransport($failing);
    $user = User::factory()->create();

    $requestRecovery = fn (string $email) => $this->from('/forgot-password')->post('/forgot-password', ['email' => $email])
        ->assertRedirect('/forgot-password')->assertSessionHasNoErrors()->assertSessionMissing('_old_input');
    $requestRecovery($user->email)->assertSessionHas('status', 'If this address is eligible, a password reset link may arrive. If no email arrives, wait a few minutes before trying again.');
    $status = session('status');
    Event::assertNotDispatched(PasswordResetLinkSent::class);
    $issued = DB::table('password_reset_tokens')->where('email', $user->email)->sole()->token;

    $requestRecovery($user->email)->assertSessionHas('status', $status);
    $requestRecovery('unknown-recovery@example.test')->assertSessionHas('status', $status);
    expect(DB::table('password_reset_tokens')->where('email', $user->email)->sole()->token)->toBe($issued);
    $this->assertDatabaseCount('password_reset_tokens', 1);

    $working = new ArrayTransport;
    Mail::mailer()->setSymfonyTransport($working);
    $anotherUser = User::factory()->create();
    $requestRecovery($anotherUser->email)->assertSessionHas('status', $status);
    expect($working->messages())->toHaveCount(1);
    Event::assertDispatchedTimes(PasswordResetLinkSent::class, 1);
});

test('issued recovery tokens retain broker expiry and account-change invalidation', function (string $change) {
    Notification::fake();
    $user = User::factory()->create();
    $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])->assertRedirect('/forgot-password');
    $token = Notification::sent($user, ResetPassword::class)->sole()->token;
    expect(Password::tokenExists($user, $token))->toBeTrue();

    match ($change) {
        'expiry' => $this->travel(config('auth.passwords.users.expire') + 1)->minutes(),
        'suspension' => $user->forceFill(['is_active' => false, 'suspended_at' => now()])->save(),
        'email' => $user->update(['email' => 'changed-recovery@example.test']),
    };

    expect(Password::tokenExists($user, $token))->toBeFalse();
    if ($change === 'email') {
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }
})->with(['expiry', 'suspension', 'email']);

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);

        $response->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});
