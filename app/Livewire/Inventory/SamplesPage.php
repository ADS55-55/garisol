<?php

namespace App\Livewire\Inventory;

use App\Models\Customer;
use App\Models\Document;
use App\Models\Product;
use App\Models\Sample;
use App\Models\SampleVersion;
use App\Models\TrialParameter;
use App\Models\User;
use App\Notifications\InventoryNotice;
use App\Services\Settings;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.garrisol')]
#[Title('Samples & Trials')]
class SamplesPage extends Component
{
    use WithFileUploads;

    public string $workspace = 'INVENTORY';

    public string $search = '';

    public string $flash = '';

    public bool $showReceive = false;

    public ?int $openId = null;

    public string $drawerTab = 'trials';

    public string $source = 'supplier';

    public string $partyName = '';

    public ?int $productId = null;

    public string $productName = '';

    public ?int $customerId = null;

    public string $qty = '';

    public string $unit = 'kg';

    public string $packDescription = '';

    public string $custody = '';

    public string $observations = '';

    public string $recommendation = '';

    public string $outcome = 'approve';

    public string $summary = '';

    /** @var array<int|string, string> */
    public array $scores = [];

    public $upload;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
    }

    public function openReceive(): void
    {
        abort_unless(auth()->user()->can('inventory.create'), 403);
        $this->showReceive = true;
        $this->openId = null;
    }

    public function saveReceived(): void
    {
        abort_unless(auth()->user()->can('inventory.create'), 403);
        $this->validate([
            'productName' => 'required_without:productId|nullable|string|max:180',
            'qty' => 'required|numeric|min:0.001',
        ]);

        $product = $this->productId ? Product::find($this->productId) : null;
        $customer = $this->customerId ? Customer::find($this->customerId) : null;
        $name = $product?->name ?: $this->productName;
        $year = now()->format('y');
        $seq = Sample::query()->where('sample_no', 'like', 'SMP-'.$year.'-%')->count() + 1;

        $sample = Sample::create([
            'sample_no' => sprintf('SMP-%s-%04d', $year, $seq),
            'direction' => 'received',
            'source' => $this->source,
            'product_id' => $product?->id,
            'product_name' => $name,
            'customer_id' => $customer?->id,
            'customer_name' => $customer?->name,
            'salesperson_name' => auth()->user()->name,
            'qty' => $this->qty,
            'unit' => $this->unit,
            'pack_description' => $this->packDescription ?: null,
            'custody' => $this->custody ?: null,
            'status' => 'received',
            'party' => $this->partyName ?: null,
            'version_label' => 'V1',
            'created_by' => auth()->id(),
        ]);

        SampleVersion::create([
            'sample_id' => $sample->id,
            'label' => 'V1',
            'party' => $this->partyName ?: 'Internal',
            'created_by' => auth()->id(),
        ]);

        $this->notifyManagement('Sample received', $sample->sample_no.' '.$sample->product_name.' is waiting for a trial.');
        $this->flash = $sample->sample_no.' received.';
        $this->showReceive = false;
        $this->reset(['productId', 'productName', 'customerId', 'qty', 'packDescription', 'custody', 'partyName']);
    }

    public function open(int $id): void
    {
        $this->openId = $id;
        $this->showReceive = false;
        $this->drawerTab = 'trials';
        $version = SampleVersion::query()->where('sample_id', $id)->latest('id')->first();
        $this->observations = $version?->observations ?? '';
        $this->recommendation = $version?->recommendation ?? '';
        $this->summary = $version?->summary ?? '';
        $this->outcome = $version?->outcome ?: 'approve';
        $this->scores = $version?->scores ?? [];
    }

    public function closeDrawer(): void
    {
        $this->openId = null;
    }

    public function recordResult(): void
    {
        abort_unless(auth()->user()->can('inventory.edit'), 403);
        $this->validate([
            'observations' => 'required|string|min:3',
            'recommendation' => 'required|string|min:3',
        ]);

        $sample = Sample::with('product')->findOrFail($this->openId);
        $version = SampleVersion::query()->where('sample_id', $sample->id)->latest('id')->firstOrFail();
        if ($version->locked_at) {
            $this->flash = $version->label.' is locked. Start a new version to record another result.';

            return;
        }

        $score = $this->weightedScore($sample);
        $version->update([
            'observations' => $this->observations,
            'recommendation' => $this->recommendation,
            'summary' => $this->summary,
            'outcome' => $this->outcome,
            'scores' => $this->scores,
            'score' => $score,
            'result' => in_array($this->outcome, ['approve'], true) ? 'pass' : (in_array($this->outcome, ['reject'], true) ? 'fail' : 'pending'),
            'locked_at' => now(),
        ]);

        $status = match ($this->outcome) {
            'approve' => 'done',
            'reject' => 'done',
            'retest' => 'retrial',
            'send_third_party' => 'third',
            'await_input' => 'scheduled',
            default => 'progress',
        };
        $sample->update([
            'status' => $status,
            'result' => $this->outcome === 'approve' ? 'Approved' : ($this->outcome === 'reject' ? 'Rejected' : null),
            'version_label' => $version->label,
            'closed_at' => in_array($status, ['done'], true) ? now() : null,
            'closed_by' => in_array($status, ['done'], true) ? auth()->id() : null,
        ]);

        $this->notifyManagement('Trial recorded', $sample->sample_no.' '.$version->label.' — '.$this->outcome.'.');
        $this->flash = $version->label.' locked.';
        $this->open($sample->id);
    }

    public function newVersion(): void
    {
        abort_unless(auth()->user()->can('inventory.create'), 403);
        $sample = Sample::findOrFail($this->openId);
        $latest = SampleVersion::query()->where('sample_id', $sample->id)->latest('id')->first();
        if ($latest && ! $latest->locked_at) {
            $this->flash = 'Record the current version before starting another.';

            return;
        }
        $label = $this->nextLabel($latest?->label ?? 'V1');
        SampleVersion::create([
            'sample_id' => $sample->id,
            'label' => $label,
            'party' => $latest?->party,
            'summary' => $latest ? 'Continued from '.$latest->label.'.' : null,
            'created_by' => auth()->id(),
        ]);
        $sample->update([
            'version_label' => $label,
            'status' => 'retrial',
            'result' => null,
            'closed_at' => null,
            'closed_by' => null,
        ]);
        $this->notifyManagement('Retrial created', $sample->sample_no.' moved to '.$label.'.');
        $this->open($sample->id);
    }

    public function sendThirdParty(): void
    {
        abort_unless(auth()->user()->can('inventory.edit'), 403);
        $sample = Sample::findOrFail($this->openId);
        $sample->update(['status' => 'third', 'party' => $sample->party ?: 'Third-party lab']);
        $this->flash = $sample->sample_no.' marked awaiting third party.';
    }

    public function closeAs(string $result): void
    {
        abort_unless(auth()->user()->can('inventory.approve') || auth()->user()->can('inventory.edit'), 403);
        $sample = Sample::findOrFail($this->openId);
        $sample->update([
            'status' => 'done',
            'result' => $result === 'approved' ? 'Approved' : 'Rejected',
            'closed_at' => now(),
            'closed_by' => auth()->id(),
        ]);
        $this->notifyManagement(
            $result === 'approved' ? 'Sample approved' : 'Sample rejected',
            $sample->sample_no.' '.$sample->product_name.' closed as '.$sample->result.'.',
        );
        $this->flash = $sample->sample_no.' closed as '.$sample->result.'.';
        $this->open($sample->id);
    }

    public function saveUpload(): void
    {
        abort_unless(auth()->user()->can('inventory.create'), 403);
        $this->validate(['upload' => 'required|file|max:20480']);
        $sample = Sample::findOrFail($this->openId);
        $path = $this->upload->store('documents');
        Document::create([
            'documentable_type' => Sample::class,
            'documentable_id' => $sample->id,
            'label' => $this->upload->getClientOriginalName(),
            'path' => $path,
            'original_name' => $this->upload->getClientOriginalName(),
            'uploaded_by' => auth()->id(),
        ]);
        $this->upload = null;
        $this->drawerTab = 'docs';
        $this->flash = 'File attached to '.$sample->sample_no.'.';
    }

    public function render()
    {
        $rules = app(Settings::class)->inventory();
        $term = trim($this->search);
        $samples = Sample::query()
            ->with(['versions.author', 'documents', 'product'])
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.$term.'%';
                $q->where(fn ($inner) => $inner->where('sample_no', 'like', $like)
                    ->orWhere('product_name', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('salesperson_name', 'like', $like));
            })
            ->latest()
            ->get();

        $open = $this->openId ? $samples->firstWhere('id', $this->openId) : null;
        if ($this->openId && ! $open) {
            $open = Sample::with(['versions.author', 'documents', 'product'])->find($this->openId);
        }

        $parameters = collect();
        if ($open?->product?->category_id) {
            $parameters = TrialParameter::query()
                ->where('category_id', $open->product->category_id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        $columns = [
            'received' => ['Received · trial pending', 'var(--warning)'],
            'scheduled' => ['Trial scheduled', 'var(--info)'],
            'progress' => ['In progress', 'var(--ok)'],
            'third' => ['Awaiting third party', 'var(--info)'],
            'retrial' => ['Retrial required', 'var(--danger)'],
            'done' => ['Completed', 'var(--quiet)'],
        ];

        return view('livewire.inventory.samples-page', [
            'samples' => $samples,
            'columns' => $columns,
            'openSample' => $open,
            'parameters' => $parameters,
            'products' => Product::query()->where('is_active', true)->orderBy('name')->limit(200)->get(),
            'customers' => Customer::query()->orderBy('name')->limit(200)->get(),
            'sampleDays' => (int) $rules['sample_no_trial_days'],
            'weighted' => $open ? $this->weightedScore($open) : null,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Samples & Trials']);
    }

    private function weightedScore(Sample $sample): ?float
    {
        if ($this->scores === []) {
            return null;
        }
        $parameters = TrialParameter::query()
            ->where('category_id', $sample->product?->category_id)
            ->where('is_active', true)
            ->get();
        if ($parameters->isEmpty()) {
            return null;
        }
        $weight = 0.0;
        $total = 0.0;
        foreach ($parameters as $parameter) {
            $value = $this->scores[$parameter->id] ?? null;
            if ($value === null || $value === '' || ! is_numeric($value)) {
                continue;
            }
            $w = (float) $parameter->weight_percent;
            $weight += $w;
            $total += ((float) $value) * $w;
        }

        return $weight > 0 ? round($total / $weight, 2) : null;
    }

    private function nextLabel(string $label): string
    {
        if (preg_match('/\.(\d+)$/', $label, $m)) {
            return preg_replace('/\.\d+$/', '.'.((int) $m[1] + 1), $label) ?: $label.'.1';
        }

        return $label.'.1';
    }

    private function notifyManagement(string $title, string $message): void
    {
        try {
            User::role('MANAGEMENT')->get()->each(function (User $user) use ($title, $message) {
                $user->notify(new InventoryNotice($title, $message, route('inv.samples')));
            });
        } catch (\Throwable) {
            // A missing role should not block the sample.
        }
    }
}
