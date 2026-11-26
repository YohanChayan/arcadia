<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Arcadia's sign-in lets every account in, and sends it where its role belongs: the owner to the
 * editor, a reader to their guides. The editor's routes refuse anyone else (`role:admin`).
 */
class GuideSignInTest extends TestCase
{
    use RefreshDatabase;

    private function userWith(Role $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_the_guide_host_renders_its_own_sign_in_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('auth/Login')
                ->where('noIndex', true)
                ->where('locale', 'es'));
    }

    public function test_the_owner_signs_in_and_lands_in_the_editor(): void
    {
        $admin = $this->userWith(Role::ADMIN);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect('/editor');

        $this->assertAuthenticatedAs($admin);

        $this->get('/editor')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('editor/Home'));
    }

    public function test_a_reader_signs_in_and_lands_in_their_guides(): void
    {
        $reader = $this->userWith(Role::READER);

        $this->post('/login', ['email' => $reader->email, 'password' => 'password'])
            ->assertRedirect('/my-guides');

        $this->assertAuthenticatedAs($reader);
    }

    public function test_a_wrong_password_is_refused_on_the_email_field(): void
    {
        $admin = $this->userWith(Role::ADMIN);

        $this->post('/login', ['email' => $admin->email, 'password' => 'not-the-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_the_editor_refuses_at_the_route_whoever_got_past_sign_in(): void
    {
        // A guest is sent to the sign-in.
        $this->get('/editor')->assertRedirect('/login');

        // A reader's session meets the role gate.
        $this->actingAs($this->userWith(Role::READER))
            ->get('/editor')
            ->assertForbidden();
    }

    public function test_signing_out_works_on_the_guide_host(): void
    {
        $this->actingAs($this->userWith(Role::ADMIN))
            ->post('/logout')
            ->assertRedirect();

        $this->assertGuest();
    }

    public function test_each_host_keeps_its_own_session(): void
    {
        // A session cookie with a `Domain` would reach every subdomain of it, the studio's
        // included. Host-only, with no domain, keeps it Arcadia's.
        $cookie = collect($this->get('/login')->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));

        $this->assertNotNull($cookie, 'No session cookie.');
        $this->assertEmpty($cookie->getDomain(), 'The session cookie is shared across hosts.');
    }

    public function test_a_signed_in_owner_at_the_sign_in_goes_on_to_the_editor(): void
    {
        $this->actingAs($this->userWith(Role::ADMIN))
            ->get('/login')
            ->assertRedirect('/editor');
    }

    public function test_two_factor_is_not_offered(): void
    {
        $this->get('/two-factor-challenge')->assertNotFound();
    }
}
