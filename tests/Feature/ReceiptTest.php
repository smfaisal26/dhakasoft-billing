<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use App\Services\AmountInWords;
use App\Services\Billing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('role', 'admin')->first();
        $this->client = User::create(['name' => 'Rahim', 'email' => 'rahim@test.com', 'phone' => '01711111111', 'password' => 'password123']);
    }

    private function invoice(float $amount): Invoice
    {
        return app(Billing::class)->createInvoice($this->client, [['description' => 'Website design', 'amount' => $amount]], today());
    }

    private function pay(Invoice $invoice, float $amount, string $trxId): void
    {
        $this->actingAs($this->admin)->post(route('admin.invoices.pay', $invoice), ['amount' => $amount, 'method' => 'bKash', 'trx_id' => $trxId])->assertRedirect();
    }

    public function test_receipt_opens_only_once_the_invoice_is_fully_paid(): void
    {
        Carbon::setTestNow('2026-12-27');
        $invoice = $this->invoice(1500);
        $receipt = route('client.invoices.receipt', $invoice);

        $this->pay($invoice, 500, 'TRX1');
        $this->actingAs($this->client)->get($receipt)->assertNotFound();
        $this->actingAs($this->client)->get(route('client.invoices.show', $invoice))->assertDontSee($receipt);

        $this->pay($invoice, 1000, 'TRX2');
        $this->actingAs($this->client)->get(route('client.invoices.show', $invoice))->assertSee($receipt);
        $this->actingAs($this->client)->get(route('client.invoices'))->assertSee($receipt);
        $this->actingAs($this->client)->get($receipt)->assertOk()
            ->assertSeeInOrder([$invoice->fresh()->receiptNumber(), 'Rahim', '1,500.00', 'One thousand five hundred taka only', 'Website design', 'TRX1', 'TRX2'])
            ->assertDontSee('(admin)');
        $this->actingAs($this->admin)->get(route('admin.invoices.receipt', $invoice))->assertOk();
    }

    public function test_client_cannot_open_another_clients_receipt(): void
    {
        $invoice = $this->invoice(100);
        $this->pay($invoice, 100, 'TRX1');
        $other = User::create(['name' => 'Karim', 'email' => 'karim@test.com', 'phone' => '01811111111', 'password' => 'password123']);

        $this->actingAs($other)->get(route('client.invoices.receipt', $invoice))->assertNotFound();
        $this->actingAs($other)->get(route('admin.invoices.receipt', $invoice))->assertForbidden();
    }

    public function test_free_invoice_has_no_receipt(): void
    {
        $invoice = app(Billing::class)->settleIfFree($this->invoice(0));

        $this->assertSame('paid', $invoice->status);
        $this->actingAs($this->client)->get(route('client.invoices.receipt', $invoice))->assertNotFound();
    }

    #[DataProvider('amounts')]
    public function test_amount_in_words(string $amount, string $words): void
    {
        $this->assertSame($words, AmountInWords::taka($amount));
    }

    /** @return list<array{string, string}> */
    public static function amounts(): array
    {
        return [
            ['0.50', 'Zero taka and fifty paisa only'],
            ['299.00', 'Two hundred ninety-nine taka only'],
            ['100000.00', 'One lakh taka only'],
            ['12345678.09', 'One crore twenty-three lakh forty-five thousand six hundred seventy-eight taka and nine paisa only'],
        ];
    }
}
