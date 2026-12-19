<?php

namespace App\Livewire\Inventory;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\StockBatchStatus;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Product;
use App\Models\Sample;
use App\Models\SampleVersion;
use App\Models\StockBatch;
use App\Models\TrialParameter;
use App\Models\User;
use App\Notifications\InventoryNotice;
use App\Services\ApprovalService;
use App\Services\Settings;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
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

    public string $board = 'requests';

    #[Url(as: 'status', except: '', history: true)]
    public string $status = '';

    public string $partyFilter = '';

    public ?int $approveId = null;

    public string $approveQty = '';

    /** @var array<int|string, string> */
    public array $approveQtys = [];

    public string $approveNote = '';

    public bool $showReceive = false;

    public bool $showIssue = false;

    public ?int $issueCustomerId = null;

    public ?int $issueProductId = null;

    public ?int $issueBatchId = null;

    public string $issueQty = '';

    public string $issueNote = '';

    public ?int $closeId = null;

    public string $closeRemarks = '';

    public string $closeConverted = '';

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
        if (request()->routeIs('inv.samples.issued')) {
            $this->redirect(route('inv.samples', ['status' => request('status', 'approved')]), navigate: true);

            return;
        }
        $this->board = 'requests';
        if (session()->has('sample_flash')) {
            $this->flash = (string) session('sample_flash');
        }
        if ($this->status === '') {
            $this->status = $this->board === 'issued' ? 'sampling' : 'pending';
        }
    }

    #[On('sample-requested')]
    public function onSampleRequested(int $sampleId = 0, string $sampleNo = ''): void
    {
        $this->flash = ($sampleNo !== '' ? $sampleNo.' is waiting for approval.' : 'Sample request sent.')
            .' Stock is not issued yet.';
    }

    public function updatedIssueProductId(): void
    {
        $this->issueBatchId = null;
    }

    public function setStatus(string $status): void
    {
        $allowed = $this->board === 'issued'
            ? ['sampling', 'given', 'closed']
            : ['pending', 'approved', 'rejected'];
        $this->status = in_array($status, $allowed, true) ? $status : $allowed[0];
    }

    public function openApprove(int $id): void
    {
        $sample = Sample::findOrFail($id);
        abort_unless($sample->status === 'pending_approval', 422);
        $this->authorizeApprove($this->approvalFor($sample));
        $this->approveId = $sample->id;
        $this->approveQtys = $sample->groupLines()
            ->where('status', 'pending_approval')
            ->mapWithKeys(fn (Sample $line) => [
                $line->id => rtrim(rtrim(number_format((float) $line->qty, 3, '.', ''), '0'), '.'),
            ])
            ->all();
        $this->approveQty = (string) ($this->approveQtys[$sample->id] ?? '');
        $this->approveNote = '';
        $this->closeId = null;
    }

    public function confirmApprove(ApprovalService $approvals): void
    {
        $sample = Sample::findOrFail($this->approveId);
        $lines = $sample->groupLines()->where('status', 'pending_approval');
        abort_unless($lines->isNotEmpty(), 422, 'Nothing left to approve.');

        $this->validate([
            'approveQtys' => ['required', 'array'],
            'approveQtys.*' => ['required', 'numeric', 'gt:0'],
        ], [
            'approveQtys.*.required' => 'Enter the quantity to issue.',
            'approveQtys.*.gt' => 'Enter the quantity to issue.',
        ]);

        $actor = auth()->user();
        $note = $this->approveNote !== '' ? $this->approveNote : null;
        $issued = 0;
        $waiting = 0;

        foreach ($lines as $line) {
            $request = $this->approvalFor($line);
            abort_unless($request, 422, 'No approval request for this sample.');
            $this->authorizeApprove($request);
            $qty = (float) ($this->approveQtys[$line->id] ?? $line->qty);
            $mods = ['qty' => $qty];

            if ($request->status === ApprovalStatus::PENDING_L1) {
                $request = $approvals->approveL1($request, $actor, $note, $mods);
                $request = $request->fresh();
                if ($request->status === ApprovalStatus::PENDING_L2 && $actor->can('approveL2', $request)) {
                    $approvals->approveL2($request, $actor, $note, $mods);
                }
            } elseif ($request->status === ApprovalStatus::PENDING_L2) {
                $approvals->approveL2($request, $actor, $note, $mods);
            }

            $fresh = $request->fresh();
            if ($fresh?->status === ApprovalStatus::APPROVED) {
                $issued++;
            } else {
                $waiting++;
            }
        }

        $this->flash = $issued
            ? ($issued === 1 ? $sample->sample_no.' approved and issued.' : $issued.' chemicals approved and issued.')
            : ($waiting ? 'Approved. Waiting on the next level.' : 'Nothing issued.');
        $this->approveId = null;
        $this->approveQty = '';
        $this->approveQtys = [];
        $this->approveNote = '';
    }

    public function confirmReject(ApprovalService $approvals): void
    {
        $sample = Sample::findOrFail($this->approveId);
        $lines = $sample->groupLines()->where('status', 'pending_approval');
        abort_unless($lines->isNotEmpty(), 422, 'Nothing left to reject.');

        $this->validate([
            'approveNote' => ['required', 'string', 'max:1000'],
        ], [
            'approveNote.required' => 'Say why you are rejecting this.',
        ]);

        foreach ($lines as $line) {
            $request = $this->approvalFor($line);
            abort_unless($request, 422, 'No approval request for this sample.');
            $this->authorizeApprove($request);
            $approvals->reject($request, auth()->user(), $this->approveNote);
        }

        $this->flash = $lines->count() === 1
            ? $sample->sample_no.' was rejected. Stock was not issued.'
            : $lines->count().' chemicals were rejected. Stock was not issued.';
        $this->approveId = null;
        $this->approveQty = '';
        $this->approveQtys = [];
        $this->approveNote = '';
    }

    public function startClose(int $id): void
    {
        abort_unless(auth()->user()->can('inventory.edit'), 403);
        $this->closeId = $id;
        $this->showIssue = false;
        $this->closeRemarks = '';
        $this->closeConverted = '';
    }

    public function completeSample(): void
    {
        abort_unless(auth()->user()->can('inventory.edit'), 403);
        $this->validate([
            'closeRemarks' => ['required', 'string', 'min:3'],
            'closeConverted' => ['required', 'in:yes,no'],
        ], [
            'closeRemarks.required' => 'Enter the remarks.',
            'closeConverted.required' => 'Say whether this became an order.',
        ]);

        $sample = Sample::findOrFail($this->closeId);
        $converted = $this->closeConverted === 'yes';
        $sample->update([
            'remarks' => $this->closeRemarks,
            'converted_to_order' => $converted,
            'result' => $converted ? 'Converted' : 'Not converted',
            'status' => 'done',
            'closed_at' => now(),
            'closed_by' => auth()->id(),
        ]);
        $this->flash = $sample->sample_no.' is closed.';
        $this->closeId = null;
        $this->closeRemarks = '';
        $this->closeConverted = '';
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
        $requestStatuses = ['pending_approval', 'sent_back', 'rejected'];
        $issuedStatuses = ['issued', 'done'];

        $base = Sample::query()
            ->with(['product', 'batch.location.warehouse', 'customer', 'lead'])
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.$term.'%';
                $q->where(fn ($inner) => $inner->where('sample_no', 'like', $like)
                    ->orWhere('product_name', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('salesperson_name', 'like', $like));
            })
            ->when($this->partyFilter === 'customer', fn ($q) => $q->whereNotNull('customer_id'))
            ->when($this->partyFilter === 'lead', fn ($q) => $q->whereNotNull('lead_id')->whereNull('customer_id'))
            ->with(['product', 'batch.location.warehouse', 'customer', 'lead', 'packSize']);

        $counts = [
            'pending' => (clone $base)->where('status', 'pending_approval')->count(),
            'rejected' => (clone $base)->where('status', 'rejected')->count(),
            'approved' => (clone $base)->whereIn('status', $issuedStatuses)->count(),
            'sampling' => (clone $base)->where('status', 'issued')->count(),
            'closed' => (clone $base)->where('status', 'done')->count(),
            'given' => (clone $base)->where('sample_given', true)->count(),
        ];

        $samples = (clone $base)
            ->when($this->board === 'requests', function ($q) use ($requestStatuses, $issuedStatuses) {
                if ($this->status === 'pending') {
                    $q->whereIn('status', ['pending_approval', 'sent_back']);
                } elseif ($this->status === 'rejected') {
                    $q->where('status', 'rejected');
                } elseif ($this->status === 'approved') {
                    $q->where(function ($inner) use ($issuedStatuses) {
                        $inner->whereIn('status', $issuedStatuses)->orWhere('sample_given', true);
                    });
                } else {
                    $q->where(function ($inner) use ($requestStatuses, $issuedStatuses) {
                        $inner->whereIn('status', $requestStatuses)
                            ->orWhereIn('status', $issuedStatuses)
                            ->orWhere('sample_given', true);
                    });
                }
            })
            ->when($this->board === 'issued', function ($q) use ($issuedStatuses) {
                $q->where(function ($inner) use ($issuedStatuses) {
                    $inner->whereIn('status', $issuedStatuses)
                        ->orWhere('sample_given', true);
                });
                if ($this->status === 'sampling') {
                    $q->where('status', 'issued');
                } elseif ($this->status === 'closed') {
                    $q->where('status', 'done');
                } elseif ($this->status === 'given') {
                    $q->where('sample_given', true);
                }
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

        $issueBatches = $this->issueProductId
            ? StockBatch::query()
                ->with('location.warehouse')
                ->where('product_id', $this->issueProductId)
                ->where('status', StockBatchStatus::AVAILABLE)
                ->where('qty_available', '>', 0)
                ->orderBy('expiry_date')
                ->get()
            : collect();

        return view('livewire.inventory.samples-page', [
            'samples' => $samples,
            'columns' => $columns,
            'openSample' => $open,
            'parameters' => $parameters,
            'products' => Product::query()->where('is_active', true)->orderBy('name')->limit(200)->get(),
            'customers' => Customer::query()->orderBy('name')->limit(200)->get(),
            'issueBatches' => $issueBatches,
            'sampleDays' => (int) $rules['sample_no_trial_days'],
            'weighted' => $open ? $this->weightedScore($open) : null,
            'counts' => $counts,
            'kpis' => $this->board === 'requests'
                ? [
                    ['key' => 'pending', 'label' => 'Pending', 'tone' => 'hold', 'icon' => 'file-clock', 'foot' => 'Waiting on approval', 'href' => route('inv.samples', ['status' => 'pending'])],
                    ['key' => 'approved', 'label' => 'Approved', 'tone' => 'active', 'icon' => 'badge-check', 'foot' => 'Issued to sampling', 'href' => route('inv.samples', ['status' => 'approved'])],
                    ['key' => 'rejected', 'label' => 'Rejected', 'tone' => 'blacklist', 'icon' => 'shield-off', 'foot' => 'Not issued', 'href' => route('inv.samples', ['status' => 'rejected'])],
                ]
                : [
                    ['key' => 'sampling', 'label' => 'Sampling', 'tone' => 'active', 'icon' => 'flask-conical', 'foot' => 'Out with the buyer', 'href' => route('inv.samples.issued', ['status' => 'sampling'])],
                    ['key' => 'given', 'label' => 'Sample given', 'tone' => 'all', 'icon' => 'badge-check', 'foot' => 'Marked as given', 'href' => route('inv.samples.issued', ['status' => 'given'])],
                    ['key' => 'closed', 'label' => 'Closed', 'tone' => 'hold', 'icon' => 'circle-pause', 'foot' => 'Feedback recorded', 'href' => route('inv.samples.issued', ['status' => 'closed'])],
                ],
            'closing' => $this->closeId ? Sample::find($this->closeId) : null,
            'approving' => $this->approveId
                ? Sample::query()->with(['product', 'batch.location.warehouse', 'lead', 'customer', 'packSize'])->find($this->approveId)
                : null,
            'approvingLines' => $this->approveId
                ? (Sample::find($this->approveId)?->groupLines() ?? collect())
                : collect(),
            'canApproveSamples' => auth()->user()->can('approvals.approve') || auth()->user()->can('inventory.edit'),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $this->board === 'issued' ? 'Issued samples' : 'Sample requests',
        ]);
    }

    private function approvalFor(Sample $sample): ?ApprovalRequest
    {
        return ApprovalRequest::query()
            ->where('type', ApprovalType::SAMPLE_ISSUE)
            ->where('entity_type', $sample->getMorphClass())
            ->where('entity_id', $sample->id)
            ->latest('id')
            ->first();
    }

    private function authorizeApprove(?ApprovalRequest $request): void
    {
        abort_unless($request, 422, 'No approval request for this sample.');
        if (auth()->user()->can('approve', $request)) {
            return;
        }
        abort_unless(auth()->user()->can('inventory.edit'), 403);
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
