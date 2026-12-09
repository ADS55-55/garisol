<?php

namespace App\Livewire\Crm;

use App\Http\Requests\Crm\StoreBuyerLoginRequest;
use App\Models\Customer;
use App\Models\CustomerUpload;
use App\Services\AuditService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Customer login')]
class CustomerBuyerLoginPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'CRM';

    public Customer $customer;

    public string $password = '';

    public string $password_confirmation = '';

    public string $flash = '';

    public string $deliveryInstructions = '';

    public function mount(Customer $customer): void
    {
        $this->authorize('view', $customer);
        $this->customer = $customer->loadMissing('owner');
        $this->deliveryInstructions = (string) $customer->delivery_instructions;
    }

    public function save(AuditService $audit): void
    {
        $this->authorize('view', $this->customer);

        $validated = Validator::make(
            [
                'password' => $this->password,
                'password_confirmation' => $this->password_confirmation,
            ],
            (new StoreBuyerLoginRequest)->rules(),
            (new StoreBuyerLoginRequest)->messages(),
        )->validate();

        $wasEnabled = $this->customer->hasBuyerLogin();

        $this->customer->forceFill([
            'buyer_password' => $validated['password'],
            'buyer_login_enabled' => true,
            'buyer_login_enabled_at' => $this->customer->buyer_login_enabled_at ?? now(),
        ])->save();

        $this->customer->refresh();

        $audit->logModel(
            $wasEnabled ? 'buyer_login.reset' : 'buyer_login.create',
            $this->customer,
            before: ['buyer_login_enabled' => $wasEnabled],
            after: [
                'buyer_login_enabled' => true,
                'buyer_username' => $this->customer->customer_code,
            ],
        );

        $this->password = '';
        $this->password_confirmation = '';
        $this->flash = $wasEnabled
            ? 'Buyer password updated. Share the new password with the customer.'
            : 'Customer login created. They can sign in at /buyer/login with code '.$this->customer->customer_code.'.';
    }

    public function disableLogin(AuditService $audit): void
    {
        $this->authorize('view', $this->customer);

        if (! $this->customer->hasBuyerLogin()) {
            return;
        }

        $this->customer->forceFill([
            'buyer_login_enabled' => false,
            'buyer_password' => null,
        ])->save();

        $this->customer->refresh();

        $audit->logModel(
            'buyer_login.disable',
            $this->customer,
            before: ['buyer_login_enabled' => true],
            after: ['buyer_login_enabled' => false],
        );

        $this->flash = 'Buyer login disabled for this customer.';
    }

    public function saveInstructions(): void
    {
        $this->authorize('view', $this->customer);
        $this->customer->update(['delivery_instructions' => $this->deliveryInstructions]);
        $this->flash = 'Delivery instructions saved.';
    }

    public function verifyUpload(int $id): void
    {
        $this->authorize('view', $this->customer);
        $upload = CustomerUpload::query()->where('customer_id', $this->customer->id)->findOrFail($id);
        $upload->update(['status' => 'verified', 'verified_by' => auth()->id(), 'verified_at' => now()]);
        $this->flash = 'Document verified.';
    }

    public function render()
    {
        return view('livewire.crm.customer-buyer-login-page', [
            'uploads' => CustomerUpload::query()->where('customer_id', $this->customer->id)->latest()->get(),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Customer login',
        ]);
    }
}
