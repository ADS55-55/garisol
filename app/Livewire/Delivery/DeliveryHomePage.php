<?php

namespace App\Livewire\Delivery;

use App\Enums\DeliveryStatus;
use App\Models\Dispatch;
use App\Models\Employee;
use App\Services\DeliveryService;
use App\Services\HrService;
use App\Support\Navigation;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.delivery')]
#[Title('Deliveries')]
class DeliveryHomePage extends Component
{
    use WithFileUploads;

    public string $tab = 'today';

    public string $screen = 'list';

    public ?int $selected = null;

    public string $receiver = '';

    public string $designation = '';

    public string $handover = 'all';

    public string $remarks = '';

    public string $reason = '';

    public $proof;

    public $damage;

    public $returnSlip;

    public $failPhoto;

    public ?string $latitude = null;

    public ?string $longitude = null;

    public string $error = '';

    public bool $inbox = false;

    public function mount(HrService $hr, $dispatch = null): void
    {
        abort_unless(Auth::user() && Navigation::isDeliveryUser(Auth::user()), 403);
        $hr->ensureEmployees();
        abort_unless($this->employee(), 403, 'This login is not linked to an employee.');
        if ($dispatch) {
            $this->open((int) $dispatch);
        }
    }

    public function open(int $id): void
    {
        $this->owns($id);
        $this->selected = $id;
        $this->screen = 'detail';
        $this->error = '';
        $this->inbox = false;
    }

    public function back(): void
    {
        $this->screen = $this->screen === 'detail' || $this->screen === 'result' ? 'list' : 'detail';
        $this->error = '';
    }

    public function start(DeliveryService $deliveries): void
    {
        $deliveries->start($this->owns($this->selected), $this->employee());
    }

    public function deliver(DeliveryService $deliveries): void
    {
        $this->validate([
            'receiver' => 'required|string|max:120',
            'designation' => 'nullable|string|max:120',
            'handover' => 'required|in:all,partial',
            'remarks' => 'nullable|string|max:1000',
            'proof' => 'required|image|max:8192',
            'damage' => 'nullable|image|max:8192',
            'returnSlip' => 'nullable|image|max:8192',
        ]);
        $deliveries->deliver($this->owns($this->selected), $this->employee(), [
            'receiver_name' => $this->receiver,
            'receiver_designation' => $this->designation,
            'handover' => $this->handover,
            'remarks' => $this->remarks,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ], [
            'proof' => $this->proof,
            'damage' => $this->damage,
            'return' => $this->returnSlip,
        ]);
        $this->screen = 'result';
    }

    public function fail(DeliveryService $deliveries): void
    {
        $this->validate([
            'reason' => 'required|in:'.implode(',', DeliveryService::FAIL_REASONS),
            'remarks' => 'nullable|string|max:1000',
            'failPhoto' => 'nullable|image|max:8192',
        ]);
        $deliveries->fail(
            $this->owns($this->selected),
            $this->employee(),
            $this->reason,
            $this->remarks,
            $this->failPhoto,
            $this->latitude !== null ? (float) $this->latitude : null,
            $this->longitude !== null ? (float) $this->longitude : null,
        );
        $this->screen = 'result';
    }

    public function render()
    {
        $employee = $this->employee();
        $today = now()->toDateString();
        $base = Dispatch::query()->with(['salesOrder.customer', 'invoices', 'lines.salesOrderLine.product'])
            ->where('assigned_employee_id', $employee->id);
        $todays = (clone $base)->whereDate('scheduled_on', $today)->get();
        $rows = match ($this->tab) {
            'upcoming' => (clone $base)->whereDate('scheduled_on', '>', $today)->whereNotIn('delivery_status', [DeliveryStatus::DELIVERED, DeliveryStatus::FAILED])->orderBy('scheduled_on')->get(),
            'history' => (clone $base)->whereIn('delivery_status', [DeliveryStatus::DELIVERED, DeliveryStatus::FAILED])->latest('updated_at')->limit(40)->get(),
            default => $todays->filter(fn ($row) => ! in_array($row->delivery_status, [DeliveryStatus::DELIVERED, DeliveryStatus::FAILED], true))->values(),
        };
        $current = $this->selected ? $this->owns($this->selected)->load(['salesOrder.customer', 'invoices', 'lines.salesOrderLine.product']) : null;

        return view('livewire.delivery.home', [
            'employee' => $employee,
            'rows' => $rows,
            'current' => $current,
            'todayCount' => $todays->count(),
            'moving' => $todays->where('delivery_status', DeliveryStatus::OUT_FOR_DELIVERY)->count(),
            'done' => $todays->where('delivery_status', DeliveryStatus::DELIVERED)->count(),
            'vehicle' => $todays->first()?->vehicle_no ?: 'No vehicle',
            'notices' => Auth::user()->unreadNotifications()->latest()->limit(8)->get(),
            'reasons' => DeliveryService::FAIL_REASONS,
        ]);
    }

    private function employee(): ?Employee
    {
        return Auth::user()?->employee;
    }

    private function owns(?int $id): Dispatch
    {
        return Dispatch::query()
            ->where('assigned_employee_id', $this->employee()?->id)
            ->findOrFail($id);
    }
}
