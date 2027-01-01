<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Service;
use App\Models\SmsCampaign;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientDeleteTest extends TestCase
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

    private function service(string $status): Service
    {
        return Service::create(['user_id' => $this->client->id, 'product_id' => Product::first()->id, 'billing_cycle' => 'yearly', 'price' => 999, 'status' => $status]);
    }

    public function test_admin_deletes_a_client_with_their_records_and_nobody_elses(): void
    {
        $other = User::factory()->create();
        foreach ([$this->client, $other] as $user) {
            $invoice = Invoice::create(['user_id' => $user->id, 'number' => 'T-'.$user->id, 'status' => 'paid', 'issue_date' => today(), 'due_date' => today(), 'subtotal' => 750, 'total' => 750, 'paid_at' => now()]);
            Payment::create(['invoice_id' => $invoice->id, 'user_id' => $user->id, 'gateway' => 'manual', 'amount' => 750, 'status' => 'completed']);
            Ticket::create(['user_id' => $user->id, 'subject' => 'Help']);
        }
        $this->service('cancelled');

        $this->actingAs($this->admin)->get(route('admin.clients'))->assertSee(route('admin.clients.delete', $this->client));
        $this->get(route('admin.clients.show', $this->client))->assertSee(route('admin.clients.delete', $this->client));
        $this->get(route('admin.clients.delete', $this->client))->assertOk()->assertSee('750.00')->assertSee('হ্যাঁ, ডিলিট করুন');
        $this->assertModelExists($this->client);

        $this->post(route('admin.clients.destroy', $this->client))->assertRedirect(route('admin.clients'));
        $this->assertModelMissing($this->client);
        $this->assertSame([$other->id], Invoice::pluck('user_id')->all());
        $this->assertSame([$other->id], Payment::pluck('user_id')->all());
        $this->assertSame([$other->id], Ticket::pluck('user_id')->all());
        $this->assertSame(0, Service::count());
    }

    public function test_a_client_with_something_still_running_is_kept(): void
    {
        $service = $this->service('suspended');
        $domain = Domain::create(['user_id' => $this->client->id, 'domain' => 'rahim.com', 'status' => 'active', 'recurring_amount' => 1650]);
        $campaign = SmsCampaign::create(['user_id' => $this->client->id, 'token' => 'abc', 'name' => 'Eid', 'type' => 'text', 'source' => 'web', 'message' => 'Hi', 'status' => 'pending', 'total' => 1, 'cost' => 0]);
        $page = route('admin.clients.delete', $this->client);

        $this->actingAs($this->admin)->get($page)->assertOk()
            ->assertSee(route('admin.services.show', $service))->assertSee(route('admin.domains.show', $domain))
            ->assertSee(route('admin.sms.campaigns.show', $campaign))->assertDontSee('হ্যাঁ, ডিলিট করুন');

        $this->post(route('admin.clients.destroy', $this->client))->assertRedirect($page)->assertSessionHas('err');
        $domain->update(['status' => 'expired']);
        $campaign->update(['status' => 'completed']);
        // Cancelled in billing only: the cPanel account is still on the server.
        $service->forceFill(['status' => 'cancelled', 'username' => 'rahim'])->save();
        $this->post(route('admin.clients.destroy', $this->client))->assertRedirect($page);
        $this->assertModelExists($this->client);

        $service->forceFill(['username' => null])->save();
        $this->post(route('admin.clients.destroy', $this->client))->assertRedirect(route('admin.clients'));
        $this->assertModelMissing($this->client);
    }

    public function test_only_clients_can_be_deleted_and_only_by_an_admin(): void
    {
        $this->actingAs($this->client)->post(route('admin.clients.destroy', User::factory()->create()))->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.clients.delete', $this->admin))->assertNotFound();
        $this->post(route('admin.clients.destroy', $this->admin))->assertNotFound();
        $this->assertSame(3, User::count());
    }
}
