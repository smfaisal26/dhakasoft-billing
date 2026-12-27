<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\ClientMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientMenuTest extends TestCase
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

    /** @param list<string> $menus */
    private function give(array $menus, string $mode = 'own'): void
    {
        $this->actingAs($this->admin)->post(route('admin.clients.menus', $this->client), ['mode' => $mode, 'menus' => $menus])->assertSessionHas('ok');
        $this->client = $this->client->fresh();
    }

    public function test_client_gets_every_menu_except_sms_by_default(): void
    {
        $page = $this->actingAs($this->client)->get(route('client.dashboard'))->assertOk();
        foreach (ClientMenu::ITEMS as $key => $item) {
            $key === ClientMenu::SMS ? $page->assertDontSee($item['label']) : $page->assertSee($item['label']);
        }
        $this->get(route('home'))->assertOk();
    }

    public function test_client_sees_and_opens_only_the_menus_the_admin_selected(): void
    {
        $this->give(['services', 'sms']);
        $product = Product::first();

        $this->actingAs($this->client)->get(route('client.dashboard'))->assertOk()
            ->assertSee(route('client.services'))->assertSee(route('client.sms.index'))
            ->assertDontSee(route('client.domains'))->assertDontSee(route('client.tickets'))
            ->assertDontSee(route('client.invoices'))->assertDontSee(route('domains.search'))->assertDontSee('নতুন অর্ডার');
        $this->get(route('client.services'))->assertOk();
        $this->get(route('client.sms.index'))->assertOk();
        foreach (['client.domains', 'client.tickets', 'client.tickets.create', 'client.invoices', 'domains.search', 'home'] as $closed) {
            $this->get(route($closed))->assertRedirect(route('client.dashboard'));
        }
        $this->get(route('packages', 'hosting'))->assertRedirect(route('client.dashboard'));
        $this->get(route('client.order', $product))->assertRedirect(route('client.dashboard'));
        $this->post(route('client.order', $product), ['billing_cycle' => 'monthly', 'domain' => 'rahim.com'])->assertForbidden();
        $this->post(route('client.domains.order'), ['domain' => 'rahim.com', 'years' => 1])->assertForbidden();
        $this->post(route('client.tickets.store'), [])->assertForbidden();
        $this->assertSame(0, Invoice::count());
    }

    public function test_client_can_still_open_an_invoice_to_pay_without_the_invoice_menu(): void
    {
        $invoice = Invoice::create(['number' => 'INV-1', 'user_id' => $this->client->id, 'status' => 'unpaid', 'subtotal' => 100, 'total' => 100, 'issue_date' => today(), 'due_date' => today()]);
        $this->give([]);

        $this->actingAs($this->client)->get(route('client.dashboard'))->assertSee(route('client.invoices.show', $invoice));
        $this->get(route('client.invoices.show', $invoice))->assertOk();
    }

    public function test_menus_for_everyone_apply_until_a_client_gets_their_own(): void
    {
        $this->actingAs($this->admin)->post(route('admin.menus.defaults'), ['menus' => ['invoices', 'sms']])->assertSessionHas('ok');
        $this->assertSame('1', Setting::get('sms_enabled'));
        $this->assertTrue($this->client->hasMenu('invoices') && $this->client->hasMenu('sms'));
        $this->assertFalse($this->client->hasMenu('tickets'));

        $this->give(['tickets']);
        $this->assertTrue($this->client->hasMenu('tickets'));
        $this->assertFalse($this->client->hasMenu('invoices') || $this->client->hasMenu('sms'));

        $this->give([], 'default');
        $this->assertFalse($this->client->hasOwnMenus() || $this->client->hasMenu('tickets'));
        $this->assertTrue($this->client->hasMenu('invoices'));
    }

    public function test_only_admin_changes_menus_and_admin_and_guest_pages_stay_open(): void
    {
        $this->post(route('admin.menus.defaults'), [])->assertRedirect(route('login'));
        $this->actingAs($this->client)->post(route('admin.clients.menus', $this->client), ['mode' => 'own'])->assertForbidden();
        $this->actingAs($this->admin)->post(route('admin.menus.defaults'), ['menus' => ['unknown']])->assertSessionHasErrors('menus.0');
        $this->post(route('admin.menus.defaults'), [])->assertSessionHas('ok');

        $this->get(route('client.tickets'))->assertOk();
        $this->get(route('admin.menus'))->assertOk()->assertSee('Rahim');
        $this->get(route('admin.clients.show', $this->client))->assertOk();
        auth()->logout();
        $this->get(route('home'))->assertOk()->assertSee(route('domains.search'));
    }
}
