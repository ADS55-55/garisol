<?php

namespace Tests\Feature;

use App\Enums\ApprovalType;
use App\Enums\LeadStatus;
use App\Enums\UserType;
use App\Livewire\Portal\PortalCustomersPage;
use App\Livewire\Portal\PortalOrderCreate;
use App\Models\ApprovalRequest;
use App\Models\Lead;
use App\Models\PaymentTerm;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\CreatesGarrisolWorld;
use Tests\TestCase;

class PortalCustomerBooksTest extends TestCase
{
    use CreatesGarrisolWorld;
    use RefreshDatabase;

    public function test_portal_customers_page_splits_leads_crm_and_main_book(): void
    {
        $this->seedFoundation();
        $agent = $this->makeUser(UserType::AGENT, 'agent-books@test.in');

        $lead = Lead::withoutEvents(fn () => Lead::create([
            'company_name' => 'Lead Mills',
            'contact_name' => 'Ravi',
            'phone' => '9000000101',
            'city' => 'Erode',
            'met_by_id' => $agent->id,
            'status' => LeadStatus::OPEN,
        ]));

        $crm = $this->makeCustomer($agent);
        $crm->update([
            'name' => 'CRM Dye House',
            'in_main_book' => false,
            'payment_term_id' => PaymentTerm::query()->where('advance_pct', '>=', 100)->value('id'),
        ]);

        $main = $this->makeCustomer($agent);
        $main->update(['name' => 'Main Book Mills', 'in_main_book' => true]);

        Livewire::actingAs($agent)
            ->test(PortalCustomersPage::class)
            ->assertSee('Leads')
            ->assertSee('My CRM customers')
            ->assertSee('Customers')
            ->assertSee('Lead Mills')
            ->assertDontSee('CRM Dye House')
            ->assertDontSee('Main Book Mills')
            ->call('setBook', 'crm')
            ->assertSee('CRM Dye House')
            ->assertSee('100% advance')
            ->assertDontSee('Lead Mills')
            ->assertDontSee('Main Book Mills')
            ->call('setBook', 'customers')
            ->assertSee('Main Book Mills')
            ->assertDontSee('Lead Mills')
            ->assertDontSee('CRM Dye House');

        $this->assertTrue($lead->exists);
    }

    public function test_crm_customer_without_full_advance_cannot_place_an_order(): void
    {
        $this->seedFoundation();
        $agent = $this->makeUser(UserType::AGENT, 'agent-crm-order@test.in');
        $customer = $this->makeCustomer($agent, 500000);
        $customer->update(['in_main_book' => false]);
        $product = $this->makeProduct(standard: 100, floor: 80);

        $this->assertFalse($customer->fresh()->canPlaceOrder());
        $this->assertFalse(PaymentTerm::query()->whereKey($customer->payment_term_id)->where('advance_pct', '>=', 100)->exists());

        try {
            app(OrderService::class)->place([
                'customer_id' => $customer->id,
                'order_date' => now()->toDateString(),
                'lines' => [[
                    'product_id' => $product->id,
                    'qty' => 1,
                    'rate' => 101,
                    'uom' => 'KG',
                ]],
            ], $agent);
            $this->fail('CRM customer without 100% advance should not place an order.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('100% advance', $e->errors()['customer_id'][0] ?? '');
        }

        Livewire::actingAs($agent)
            ->withQueryParams(['customer' => $customer->id])
            ->test(PortalOrderCreate::class)
            ->assertSet('customerId', null);
    }

    public function test_crm_customer_on_full_advance_can_place_an_order(): void
    {
        $this->seedFoundation();
        $agent = $this->makeUser(UserType::AGENT, 'agent-crm-ok@test.in');
        $customer = $this->makeCustomer($agent, 500000);
        $customer->update([
            'in_main_book' => false,
            'payment_term_id' => PaymentTerm::query()->where('advance_pct', '>=', 100)->value('id'),
        ]);
        $product = $this->makeProduct(standard: 100, floor: 80);

        $this->assertTrue($customer->fresh()->canPlaceOrder());

        $order = app(OrderService::class)->place([
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'qty' => 1,
                'rate' => 101,
                'uom' => 'KG',
            ]],
        ], $agent);

        $this->assertNotNull($order->id);
    }

    public function test_request_as_customer_opens_l1_approval(): void
    {
        $this->seedFoundation();
        $agent = $this->makeUser(UserType::AGENT, 'agent-request@test.in');
        $customer = $this->makeCustomer($agent);
        $customer->update([
            'name' => 'Ready For Main Book',
            'in_main_book' => false,
            'payment_term_id' => PaymentTerm::query()->where('advance_pct', '>=', 100)->value('id'),
        ]);

        Livewire::actingAs($agent)
            ->withQueryParams(['book' => 'crm'])
            ->test(PortalCustomersPage::class)
            ->assertSee('Request as customer')
            ->call('convert', $customer->id)
            ->assertSee('sent to L1');

        $this->assertTrue(
            ApprovalRequest::query()
                ->where('type', ApprovalType::NEW_CUSTOMER)
                ->where('entity_id', $customer->id)
                ->where('requested_by_id', $agent->id)
                ->exists()
        );
        $this->assertFalse($customer->fresh()->in_main_book);
    }
}
