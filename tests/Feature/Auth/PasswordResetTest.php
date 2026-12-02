<?php

use App\Jobs\ProcessPasswordRecovery;
use App\Models\User;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\TransportInterface;

beforeEach(fn () => config(['queue.default' => 'database']));

function runRecoveryWorker(): void
{
    expect(Artisan::call('queue:work', ['connection' => 'database', '--queue' => ProcessPasswordRecovery::QUEUE, '--once' => true]))->toBe(0);
}

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);
    Notification::assertNothingSent();
    runRecoveryWorker();

    Notification::assertSentTo($user, ResetPassword::class);
});

test('recovery reports the same conditional result for successful, failed, throttled and unknown addresses', function () {
    config(['mail.default' => 'array']);
    Event::fake([PasswordResetLinkSent::class]);
    $failing = $this->mock(TransportInterface::class);
    $failing->shouldReceive('send')->once()->andThrow(new TransportException('Synthetic transport failure with sensitive diagnostic data.'));
    Mail::mailer()->setSymfonyTransport($failing);
    $user = User::factory()->create();

    $requestRecovery = fn (string $email) => $this->from('/forgot-password')->post('/forgot-password', ['email' => $email])
        ->assertRedirect('/forgot-password')->assertSessionHasNoErrors()->assertSessionMissing('_old_input');
    $requestRecovery($user->email)->assertSessionHas('status', 'If this address is eligible, a password reset link may arrive. If no email arrives, wait a few minutes before trying again.');
    $status = session('status');
    Event::assertNotDispatched(PasswordResetLinkSent::class);
    $this->assertDatabaseCount('password_reset_tokens', 0);
    $queued = DB::table('jobs')->where('queue', ProcessPasswordRecovery::QUEUE)->sole();
    $command = json_decode($queued->payload, true, flags: JSON_THROW_ON_ERROR)['data']['command'];
    expect($command)->not->toContain($user->email, 'fingerprint');
    expect(Crypt::decrypt($command))->toContain(ProcessPasswordRecovery::class)->not->toContain($user->email);
    runRecoveryWorker();
    Event::assertNotDispatched(PasswordResetLinkSent::class);
    $failure = DB::table('failed_jobs')->sole();
    expect($failure->exception)->toContain('Password recovery processing failed.')->not->toContain('sensitive diagnostic data', $user->email);
    expect($failure->payload)->not->toContain($user->email);
    $issued = DB::table('password_reset_tokens')->where('email', $user->email)->sole()->token;

    $requestRecovery($user->email)->assertSessionHas('status', $status);
    $requestRecovery('unknown-recovery@example.test')->assertSessionHas('status', $status);
    foreach ([['is_active' => false], ['is_active' => false, 'suspended_at' => now()]] as $state) {
        $requestRecovery(User::factory()->create($state)->email)->assertSessionHas('status', $status);
    }
    $this->assertDatabaseCount('jobs', 4);
    foreach (range(1, 4) as $attempt) {
        runRecoveryWorker();
    }
    expect(DB::table('password_reset_tokens')->where('email', $user->email)->sole()->token)->toBe($issued);
    $this->assertDatabaseCount('password_reset_tokens', 1);

    $working = new ArrayTransport;
    Mail::mailer()->setSymfonyTransport($working);
    $anotherUser = User::factory()->create();
    $requestRecovery($anotherUser->email)->assertSessionHas('status', $status);
    runRecoveryWorker();
    expect($working->messages())->toHaveCount(1);
    Event::assertDispatchedTimes(PasswordResetLinkSent::class, 1);
});

test('issued recovery tokens retain broker expiry and account-change invalidation', function (string $change) {
    Notification::fake();
    $user = User::factory()->create();
    $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])->assertRedirect('/forgot-password');
    runRecoveryWorker();
    $token = Notification::sent($user, ResetPassword::class)->sole()->token;
    expect(Password::tokenExists($user, $token))->toBeTrue();

    match ($change) {
        'expiry' => $this->travel(config('auth.passwords.users.expire') + 1)->minutes(),
        'suspension' => $user->forceFill(['is_active' => false, 'suspended_at' => now()])->save(),
        'email' => $user->update(['email' => 'changed-recovery@example.test']),
        'deletion' => $user->delete(),
    };

    expect(Password::tokenExists($user, $token))->toBeFalse();
    if (in_array($change, ['email', 'deletion'], true)) {
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }
})->with(['expiry', 'suspension', 'email', 'deletion']);

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);
    Notification::assertNothingSent();
    runRecoveryWorker();

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);

        $response->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'no-store, private');

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);
    Notification::assertNothingSent();
    runRecoveryWorker();

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect(route('login'));
        expect(Password::tokenExists($user->fresh(), $notification->token))->toBeFalse();
        $this->from('/reset-password/'.$notification->token)->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'different-synthetic-password',
            'password_confirmation' => 'different-synthetic-password',
        ])->assertSessionHasErrors(['email' => __(Password::INVALID_TOKEN)]);
        expect(Hash::check('password', $user->fresh()->password))->toBeTrue();

        return true;
    });
});

test('recovery fails uniformly without admitting work when the database queue cannot be used', function (string $configuration) {
    Notification::fake();
    $user = User::factory()->create();
    match ($configuration) {
        'synchronous' => config(['queue.default' => 'sync']),
        'stale reservation' => config(['queue.connections.database.retry_after' => ProcessPasswordRecovery::TIMEOUT]),
        'read failure' => config(['queue.connections.database.table' => 'unavailable_jobs']),
        'enqueue failure' => Event::listen(JobQueued::class, fn () => throw new RuntimeException('Synthetic enqueue failure.')),
    };

    foreach ([$user->email, 'unknown-recovery@example.test'] as $email) {
        $this->from('/forgot-password')->post('/forgot-password', ['email' => $email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors(['email' => 'Password recovery is temporarily unavailable. Please try again shortly.'])
            ->assertSessionMissing('_old_input');
    }

    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('password_reset_tokens', 0);
    Notification::assertNothingSent();
})->with(['synchronous', 'stale reservation', 'read failure', 'enqueue failure']);

test('recovery bounds admission independently of account existence even without CAPTCHA', function () {
    $user = User::factory()->create();
    for ($i = 0; $i < 8; $i++) {
        $this->post('/forgot-password', ['email' => $i % 2 === 0 ? $user->email : 'unknown-recovery@example.test'])->assertRedirect()->assertSessionHas('status');
    }
    foreach ([$user->email, 'unknown-recovery@example.test'] as $email) {
        $this->post('/forgot-password', ['email' => $email])->assertTooManyRequests();
    }
    $this->assertDatabaseCount('jobs', 8);
    $this->assertDatabaseCount('password_reset_tokens', 0);
});

test('recovery has a shared bound even when the worker is stopped', function () {
    DB::table('jobs')->insert(array_fill(0, 250, [
        'queue' => ProcessPasswordRecovery::QUEUE,
        'payload' => '{}',
        'attempts' => 0,
        'available_at' => now()->timestamp,
        'created_at' => now()->timestamp,
    ]));
    $user = User::factory()->create();
    $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')->assertSessionHasErrors('email');
    $this->assertDatabaseCount('jobs', 250);
    $this->assertDatabaseCount('password_reset_tokens', 0);
});

test('expired recovery jobs and stale account snapshots cannot issue a token', function (string $change) {
    Notification::fake();
    $user = User::factory()->create();
    $email = $user->email;
    $this->post('/forgot-password', ['email' => $change === 'new account' ? 'unassigned@example.test' : $email])->assertRedirect()->assertSessionHas('status');

    match ($change) {
        'expired' => $this->travel(ProcessPasswordRecovery::LIFETIME)->seconds(),
        'suspended' => $user->forceFill(['is_active' => false, 'suspended_at' => now()])->save(),
        'password changed' => $user->update(['password' => 'a-new-synthetic-password']),
        'reassigned' => (function () use ($user, $email) {
            $user->update(['email' => 'updated@example.test']);
            User::factory()->create(['email' => $email]);
        })(),
        'new account' => User::factory()->create(['email' => 'unassigned@example.test']),
    };

    runRecoveryWorker();
    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('password_reset_tokens', 0);
    Notification::assertNothingSent();
})->with(['expired', 'suspended', 'password changed', 'reassigned', 'new account']);

test('a replayed or superseded recovery job cannot replace a newer token after the throttle', function () {
    Notification::fake();
    $user = User::factory()->create();
    $this->freezeSecond();
    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
    $original = DB::table('jobs')->sole()->payload;
    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
    runRecoveryWorker();
    $token = Notification::sent($user, ResetPassword::class)->sole()->token;
    $this->travel(config('auth.passwords.users.throttle') + 1)->seconds();
    app('queue')->connection('database')->pushRaw($original, ProcessPasswordRecovery::QUEUE);
    runRecoveryWorker();
    runRecoveryWorker();

    expect(Password::tokenExists($user, $token))->toBeTrue();
    Notification::assertSentToTimes($user, ResetPassword::class, 1);
    $this->assertDatabaseCount('jobs', 0);
});

test('a newly provisioned account does not inherit a legacy orphan broker token', function () {
    $user = User::factory()->create();
    $email = $user->email;
    $token = Password::createToken($user);
    // Model the orphan record an earlier release could leave behind.
    DB::table('users')->where('id', $user->id)->delete();
    $replacement = User::factory()->create(['email' => $email]);

    expect(Password::tokenExists($replacement, $token))->toBeFalse();
    $this->assertDatabaseCount('password_reset_tokens', 0);
});
