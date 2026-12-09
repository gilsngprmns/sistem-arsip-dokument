<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_indonesian_is_the_default_locale_and_is_shared_with_inertia(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('<html lang="id">', false);
        $response->assertInertia(fn ($page) => $page->where('locale', 'id')->where('supportedLocales', ['id', 'en']));
    }

    public function test_english_locale_persists_across_redirects_and_is_shared_with_inertia(): void
    {
        $this->from('/login')->post(route('locale.update'), ['locale' => 'en'])->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertInertia(fn ($page) => $page->where('locale', 'en'));
    }

    public function test_unsupported_locale_is_rejected_without_changing_the_saved_locale(): void
    {
        $this->withSession(['locale' => 'en'])
            ->from('/login')
            ->post(route('locale.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');

        $this->get('/login')->assertInertia(fn ($page) => $page->where('locale', 'en'));
    }

    public function test_invalid_locale_in_session_falls_back_to_indonesian(): void
    {
        $this->withSession(['locale' => 'fr'])
            ->get('/login')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('locale', 'id'))
            ->assertSessionHas('locale', 'id');
    }

    public function test_locale_is_preserved_when_login_regenerates_and_logout_invalidates_session(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->withSession(['locale' => 'en'])
            ->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('locale', 'en'));

        $this->post(route('logout'))
            ->assertRedirect('/');

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('locale', 'en'));
    }

    public function test_locale_selection_does_not_authenticate_the_user_or_change_access(): void
    {
        $this->from('/login')->post(route('locale.update'), ['locale' => 'en'])->assertRedirect('/login');
        $this->assertGuest();

        $staff = User::factory()->create(['role' => 'staf']);
        $this->actingAs($staff)->post(route('locale.update'), ['locale' => 'en'])->assertRedirect();
        $this->actingAs($staff)->get(route('users.index'))->assertForbidden();
    }

    public function test_backend_validation_messages_follow_the_selected_locale(): void
    {
        $this->withSession(['locale' => 'id'])
            ->from('/login')
            ->post(route('login'), ['email' => '', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);
        $indonesianError = session('errors')->getBag('default')->first('email');
        $this->assertSame('Email wajib diisi.', $indonesianError);

        $this->withSession(['locale' => 'en'])
            ->from('/login')
            ->post(route('login'), ['email' => '', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);
        $englishError = session('errors')->getBag('default')->first('email');
        $this->assertSame('The Email address field is required.', $englishError);
    }
}
