<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\LoginNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BackupLoginCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_store_hashes_new_backup_code_verifier_with_password_hasher(): void
    {
        $user = User::factory()->create();
        $backupCode = 'backup-code-material';
        $digest = hash('sha256', $backupCode);

        $this->actingAs($user)
            ->postJson(route('settings.backup-code.store'), ['hash' => $digest])
            ->assertOk()
            ->assertJson(['success' => true]);

        $storedHash = $user->refresh()->backup_code_hash;

        $this->assertIsString($storedHash);
        $this->assertNotSame($digest, $storedHash);
        $this->assertDoesNotMatchRegularExpression('/\A[a-f0-9]{64}\z/', $storedHash);
        $this->assertTrue(Hash::check($digest, $storedHash));
    }

    public function test_backup_login_succeeds_with_hashed_verifier_and_consumes_code(): void
    {
        $backupCode = 'backup-code-material';
        $user = User::factory()->create([
            'backup_code_hash' => Hash::make(hash('sha256', $backupCode)),
        ]);

        $this->from('/login')
            ->post(route('login.backup'), [
                'login' => $user->login,
                'backup_code' => $backupCode,
            ])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->refresh()->backup_code_hash);
        $this->assertDatabaseHas('login_history', [
            'user_id' => $user->id,
            'event' => 'backup_login_success',
        ]);
    }

    public function test_backup_login_sends_login_notification_on_success(): void
    {
        Notification::fake();

        $backupCode = 'backup-code-material';
        $user = User::factory()->create([
            'backup_code_hash' => Hash::make(hash('sha256', $backupCode)),
        ]);
        $ipAddress = '203.0.113.42';
        $userAgent = 'Backup Login Browser/1.0';

        $this->withServerVariables(['REMOTE_ADDR' => $ipAddress])
            ->withHeader('User-Agent', $userAgent)
            ->post(route('login.backup'), [
                'login' => $user->login,
                'backup_code' => $backupCode,
            ])
            ->assertRedirect('/');

        Notification::assertSentTo($user, LoginNotification::class, function (LoginNotification $notification) use ($user, $ipAddress, $userAgent): bool {
            return $notification->userId === $user->id
                && $notification->ipAddress === $ipAddress
                && $notification->userAgent === $userAgent;
        });
    }

    public function test_backup_login_rejects_wrong_code_and_records_failure(): void
    {
        $user = User::factory()->create([
            'backup_code_hash' => Hash::make(hash('sha256', 'correct-backup-code')),
        ]);

        $this->from('/login')
            ->post(route('login.backup'), [
                'login' => $user->login,
                'backup_code' => 'wrong-backup-code',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('backup_code');

        $this->assertGuest();
        $this->assertNotNull($user->refresh()->backup_code_hash);
        $this->assertDatabaseHas('login_history', [
            'user_id' => $user->id,
            'event' => 'backup_login_fail',
        ]);
    }

    public function test_backup_login_validation_failure_does_not_flash_backup_code_old_input(): void
    {
        $user = User::factory()->create([
            'backup_code_hash' => Hash::make(hash('sha256', 'correct-backup-code')),
        ]);

        $this->from('/login')
            ->post(route('login.backup'), [
                'login' => $user->login,
                'backup_code' => '',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('backup_code')
            ->assertSessionHasInput('login', $user->login)
            ->assertSessionMissing('_old_input.backup_code');
    }

    public function test_backup_login_auth_failure_does_not_flash_backup_code_old_input(): void
    {
        $user = User::factory()->create([
            'backup_code_hash' => Hash::make(hash('sha256', 'correct-backup-code')),
        ]);

        $this->from('/login')
            ->post(route('login.backup'), [
                'login' => $user->login,
                'backup_code' => 'wrong-backup-code',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('backup_code')
            ->assertSessionHasInput('login', $user->login)
            ->assertSessionMissing('_old_input.backup_code');
    }

    public function test_password_login_failure_keeps_login_old_input_without_password(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', [
                'login' => $user->login,
                'password' => 'wrong-password',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login')
            ->assertSessionHasInput('login', $user->login)
            ->assertSessionMissing('_old_input.password');
    }

    public function test_password_login_is_throttled_after_repeated_failures(): void
    {
        $user = User::factory()->create();
        $ipAddress = '203.0.113.10';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ipAddress])
                ->from('/login')
                ->post('/login', [
                    'login' => $user->login,
                    'password' => 'wrong-password',
                ])
                ->assertRedirect('/login')
                ->assertSessionHasErrors('login');
        }

        $response = $this->withServerVariables(['REMOTE_ADDR' => $ipAddress])
            ->post('/login', [
                'login' => $user->login,
                'password' => 'wrong-password',
            ]);

        $this->assertSame(429, $response->getStatusCode());
    }

    public function test_password_login_throttle_bucket_is_scoped_to_login_and_ip(): void
    {
        Notification::fake();

        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();
        $blockedIpAddress = '203.0.113.20';
        $otherIpAddress = '203.0.113.21';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => $blockedIpAddress])
                ->from('/login')
                ->post('/login', [
                    'login' => $firstUser->login,
                    'password' => 'wrong-password',
                ])
                ->assertRedirect('/login');
        }

        $response = $this->withServerVariables(['REMOTE_ADDR' => $blockedIpAddress])
            ->post('/login', [
                'login' => $firstUser->login,
                'password' => 'wrong-password',
            ]);

        $this->assertSame(429, $response->getStatusCode());

        $this->withServerVariables(['REMOTE_ADDR' => $otherIpAddress])
            ->post('/login', [
                'login' => $firstUser->login,
                'password' => 'password',
            ])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($firstUser);

        $this->post(route('logout'))->assertRedirect('/login');

        $this->assertGuest();

        $this->withServerVariables(['REMOTE_ADDR' => $blockedIpAddress])
            ->post('/login', [
                'login' => $secondUser->login,
                'password' => 'password',
            ])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($secondUser);
    }

    public function test_backup_login_code_cannot_be_reused_after_success(): void
    {
        $backupCode = 'backup-code-material';
        $user = User::factory()->create([
            'backup_code_hash' => Hash::make(hash('sha256', $backupCode)),
        ]);

        $this->post(route('login.backup'), [
            'login' => $user->login,
            'backup_code' => $backupCode,
        ])->assertRedirect('/');

        $this->post(route('logout'))->assertRedirect('/login');

        $this->from('/login')
            ->post(route('login.backup'), [
                'login' => $user->login,
                'backup_code' => $backupCode,
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('backup_code');

        $this->assertGuest();
        $this->assertNull($user->refresh()->backup_code_hash);
        $this->assertDatabaseHas('login_history', [
            'user_id' => $user->id,
            'event' => 'backup_login_fail',
        ]);
    }

    public function test_legacy_sha_backup_code_can_be_used_once_and_is_consumed(): void
    {
        $backupCode = 'legacy-backup-code';
        $user = User::factory()->create([
            'backup_code_hash' => hash('sha256', $backupCode),
        ]);

        $this->post(route('login.backup'), [
            'login' => $user->login,
            'backup_code' => $backupCode,
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->refresh()->backup_code_hash);
    }

    public function test_backup_login_is_throttled_after_repeated_failures(): void
    {
        $user = User::factory()->create([
            'backup_code_hash' => Hash::make(hash('sha256', 'correct-backup-code')),
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/login')
                ->post(route('login.backup'), [
                    'login' => $user->login,
                    'backup_code' => 'wrong-backup-code',
                ])
                ->assertRedirect('/login')
                ->assertSessionHasErrors('backup_code');
        }

        $this->post(route('login.backup'), [
            'login' => $user->login,
            'backup_code' => 'wrong-backup-code',
        ])->assertTooManyRequests();
    }
}
