<?php

namespace Tests\Feature;

use App\Enums\CustomerPriceStatus;
use App\Enums\UserType;
use App\Livewire\Crm\Customer360;
use App\Livewire\Crm\OnboardingWizard;
use App\Livewire\Crm\PriceListsPage;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\PaymentTerm;
use App\Models\ProductPriceHistory;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesGarrisolWorld;
use Tests\TestCase;

class CustomerPricingTest extends TestCase
{
    use CreatesGarrisolWorld;
    use RefreshDatabase;

    public function test_master_plus_custom_stores_only_the_lines_that_differ(): void
    {
        $this->seedFoundation();
        $owner = $this->makeUser(UserType::SALES_HEAD, 'price-owner@test.in');
        $customer = $this->makeCustomer($owner);
        $kept = $this->makeProduct(120, 100);
        $changed = $this->makeProduct(120, 100);

        app(PricingService::class)->applyCustomerRates($customer, 'master_custom', [
            $changed->id => 110,
            $kept->id => '',
        ], $owner);

        $customer->refresh();
        $this->assertSame('master_custom', $customer->price_mode);
        $this->assertSame(1, CustomerPrice::query()->where('customer_id', $customer->id)->count());
        $this->assertDatabaseHas('customer_prices', [
            'customer_id' => $customer->id,
            'product_id' => $changed->id,
            'status' => CustomerPriceStatus::ACTIVE->value,
        ]);
    }

    public function test_onboarding_does_not_collect_a_customer_price_list(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::SALES_HEAD, 'price-wizard@test.in');
        $this->makeProduct();
        $term = PaymentTerm::query()->where('advance_pct', '>=', 100)->firstOrFail();

        Livewire::actingAs($user)
            ->test(OnboardingWizard::class)
            ->set('step', 2)
            ->assertSee('100% Advance')
            ->assertDontSee('Credit limit (₹)')
            ->assertDontSee('Credit period (days)')
            ->assertDontSee('C · Standard')
            ->set('form.payment_term_id', $term->id)
            ->set('form.credit_limit', 10000)
            ->set('form.credit_period_days', 30)
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('step', 3)
            ->assertSet('form.credit_limit', 0)
            ->assertSet('form.credit_period_days', 0)
            ->assertSet('form.grade_id', null)
            ->assertSee('Save as CRM customer')
            ->assertDontSee('Review')
            ->assertDontSee('Submit for approval')
            ->assertDontSee('Custom rate');
    }

    public function test_onboarding_creates_a_crm_customer_with_no_credit_or_grade(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::AGENT, 'onboard-crm@test.in');
        $term = PaymentTerm::query()->where('advance_pct', '>=', 100)->firstOrFail();

        Livewire::actingAs($user)
            ->test(OnboardingWizard::class)
            ->set('form.name', 'Advance Dye House')
            ->set('form.contact_name', 'Ravi')
            ->set('form.phone', '9000000111')
            ->set('form.city', 'Erode')
            ->set('form.state_code', '33')
            ->set('form.address', 'Peelamedu road, Erode')
            ->set('form.payment_term_id', $term->id)
            ->set('form.credit_limit', 250000)
            ->set('form.grade_id', 1)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('portal.customers', ['book' => 'crm']));

        $customer = Customer::query()->where('name', 'Advance Dye House')->firstOrFail();
        $this->assertFalse($customer->in_main_book);
        $this->assertSame(0.0, (float) $customer->credit_limit);
        $this->assertSame(0, (int) $customer->credit_period_days);
        $this->assertNull($customer->grade_id);
        $this->assertSame((int) $term->id, (int) $customer->payment_term_id);
    }

    public function test_buyer_pricing_updates_the_base_selling_price(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::SALES_HEAD, 'price-list@test.in');
        $product = $this->makeProduct(100, 80);

        Livewire::actingAs($user)
            ->test(PriceListsPage::class)
            ->assertSee('All products')
            ->assertSee('Base set')
            ->assertSee('Need a price')
            ->assertSee('Category')
            ->assertSee('Buyer base')
            ->assertSee($product->item_code)
            ->call('editMaster', $product->id)
            ->set('editPrice', '145')
            ->call('saveMaster');

        $fresh = $product->fresh();
        $this->assertSame('145.00', $fresh->standard_price);
        $this->assertSame('145.00', $fresh->floor_price);
        $this->assertTrue(ProductPriceHistory::query()->where('product_id', $product->id)->where('standard_price', 145)->exists());
    }

    public function test_customer_360_has_no_price_list_tab(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::SALES_HEAD, 'price-360@test.in');
        $customer = $this->makeCustomer($user);
        $this->makeProduct(110, 90);

        Livewire::actingAs($user)
            ->test(Customer360::class, ['customer' => $customer])
            ->assertDontSee('Price List')
            ->call('setTab', 'prices')
            ->assertSet('tab', 'overview');
    }

    public function test_request_credit_change_opens_the_form(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::SALES_HEAD, 'credit-open@test.in');
        $customer = $this->makeCustomer($user);

        Livewire::actingAs($user)
            ->test(Customer360::class, ['customer' => $customer])
            ->call('setTab', 'commercial')
            ->call('openCreditModal')
            ->assertSet('showCreditModal', true)
            ->assertSee('Submit for approval');
    }

    public function test_commercial_tab_shows_a_credit_change_that_is_waiting(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::SALES_HEAD, 'credit-wait@test.in');
        $customer = $this->makeCustomer($user);

        Livewire::actingAs($user)
            ->test(Customer360::class, ['customer' => $customer])
            ->call('setTab', 'commercial')
            ->set('creditForm.credit_limit', (float) $customer->credit_limit + 50000)
            ->set('creditForm.credit_period_days', $customer->credit_period_days)
            ->set('creditForm.payment_term_id', $customer->payment_term_id)
            ->call('submitCreditChange')
            ->assertSee('Sent for approval. Waiting.');
    }
}
