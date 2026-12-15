<?php

namespace Tests\Feature;

use App\Enums\CustomerPriceStatus;
use App\Enums\UserType;
use App\Livewire\Crm\Customer360;
use App\Livewire\Crm\OnboardingWizard;
use App\Livewire\Crm\PriceListsPage;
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

    public function test_custom_onboarding_requires_a_rate_on_every_product(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::SALES_HEAD, 'price-wizard@test.in');
        $this->makeProduct();
        $term = PaymentTerm::query()->firstOrFail();

        Livewire::actingAs($user)
            ->test(OnboardingWizard::class)
            ->set('step', 2)
            ->set('form.payment_term_id', $term->id)
            ->set('form.credit_limit', 10000)
            ->set('form.credit_period_days', 30)
            ->set('form.price_mode', 'custom')
            ->call('nextStep')
            ->assertHasErrors('form.price_rates')
            ->assertSet('step', 2);
    }

    public function test_price_list_updates_the_master_rate(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::SALES_HEAD, 'price-list@test.in');
        $product = $this->makeProduct(100, 80);

        Livewire::actingAs($user)
            ->test(PriceListsPage::class)
            ->assertSee('Master rates')
            ->assertSee($product->item_code)
            ->call('editMaster', $product->id)
            ->set('editPrice', '145')
            ->call('saveMaster');

        $this->assertSame('145.00', $product->fresh()->standard_price);
        $this->assertTrue(ProductPriceHistory::query()->where('product_id', $product->id)->where('standard_price', 145)->exists());
    }

    public function test_customer_price_list_shows_every_master_product(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::SALES_HEAD, 'price-360@test.in');
        $customer = $this->makeCustomer($user);
        $product = $this->makeProduct(110, 90);

        Livewire::actingAs($user)
            ->test(Customer360::class, ['customer' => $customer])
            ->call('setTab', 'prices')
            ->assertSee($product->item_code)
            ->assertSee('Master rate')
            ->assertSee('Category');
    }

    public function test_customer_rate_mode_stays_until_it_is_changed(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::SALES_HEAD, 'price-mode@test.in');
        $customer = $this->makeCustomer($user);

        Livewire::actingAs($user)
            ->test(PriceListsPage::class)
            ->set('scope', 'customers')
            ->call('setCustomerMode', $customer->id, 'master_custom');

        $this->assertSame('master_custom', $customer->fresh()->price_mode);

        Livewire::actingAs($user)
            ->test(Customer360::class, ['customer' => $customer->fresh()])
            ->call('setTab', 'prices')
            ->call('setPriceMode', 'custom');

        $this->assertSame('custom', $customer->fresh()->price_mode);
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
