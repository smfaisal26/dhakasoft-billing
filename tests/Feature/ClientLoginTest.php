<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientLoginTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('role', 'admin')->first();
        $this->client = User::factory()->create(['name' => 'Rahim']);
    }

    public function test_admin_opens_a_client_panel_and_comes_back(): void
    {
        $this->actingAs($this->admin)->get(route('admin.clients'))->assertSee(route('admin.clients.login', $this->client));
        $this->get(route('admin.clients.show', $this->client))->assertSee(route('admin.clients.login', $this->client));

        $this->post(route('admin.clients.login', $this->client))->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticatedAs($this->client);
        $this->get(route('client.dashboard'))->assertOk()->assertSee(route('client-login.stop'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('client.dashboard'));
        $this->post(route('admin.clients.login', User::factory()->create()))->assertForbidden();

        $this->post(route('client-login.stop'))->assertRedirect(route('admin.clients.show', $this->client));
        $this->assertAuthenticatedAs($this->admin);
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee(route('client-login.stop'));
    }

    public function test_only_an_admin_can_open_a_client_panel(): void
    {
        $other = User::factory()->create();
        $this->post(route('admin.clients.login', $other))->assertRedirect(route('login'));

        $this->actingAs($this->client)->post(route('admin.clients.login', $other))->assertForbidden();
        $this->post(route('client-login.stop'))->assertForbidden();
        $this->assertAuthenticatedAs($this->client);
        $this->get(route('client.dashboard'))->assertDontSee(route('client-login.stop'));
    }

    public function test_an_admin_account_cannot_be_opened(): void
    {
        $otherAdmin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($this->admin)->post(route('admin.clients.login', $otherAdmin))->assertNotFound();
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_an_admin_who_lost_access_cannot_come_back(): void
    {
        $this->actingAs($this->admin)->post(route('admin.clients.login', $this->client));
        $this->admin->update(['role' => 'client']);

        $this->post(route('client-login.stop'))->assertForbidden();
        $this->assertAuthenticatedAs($this->client);
    }

    public function test_logging_out_of_a_client_panel_keeps_the_clients_own_devices_signed_in(): void
    {
        $this->client->forceFill(['remember_token' => 'client-device'])->save();
        $this->actingAs($this->admin)->post(route('admin.clients.login', $this->client));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame('client-device', $this->client->fresh()->remember_token);
    }
}
