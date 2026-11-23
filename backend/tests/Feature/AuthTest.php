<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_requests_without_a_token_are_rejected(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_a_forged_token_is_rejected(): void
    {
        $this->withToken('not-a-real-token')->getJson('/api/me')->assertUnauthorized();
    }

    public function test_signing_up_always_creates_a_student(): void
    {
        $this->asFirebaseUser('uid-1', 'sara@example.com')
            ->postJson('/api/register', ['name' => 'Sara', 'role' => 'instructor'])
            ->assertCreated()
            ->assertJson(['name' => 'Sara', 'email' => 'sara@example.com', 'role' => 'student']);
    }

    public function test_registering_twice_returns_the_same_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAsUser($user)
            ->postJson('/api/register', ['name' => 'Someone else'])
            ->assertOk()
            ->assertJson(['id' => $user->id, 'name' => $user->name]);
    }

    public function test_me_returns_404_until_the_profile_exists(): void
    {
        $this->asFirebaseUser('uid-without-profile')->getJson('/api/me')->assertNotFound();
    }

    public function test_make_instructor_command_promotes_a_user(): void
    {
        $user = User::factory()->create(['email' => 'dr.ali@example.com']);

        $this->artisan('app:make-instructor', ['email' => 'dr.ali@example.com'])->assertSuccessful();

        $this->assertSame('instructor', $user->fresh()->role);
    }

    public function test_make_instructor_command_fails_for_unknown_email(): void
    {
        $this->artisan('app:make-instructor', ['email' => 'nobody@example.com'])->assertFailed();
    }

    public function test_returns_503_when_google_keys_cannot_be_downloaded(): void
    {
        Cache::forget('firebase_public_certs');
        Http::fake(['*' => Http::response('down', 500)]);

        $this->asFirebaseUser('uid-1')->getJson('/api/me')->assertStatus(503);
    }
}
