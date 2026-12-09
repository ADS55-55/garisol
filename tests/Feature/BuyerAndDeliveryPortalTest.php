<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\DeliveryStatus;
use App\Enums\UserType;
use App\Models\Buyer;
use App\Models\Customer;
use App\Models\Dispatch;
use App\Models\Employee;
use App\Models\SalesOrder;
use App\Models\User;
use App\Services\DeliveryService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BuyerAndDeliveryPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_buyer_pages_stay_on_their_own_account(): void
    {
        $customer = Customer::query()->firstOrFail();
        $customer->forceFill([
            'buyer_password' => 'secret',
            'buyer_login_enabled' => true,
            'status' => CustomerStatus::ACTIVE,
        ])->save();

        $buyer = Buyer::query()->findOrFail($customer->id);
        $this->actingAs($buyer, 'buyer');

        $this->get(route('buyer.home'))->assertOk();

        $this->get(route('buyer.orders'))->assertOk();
        $this->get(route('buyer.orders.create'))->assertOk();
        $this->get(route('buyer.invoices'))->assertOk();
        $this->get(route('buyer.outstanding'))->assertOk()->assertSee('Payments received');
        $this->get(route('buyer.ledger'))->assertOk()->assertSee('Opening');
        $this->get(route('buyer.documents'))->assertOk()->assertSee('KYC');
        $this->get(route('buyer.products'))->assertOk();

        $own = SalesOrder::query()->where('customer_id', $customer->id)->first();
        if ($own) {
            $this->get(route('buyer.orders.show', $own))->assertOk()->assertSee('Placed')->assertSee('Delivered');
        }

        $other = SalesOrder::query()->where('customer_id', '!=', $customer->id)->first();
        if ($other) {
            $this->get(route('buyer.orders.show', $other))->assertNotFound();
        }

        $this->get(route('buyer.ledger'))->assertOk()->assertSee('Opening');
    }

    public function test_delivery_staff_see_only_their_assignments(): void
    {
        $driver = User::factory()->create(['user_type' => UserType::DELIVERY_PERSON]);
        $other = User::factory()->create(['user_type' => UserType::DELIVERY_PERSON]);
        $this->actingAs($driver)->get(route('delivery.home'))->assertOk();
        $this->actingAs($other)->get(route('delivery.home'))->assertOk();

        $mine = Employee::query()->where('user_id', $driver->id)->firstOrFail();
        $theirs = Employee::query()->where('user_id', $other->id)->firstOrFail();
        $rows = Dispatch::query()->where('status', 'POSTED')->limit(3)->get();
        $this->assertGreaterThan(0, $rows->count());

        foreach ($rows as $index => $row) {
            $row->update([
                'assigned_employee_id' => $index === 2 && $rows->count() > 2 ? $theirs->id : $mine->id,
                'delivery_status' => DeliveryStatus::ASSIGNED,
                'scheduled_on' => now()->toDateString(),
                'slot' => 'Morning',
            ]);
        }

        $page = $this->actingAs($driver)->get(route('delivery.home'));
        $page->assertOk()->assertDontSee('₹');
        $page->assertSee($rows->first()->salesOrder->customer->name);

        $this->actingAs($driver)->get(route('delivery.show', $rows->first()))
            ->assertOk()
            ->assertSee('Contact and instructions show when you start this delivery.');

        $foreign = $rows->first(fn ($row) => (int) $row->fresh()->assigned_employee_id === (int) $theirs->id) ?? $rows->first();
        if ((int) $foreign->fresh()->assigned_employee_id !== (int) $mine->id) {
            $this->actingAs($driver)->get(route('delivery.show', $foreign))->assertNotFound();
        }

        $dispatch = $rows->first()->fresh();
        app(DeliveryService::class)->start($dispatch, $mine);
        $started = $this->actingAs($driver)->get(route('delivery.show', $dispatch));
        $started->assertOk()->assertSee($dispatch->salesOrder->customer->phone);

        $file = UploadedFile::fake()->image('proof.jpg');
        app(DeliveryService::class)->deliver($dispatch->fresh(), $mine, [
            'receiver_name' => 'S. Mani',
            'handover' => 'all',
        ], ['proof' => $file]);
        $this->assertSame(DeliveryStatus::DELIVERED, $dispatch->fresh()->delivery_status);
        $this->assertSame('S. Mani', $dispatch->fresh()->receiver_name);

        $second = $rows->get(1);
        if ($second && (int) $second->fresh()->assigned_employee_id === (int) $mine->id) {
            app(DeliveryService::class)->start($second->fresh(), $mine);
            app(DeliveryService::class)->fail($second->fresh(), $mine, 'Premises closed', 'Gate shut', null, null, null);
            $this->assertSame(DeliveryStatus::FAILED, $second->fresh()->delivery_status);
        }
    }
}
