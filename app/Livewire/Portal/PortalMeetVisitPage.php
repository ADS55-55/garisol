<?php

namespace App\Livewire\Portal;

use App\Enums\FollowUpType;
use App\Enums\LeadStatus;
use App\Enums\StockBatchStatus;
use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use App\Models\Lead;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\Visit;
use App\Services\SampleRequestService;
use App\Services\VisitService;
use App\Support\Navigation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

#[Layout('layouts.portal')]
#[Title('Log the visit')]
class PortalMeetVisitPage extends Component
{
    use AuthorizesRequests;

    public Lead $lead;

    public string $customer_response = '';

    public string $outcome = '';

    public string $next_action = '';

    public string $next_action_date = '';

    public bool $giveSample = false;

    public string $sampleFeedback = '';

    /** @var list<array{product_id:string,pack_size_id:string,batch_id:string,pack_count:string}> */
    public array $sampleLines = [];

    public function mount(Lead $lead): void
    {
        abort_unless(Navigation::isPortalUser(auth()->user()), 403);

        $this->authorize('view', $lead);
        abort_unless($lead->status === LeadStatus::OPEN, 422, 'This lead is no longer open for a first visit.');

        $this->lead = $lead;
        $this->next_action_date = now()->addDay()->toDateString();
        $this->sampleLines = [$this->emptySampleLine()];
    }

    public function selectOutcome(string $outcome): void
    {
        if (! in_array($outcome, [
            VisitOutcome::NOT_INTERESTED->value,
            VisitOutcome::NEGOTIATING->value,
            VisitOutcome::INTERESTED->value,
        ], true)) {
            return;
        }

        $this->outcome = $outcome;
        if ($outcome !== VisitOutcome::NEGOTIATING->value) {
            $this->giveSample = false;
        }
        $this->resetValidation(['outcome', 'next_action', 'next_action_date', 'sampleLines', 'sampleFeedback']);
    }

    public function toggleGiveSample(): void
    {
        $this->giveSample = ! $this->giveSample;
        if ($this->giveSample) {
            $this->outcome = VisitOutcome::NEGOTIATING->value;
            if (trim($this->next_action) === '') {
                $this->next_action = 'Collect sample feedback';
            }
            if ($this->sampleLines === []) {
                $this->sampleLines = [$this->emptySampleLine()];
            }
        }
        $this->resetValidation(['outcome', 'sampleLines', 'sampleFeedback']);
    }

    public function addSampleLine(): void
    {
        $this->sampleLines[] = $this->emptySampleLine();
    }

    public function removeSampleLine(int $index): void
    {
        unset($this->sampleLines[$index]);
        $this->sampleLines = array_values($this->sampleLines);
        if ($this->sampleLines === []) {
            $this->sampleLines = [$this->emptySampleLine()];
        }
    }

    public function chooseSamplePack(int $index, string $packId): void
    {
        if (! isset($this->sampleLines[$index])) {
            return;
        }
        $this->sampleLines[$index]['pack_size_id'] = $packId;
        $this->sampleLines[$index]['batch_id'] = '';
    }

    public function updatedSampleLines($value, string $key): void
    {
        $parts = explode('.', $key);
        $index = (int) ($parts[0] ?? -1);
        $field = $parts[1] ?? '';
        if (! isset($this->sampleLines[$index])) {
            return;
        }
        if ($field === 'product_id') {
            $this->sampleLines[$index]['pack_size_id'] = '';
            $this->sampleLines[$index]['batch_id'] = '';
            $product = Product::query()->with('packSizes')->find($this->sampleLines[$index]['product_id'] ?: null);
            if ($product && $product->packSizes->count() === 1) {
                $this->sampleLines[$index]['pack_size_id'] = (string) $product->packSizes->first()->id;
            }
        }
        if ($field === 'pack_size_id') {
            $this->sampleLines[$index]['batch_id'] = '';
        }
    }

    public function save(VisitService $visits, SampleRequestService $samples)
    {
        $this->authorize('create', Visit::class);
        $this->authorize('view', $this->lead);

        if ($this->giveSample) {
            $this->outcome = VisitOutcome::NEGOTIATING->value;
            if (trim($this->next_action) === '') {
                $this->next_action = 'Collect sample feedback';
            }
        }

        $rules = [
            'customer_response' => ['required', 'string', 'min:3', 'max:2000'],
            'outcome' => ['required', Rule::in([
                VisitOutcome::NOT_INTERESTED->value,
                VisitOutcome::NEGOTIATING->value,
                VisitOutcome::INTERESTED->value,
            ])],
            'next_action' => ['nullable', 'string', 'max:500'],
            'next_action_date' => ['nullable', 'date'],
        ];

        if ($this->outcome === VisitOutcome::NEGOTIATING->value) {
            $rules['next_action'] = ['required', 'string', 'min:3', 'max:500'];
            $rules['next_action_date'] = ['required', 'date', 'after_or_equal:today'];
        }

        if ($this->giveSample) {
            $rules['sampleFeedback'] = ['required', 'string', 'min:3', 'max:2000'];
            $rules['sampleLines'] = ['required', 'array', 'min:1'];
            $rules['sampleLines.*.product_id'] = ['required', 'exists:products,id'];
            $rules['sampleLines.*.batch_id'] = ['required', 'exists:stock_batches,id'];
            $rules['sampleLines.*.pack_count'] = ['required', 'numeric', 'gt:0'];
            $rules['sampleLines.*.pack_size_id'] = ['nullable'];
        }

        $validated = Validator::make([
            'customer_response' => $this->customer_response,
            'outcome' => $this->outcome,
            'next_action' => $this->next_action,
            'next_action_date' => $this->next_action_date,
            'sampleFeedback' => $this->sampleFeedback,
            'sampleLines' => $this->sampleLines,
        ], $rules, [
            'customer_response.required' => 'Note what they said.',
            'outcome.required' => 'Choose how the meeting went.',
            'next_action.required' => 'What should happen next?',
            'next_action_date.required' => 'When should you come back?',
            'sampleFeedback.required' => 'Say what feedback you need on the sample.',
            'sampleLines.*.product_id.required' => 'Choose the material.',
            'sampleLines.*.batch_id.required' => 'Choose a batch.',
            'sampleLines.*.pack_count.required' => 'Enter how much you are giving.',
        ])->validate();

        if ($this->giveSample) {
            foreach ($this->sampleLines as $i => $line) {
                $product = Product::query()->with('packSizes')->find($line['product_id'] ?? null);
                if ($product && $product->packSizes->isNotEmpty() && empty($line['pack_size_id'])) {
                    $this->addError('sampleLines.'.$i.'.pack_size_id', 'Choose a packing.');

                    return;
                }
            }
        }

        $sampleNos = [];
        if ($this->giveSample) {
            try {
                $group = (string) Str::uuid();
                foreach ($this->sampleLines as $line) {
                    $sample = $samples->request(auth()->user(), [
                        'lead_id' => $this->lead->id,
                        'product_id' => (int) $line['product_id'],
                        'batch_id' => (int) $line['batch_id'],
                        'pack_size_id' => $line['pack_size_id'] !== '' ? (int) $line['pack_size_id'] : null,
                        'pack_count' => $line['pack_count'],
                        'qty' => $line['pack_count'],
                        'feedback_needed' => $validated['sampleFeedback'],
                        'note' => $validated['customer_response'],
                        'sample_group' => $group,
                    ]);
                    $sampleNos[] = $sample->sample_no;
                }
            } catch (RuntimeException|\InvalidArgumentException $e) {
                $this->addError('sampleLines', $e->getMessage());

                return;
            }
        }

        $visits->log(auth()->user(), [
            'lead_id' => $this->lead->id,
            'visit_type' => VisitType::NEW,
            'visit_date' => now(),
            'customer_response' => $validated['customer_response'],
            'outcome' => VisitOutcome::from($validated['outcome']),
            'products_discussed' => $this->lead->products_discussed ?? [],
            'next_action' => $validated['outcome'] === VisitOutcome::NEGOTIATING->value
                ? $validated['next_action']
                : null,
            'next_action_date' => $validated['outcome'] === VisitOutcome::NEGOTIATING->value
                ? $validated['next_action_date']
                : null,
            'follow_up_owner_id' => auth()->id(),
            'follow_up_type' => $validated['outcome'] === VisitOutcome::NEGOTIATING->value
                ? FollowUpType::VISIT
                : null,
        ]);

        if ($this->giveSample) {
            session()->flash(
                'portal_flash',
                implode(', ', $sampleNos).' sent for approval. Sample is marked as given only after it is issued. Follow-up '.$this->formatFollowUp($validated['next_action_date']).'.'
            );

            return $this->redirect(route('portal.followups', ['type' => FollowUpType::VISIT->value]));
        }

        if ($validated['outcome'] === VisitOutcome::INTERESTED->value) {
            $this->lead->update(['promoted_at' => $this->lead->promoted_at ?? now()]);
            session()->flash('portal_flash', 'Visit saved. Continue with onboarding.');

            return $this->redirect(route('portal.onboarding', $this->lead));
        }

        if ($validated['outcome'] === VisitOutcome::NEGOTIATING->value) {
            session()->flash(
                'portal_flash',
                'Follow-up set for '.$this->formatFollowUp($validated['next_action_date']).'.'
            );

            return $this->redirect(route('portal.followups', ['type' => FollowUpType::VISIT->value]));
        }

        session()->flash('portal_flash', 'Noted — lead stays open. You can drop it later from CRM if needed.');

        return $this->redirect(route('portal.today'));
    }

    public function render()
    {
        $products = Product::query()->with('packSizes')->where('is_active', true)->orderBy('name')->limit(200)->get();
        $lineMeta = [];
        foreach ($this->sampleLines as $i => $line) {
            $product = $products->firstWhere('id', (int) ($line['product_id'] ?? 0));
            $packs = $product?->packSizes ?? collect();
            $pack = $packs->firstWhere('id', (int) ($line['pack_size_id'] ?? 0));
            $lineMeta[$i] = [
                'product' => $product,
                'packs' => $packs,
                'pack' => $pack,
                'lots' => $product ? $this->saleableLots($product, $pack) : collect(),
                'qty' => $this->lineQty($line, $pack),
            ];
        }

        $this->lead->loadMissing(['samples.product']);
        $givenSamples = $this->lead->samples
            ->where('sample_given', true)
            ->sortByDesc(fn ($sample) => $sample->sample_given_at?->timestamp ?? $sample->id);
        $sampleGivenAt = $this->lead->sample_given_at
            ?? $givenSamples->first()?->sample_given_at;
        $priorVisits = $this->lead->visits()->count();

        return view('livewire.portal.meet-visit-page', [
            'returnVisit' => $priorVisits > 0,
            'sampleAlreadyGiven' => $this->lead->hasReceivedSample(),
            'sampleGivenAt' => $sampleGivenAt,
            'givenSampleNames' => $givenSamples
                ->map(fn ($sample) => $sample->product?->name)
                ->filter()
                ->unique()
                ->values(),
            'outcomes' => [
                [
                    'value' => VisitOutcome::NOT_INTERESTED->value,
                    'label' => 'Not interested',
                    'hint' => 'Close for now — lead stays open',
                    'icon' => 'x-circle',
                ],
                [
                    'value' => VisitOutcome::NEGOTIATING->value,
                    'label' => 'Negotiating',
                    'hint' => 'Set next action & date',
                    'icon' => 'message-circle',
                ],
                [
                    'value' => VisitOutcome::INTERESTED->value,
                    'label' => 'Interested',
                    'hint' => 'Continue to onboarding',
                    'icon' => 'badge-check',
                ],
            ],
            'products' => $products,
            'lineMeta' => $lineMeta,
        ])->layoutData(['title' => 'Log the visit']);
    }

    /**
     * @return array{product_id:string,pack_size_id:string,batch_id:string,pack_count:string}
     */
    private function emptySampleLine(): array
    {
        return [
            'product_id' => '',
            'pack_size_id' => '',
            'batch_id' => '',
            'pack_count' => '',
        ];
    }

    private function lineQty(array $line, $pack): float
    {
        $count = (float) ($line['pack_count'] ?? 0);
        if ($pack && (float) $pack->quantity > 0) {
            return round($count * (float) $pack->quantity, 3);
        }

        return $count;
    }

    private function saleableLots(Product $product, $pack)
    {
        $label = $pack ? mb_strtolower(trim((string) $pack->label)) : '';
        $size = $pack ? (float) $pack->quantity : 0.0;

        if ($product->packSizes->isNotEmpty() && ! $pack) {
            return collect();
        }

        return StockBatch::query()
            ->with(['packs', 'location.warehouse'])
            ->where('product_id', $product->id)
            ->where('status', StockBatchStatus::AVAILABLE)
            ->where('qty_available', '>', 0)
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->get()
            ->map(function (StockBatch $batch) use ($label, $size, $pack) {
                $match = null;
                if ($pack) {
                    $match = $batch->packs->first(function ($row) use ($label, $size) {
                        return mb_strtolower(trim((string) $row->pack_label)) === $label
                            || ($size > 0 && abs((float) $row->pack_qty - $size) < 0.001);
                    });
                    if (! $match && $batch->packs->isNotEmpty()) {
                        return null;
                    }
                }
                $available = (float) $batch->qty_available;

                return [
                    'id' => $batch->id,
                    'batch_no' => $batch->batch_no,
                    'available' => round($available, 3),
                    'bin' => trim(($batch->location?->warehouse?->name ?? '').' / '.($batch->location?->bin_code ?? ''), ' /'),
                ];
            })
            ->filter()
            ->values();
    }

    private function formatFollowUp(string $date): string
    {
        return \Illuminate\Support\Carbon::parse($date)->format('d M Y');
    }
}
