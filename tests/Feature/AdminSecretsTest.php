<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ExternalServices\ExternalServiceSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminSecretsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $lock = storage_path('framework/testing/secrets-installed.lock');
        file_put_contents($lock, 'installed');
        $this->beforeApplicationDestroyed(fn () => @unlink($lock));

        config(['shelfvault.installer.lock_path' => $lock, 'services.tmdb.api_key' => 'env-only-key', 'services.tmdb.bearer_token' => null]);

        $this->admin = User::query()->create([
            'name' => 'Admin', 'login' => 'admin', 'email' => 'admin@example.test',
            'password' => 'correct-horse-battery', 'preferred_locale' => 'en',
        ]);
    }

    private function url(string $service = 'tmdb', string $key = 'bearer_token'): string
    {
        return "/admin/settings/external-services/{$service}/secrets/{$key}";
    }

    public function test_a_saved_key_is_only_revealed_after_the_password(): void
    {
        app(ExternalServiceSettings::class)->set('tmdb', 'bearer_token', 'saved-token-value', true);
        $this->actingAs($this->admin);

        $this->get('/admin/settings')->assertOk()->assertDontSee('saved-token-value')->assertDontSee('env-only-key');
        $this->postJson($this->url().'/reveal')->assertStatus(423);
        $this->postJson($this->url().'/reveal', ['secret_password' => 'wrong'])->assertStatus(422)->assertDontSee('saved-token-value');

        $response = $this->postJson($this->url().'/reveal', ['secret_password' => 'correct-horse-battery'])
            ->assertOk()->assertJson(['value' => 'saved-token-value']);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $this->postJson($this->url().'/reveal')->assertOk();
        $this->travel(11)->minutes();
        $this->postJson($this->url().'/reveal')->assertStatus(423);
    }

    public function test_env_keys_plain_settings_and_guests_get_nothing(): void
    {
        $this->postJson($this->url().'/reveal')->assertUnauthorized();
        $this->deleteJson($this->url())->assertUnauthorized();

        $this->actingAs($this->admin)->withSession(['shelfvault.secrets_confirmed_at' => now()->getTimestamp()]);
        $this->postJson($this->url('tmdb', 'api_key').'/reveal')->assertNotFound();
        $this->postJson($this->url('tmdb', 'language').'/reveal')->assertNotFound();
        $this->postJson($this->url('unknown', 'api_key').'/reveal')->assertNotFound();
    }

    public function test_reveal_attempts_are_limited(): void
    {
        $this->actingAs($this->admin);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson($this->url().'/reveal', ['secret_password' => 'wrong'])->assertStatus(422);
        }

        $this->postJson($this->url().'/reveal', ['secret_password' => 'correct-horse-battery'])->assertTooManyRequests();
    }

    public function test_a_saved_key_can_be_removed(): void
    {
        app(ExternalServiceSettings::class)->set('tmdb', 'bearer_token', 'saved-token-value', true);

        $this->actingAs($this->admin)->deleteJson($this->url())->assertOk();
        $this->assertNull(app(ExternalServiceSettings::class)->storedSecret('tmdb', 'bearer_token'));
    }

    public function test_testing_a_connection_saves_the_typed_values_first(): void
    {
        Http::fake(['api.themoviedb.org/*' => Http::response([], 200)]);

        $this->actingAs($this->admin)->put('/admin/settings/external-services/tmdb', [
            'settings' => ['enabled' => '1', 'bearer_token' => 'typed-token'], 'test_after_save' => '1',
        ])->assertSessionHas('status', __('admin.settings.tests.success', ['service' => 'TMDb']));

        Http::assertSent(fn ($request): bool => $request->hasHeader('Authorization', 'Bearer typed-token'));
    }

    public function test_the_admin_password_can_be_changed_and_reset(): void
    {
        $this->actingAs($this->admin);

        $this->put('/admin/settings/password', ['current_password' => 'wrong', 'new_password' => 'another-long-password', 'new_password_confirmation' => 'another-long-password'])
            ->assertSessionHasErrorsIn('password', 'current_password');

        $this->put('/admin/settings/password', ['current_password' => 'correct-horse-battery', 'new_password' => 'another-long-password', 'new_password_confirmation' => 'another-long-password'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('another-long-password', $this->admin->refresh()->password));

        $this->artisan('shelfvault:reset-password')
            ->expectsQuestion('New password (12 characters or more)', 'reset-from-the-server')
            ->expectsQuestion('Repeat the new password', 'reset-from-the-server')
            ->assertSuccessful();
        $this->assertTrue(Hash::check('reset-from-the-server', $this->admin->refresh()->password));
    }
}
