<?php

namespace App\Livewire\Crm;

use App\Enums\ApprovalType;
use App\Enums\FollowUpType;
use App\Enums\LeadStatus;
use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use App\Http\Requests\Crm\SubmitOnboardingRequest;
use App\Models\Customer;
use App\Models\CustomerGrade;
use App\Models\Lead;
use App\Models\PaymentTerm;
use App\Models\Product;
use App\Models\Visit;
use App\Services\ApprovalService;
use App\Services\GradeService;
use App\Services\StorageService;
use App\Services\VisitService;
use App\Support\Navigation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Customer onboarding')]
class OnboardingWizard extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public const STEP_LABELS = [
        1 => 'KYC',
        2 => 'Commercial',
        3 => 'Documents',
        4 => 'Review',
    ];

    public string $workspace = 'CRM';

    public bool $portalMode = false;

    public int $step = 1;

    public ?int $leadId = null;

    public array $form = [];

    public $gst_cert = null;

    public $pan_file = null;

    public $cheque_leaf = null;

    public string $flash = '';

    public ?int $submittedApprovalId = null;

    public bool $showFollowUpModal = false;

    public string $follow_up_action = '';

    public string $follow_up_date = '';

    public string $followUpError = '';

    public function mount(?int $lead = null): void
    {
        $this->authorize('create', Customer::class);
        $this->portalMode = Navigation::isPortalUser(auth()->user());
        $this->workspace = $this->portalMode ? 'PORTAL' : 'CRM';
        $this->leadId = $lead;
        $this->resetForm();
        $this->follow_up_date = now()->addDay()->toDateString();

        if ($lead) {
            $leadModel = Lead::ownedBy(auth()->user())->findOrFail($lead);
            $this->authorize('update', $leadModel);
            abort_unless($leadModel->status === LeadStatus::OPEN, 422, 'Lead is not open for conversion.');

            $this->hydrateFromLead($leadModel);
        }
    }

    public function nextStep(): void
    {
        $this->validateStep($this->step);
        $this->persistDraft($this->step + 1);
        $this->step = min(4, $this->step + 1);
    }

    public function prevStep(): void
    {
        $this->step = max(1, $this->step - 1);
        $this->persistDraft($this->step);
    }

    public function openFollowUpModal(): void
    {
        abort_unless($this->portalMode && $this->leadId, 403);
        abort_unless($this->step < 4, 422, 'Finish review by submitting for approval.');
        $this->authorize('create', Visit::class);

        $nextStep = min(4, $this->step + 1);
        $this->follow_up_action = $this->defaultFollowUpAction($nextStep);
        $this->follow_up_date = now()->addDay()->toDateString();
        $this->followUpError = '';
        $this->resetValidation();
        $this->showFollowUpModal = true;
    }

    public function closeFollowUpModal(): void
    {
        $this->showFollowUpModal = false;
        $this->followUpError = '';
    }

    public function scheduleOnboardingFollowUp(VisitService $visits)
    {
        abort_unless($this->portalMode && $this->leadId, 403);
        abort_unless($this->step < 4, 422);
        $this->authorize('create', Visit::class);

        $lead = Lead::ownedBy(auth()->user())->findOrFail($this->leadId);
        $this->authorize('update', $lead);
        abort_unless($lead->status === LeadStatus::OPEN, 422);

        try {
            $this->validateStep($this->step);
        } catch (ValidationException $e) {
            $this->followUpError = 'Finish '.self::STEP_LABELS[$this->step].' on this page first, then save the follow-up.';
            $this->showFollowUpModal = false;
            throw $e;
        }

        $validated = Validator::make([
            'follow_up_action' => $this->follow_up_action,
            'follow_up_date' => $this->follow_up_date,
        ], [
            'follow_up_action' => ['required', 'string', 'min:3', 'max:500'],
            'follow_up_date' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'follow_up_action.required' => 'What should you collect next time?',
            'follow_up_date.required' => 'When will you come back?',
        ])->validate();

        $resumeStep = min(4, $this->step + 1);
        $currentLabel = self::STEP_LABELS[$this->step];
        $nextLabel = self::STEP_LABELS[$resumeStep];

        $this->persistDraft($resumeStep, $lead);

        $parentVisitId = Visit::query()
            ->where('lead_id', $lead->id)
            ->latest('id')
            ->value('id');

        $visits->log(auth()->user(), [
            'lead_id' => $lead->id,
            'parent_visit_id' => $parentVisitId,
            'visit_type' => VisitType::FOLLOW_UP,
            'visit_date' => now(),
            'customer_response' => "Onboarding paused after {$currentLabel}. Resume at {$nextLabel}.",
            'outcome' => VisitOutcome::DEFERRED,
            'products_discussed' => $lead->products_discussed ?? [],
            'next_action' => $validated['follow_up_action'],
            'next_action_date' => $validated['follow_up_date'],
            'follow_up_owner_id' => auth()->id(),
            'follow_up_type' => FollowUpType::ONBOARDING,
        ]);

        $this->showFollowUpModal = false;

        session()->flash(
            'portal_flash',
            "{$currentLabel} done. Follow-up set for ".Carbon::parse($validated['follow_up_date'])->format('d M Y')." — resume at {$nextLabel}."
        );

        return $this->redirect(route('portal.followups', ['type' => FollowUpType::ONBOARDING->value]));
    }

    public function submit(ApprovalService $approvals, StorageService $storage)
    {
        $this->authorize('create', Customer::class);
        $this->validateStep(1);
        $this->validateStep(2);

        $payload = $this->normalizedPayload();
        $payload['gst_cert'] = $this->gst_cert;
        $payload['pan_file'] = $this->pan_file;
        $payload['cheque_leaf'] = $this->cheque_leaf;
        $payload['owner_id'] = $payload['owner_id'] ?: auth()->id();

        try {
            $validated = Validator::make($payload, (new SubmitOnboardingRequest)->rules(), (new SubmitOnboardingRequest)->messages())->validate();
        } catch (ValidationException $e) {
            // Surface issues on Review — previously errors were invisible here.
            $this->step = $this->stepForFirstError(array_keys($e->errors()));
            throw $e;
        }

        unset($validated['gst_cert'], $validated['pan_file'], $validated['cheque_leaf']);

        $lead = null;
        if ($this->leadId) {
            $lead = Lead::ownedBy(auth()->user())->findOrFail($this->leadId);
            $this->authorize('update', $lead);
            abort_unless($lead->status === LeadStatus::OPEN, 422, 'This lead is no longer open for onboarding.');
            $validated['lead_id'] = $lead->id;
        }

        $context = [
            'lead_visit_count' => $lead?->visits()->count() ?? 0,
            'met_by' => $lead?->metBy?->name ?? auth()->user()->name,
            'met_by_id' => $lead?->met_by_id ?? auth()->id(),
            'risk_summary' => $this->priceRiskSummary($validated),
        ];

        $request = $approvals->create(
            ApprovalType::NEW_CUSTOMER,
            auth()->user(),
            $validated,
            $context,
            $lead,
        );

        if ($this->gst_cert) {
            $storage->attachMedia($request, $this->gst_cert, 'gst_cert');
        }
        if ($this->pan_file) {
            $storage->attachMedia($request, $this->pan_file, 'pan');
        }
        if ($this->cheque_leaf) {
            $storage->attachMedia($request, $this->cheque_leaf, 'cheque_leaf');
        }

        if ($lead) {
            $lead->update([
                'status' => LeadStatus::CONVERTING,
                'onboarding_draft' => null,
                'onboarding_resume_step' => null,
            ]);

            // Close any open onboarding chases (pause / sent-back / rejected).
            Visit::query()
                ->where('lead_id', $lead->id)
                ->where('follow_up_type', FollowUpType::ONBOARDING)
                ->whereNotNull('next_action_date')
                ->update(['next_action_date' => null]);
        }

        $this->submittedApprovalId = $request->id;
        $this->showFollowUpModal = false;
        $this->flash = 'Submitted for approval #'.$request->id.' — waiting in Command → Approvals → New customer.';

        if ($this->portalMode) {
            session()->flash(
                'portal_flash',
                'Onboarding submitted. Approval #'.$request->id.' is in Command → Approvals (New customer).'
            );

            return $this->redirect(route('portal.today'));
        }

        $this->step = 4;
    }

    private function normalizedPayload(): array
    {
        $payload = $this->form;

        foreach (['gstin', 'pan', 'msme_no', 'email'] as $field) {
            $value = $payload[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
                $payload[$field] = $value === '' ? null : (in_array($field, ['gstin', 'pan'], true) ? strtoupper($value) : $value);
            }
        }

        if (isset($payload['payment_term_id']) && $payload['payment_term_id'] === '') {
            $payload['payment_term_id'] = null;
        }

        return $payload;
    }

    /**
     * @param  list<string>  $errorKeys
     */
    private function stepForFirstError(array $errorKeys): int
    {
        foreach ($errorKeys as $key) {
            $field = str_contains($key, '.') ? explode('.', $key)[0] : $key;
            if (in_array($field, ['name', 'contact_name', 'phone', 'city', 'state_code', 'address', 'gstin', 'pan', 'msme_no', 'email', 'bank_details'], true)) {
                return 1;
            }
            if (in_array($field, ['payment_term_id', 'credit_limit', 'credit_period_days', 'grade_id', 'price_mode', 'price_rates'], true)) {
                return 2;
            }
            if (in_array($field, ['gst_cert', 'pan_file', 'cheque_leaf'], true)) {
                return 3;
            }
        }

        return 4;
    }

    public function render()
    {
        $nextLabel = $this->step < 4 ? self::STEP_LABELS[min(4, $this->step + 1)] : null;

        $view = view('livewire.crm.onboarding-wizard', [
            'terms' => PaymentTerm::orderBy('label')->get(),
            'grades' => CustomerGrade::query()->where('is_active', true)->orderBy('rank')->get(),
            'products' => Product::query()->where('is_active', true)->with('category')->orderBy('name')->get(),
            'lead' => $this->leadId ? Lead::find($this->leadId) : null,
            'portalMode' => $this->portalMode,
            'stepLabels' => self::STEP_LABELS,
            'nextStepLabel' => $nextLabel,
            'currentStepLabel' => self::STEP_LABELS[$this->step],
        ]);

        if ($this->portalMode) {
            return $view
                ->layout('layouts.portal')
                ->layoutData(['title' => 'Onboarding']);
        }

        return $view
            ->layout('layouts.garrisol')
            ->layoutData([
                'workspace' => $this->workspace,
                'title' => 'Onboarding',
            ]);
    }

    private function hydrateFromLead(Lead $lead): void
    {
        $draft = is_array($lead->onboarding_draft) ? $lead->onboarding_draft : [];
        $return = is_array($draft['_return'] ?? null) ? $draft['_return'] : null;
        unset($draft['_return']);

        $this->form['name'] = $draft['name'] ?? $lead->company_name;
        $this->form['contact_name'] = $draft['contact_name'] ?? $lead->contact_name;
        $this->form['phone'] = $draft['phone'] ?? ($lead->phone ?: '');
        $this->form['city'] = $draft['city'] ?? $lead->city;
        $this->form['lead_id'] = $lead->id;
        $this->form['gstin'] = $draft['gstin'] ?? '';
        $this->form['pan'] = $draft['pan'] ?? '';
        $this->form['msme_no'] = $draft['msme_no'] ?? '';
        $this->form['address'] = $draft['address'] ?? '';
        $this->form['state_code'] = $draft['state_code'] ?? config('garrisol.company.state_code', '33');
        $this->form['email'] = $draft['email'] ?? '';
        $this->form['bank_details'] = [
            'bank_name' => $draft['bank_details']['bank_name'] ?? '',
            'account_no' => $draft['bank_details']['account_no'] ?? '',
            'ifsc' => $draft['bank_details']['ifsc'] ?? '',
        ];
        $this->form['payment_term_id'] = $draft['payment_term_id'] ?? null;
        $this->form['credit_limit'] = $draft['credit_limit'] ?? 0;
        $this->form['credit_period_days'] = $draft['credit_period_days'] ?? 30;
        $this->form['grade_id'] = $draft['grade_id'] ?? GradeService::defaultGradeId();
        $this->form['price_mode'] = $draft['price_mode'] ?? 'master';
        $this->form['price_rates'] = is_array($draft['price_rates'] ?? null) ? $draft['price_rates'] : [];
        $this->form['owner_id'] = $draft['owner_id'] ?? auth()->id();

        $resume = (int) ($lead->onboarding_resume_step ?: 1);
        $this->step = max(1, min(4, $resume));

        if ($return) {
            $status = ($return['status'] ?? '') === 'REJECTED' ? 'rejected' : 'sent back';
            $note = trim((string) ($return['note'] ?? ''));
            $this->flash = 'Approval #'.($return['approval_id'] ?? '—').' was '.$status
                .($note !== '' ? ': '.$note : '.')
                .' Fix the details and submit again.';
        }
    }

    private function persistDraft(int $resumeStep, ?Lead $lead = null): void
    {
        if (! $this->leadId) {
            return;
        }

        $lead ??= Lead::ownedBy(auth()->user())->find($this->leadId);
        if (! $lead) {
            return;
        }

        $lead->update([
            'onboarding_draft' => $this->form,
            'onboarding_resume_step' => max(1, min(4, $resumeStep)),
        ]);
    }

    private function defaultFollowUpAction(int $nextStep): string
    {
        return match ($nextStep) {
            2 => 'Continue commercial terms (payment term, credit limit)',
            3 => 'Collect remaining documents (GST / PAN / cheque)',
            4 => 'Review details and submit for approval',
            default => 'Continue onboarding',
        };
    }

    private function validateStep(int $step): void
    {
        if ($step === 1) {
            $this->validate([
                'form.name' => ['required', 'string', 'max:190'],
                'form.contact_name' => ['required', 'string', 'max:120'],
                'form.phone' => ['required', 'string', 'min:8', 'max:20'],
                'form.city' => ['required', 'string', 'max:80'],
                'form.state_code' => ['required', 'string', 'size:2'],
                'form.address' => ['required', 'string', 'min:5'],
            ], [
                'form.phone.required' => 'Phone is required to finish KYC.',
                'form.address.required' => 'Address is required to finish KYC.',
            ]);
        }

        if ($step === 2) {
            $this->validate([
                'form.payment_term_id' => ['required', 'exists:payment_terms,id'],
                'form.credit_limit' => ['required', 'numeric', 'min:0'],
                'form.credit_period_days' => ['required', 'integer', 'min:0', 'max:365'],
                'form.grade_id' => ['nullable', 'exists:customer_grades,id'],
                'form.price_mode' => ['required', 'in:master,master_custom,custom'],
            ], [
                'form.payment_term_id.required' => 'Choose a payment term to finish Commercial.',
            ]);
            $this->assertRates();
            if ($this->getErrorBag()->has('form.price_rates')) {
                throw ValidationException::withMessages([
                    'form.price_rates' => $this->getErrorBag()->first('form.price_rates'),
                ]);
            }
        }
    }

    private function resetForm(): void
    {
        $this->form = [
            'lead_id' => $this->leadId,
            'name' => '',
            'gstin' => '',
            'pan' => '',
            'msme_no' => '',
            'address' => '',
            'city' => '',
            'state_code' => config('garrisol.company.state_code', '33'),
            'contact_name' => '',
            'phone' => '',
            'email' => '',
            'bank_details' => [
                'bank_name' => '',
                'account_no' => '',
                'ifsc' => '',
            ],
            'payment_term_id' => null,
            'credit_limit' => 0,
            'credit_period_days' => 30,
            'grade_id' => GradeService::defaultGradeId(),
            'price_mode' => 'master',
            'price_rates' => [],
            'owner_id' => auth()->id(),
        ];
    }

    private function assertRates(): void
    {
        $mode = $this->form['price_mode'] ?? 'master';
        $rates = $this->form['price_rates'] ?? [];
        $products = Product::query()->where('is_active', true)->get(['id', 'name']);

        if ($mode === 'custom') {
            foreach ($products as $product) {
                $rate = $rates[$product->id] ?? $rates[(string) $product->id] ?? null;
                if ($rate === null || $rate === '') {
                    $this->addError('form.price_rates', 'Enter a rate for every product, or switch to the master rate.');

                    return;
                }
            }
        }

        foreach ($rates as $rate) {
            if ($rate === null || $rate === '') {
                continue;
            }
            if (! is_numeric($rate) || (float) $rate < 0) {
                $this->addError('form.price_rates', 'Rates must be a number, zero or more.');

                return;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function priceRiskSummary(array $payload): ?string
    {
        $mode = $payload['price_mode'] ?? 'master';
        if ($mode === 'master') {
            return 'Customer uses the master rate on every product.';
        }

        $rates = is_array($payload['price_rates'] ?? null) ? $payload['price_rates'] : [];
        $products = Product::query()->whereIn('id', array_keys($rates))->get()->keyBy('id');
        $below = 0;
        $count = 0;
        foreach ($rates as $id => $rate) {
            if ($rate === null || $rate === '') {
                continue;
            }
            $count++;
            $product = $products->get((int) $id);
            if ($product && (float) $rate < (float) $product->floor_price) {
                $below++;
            }
        }

        $label = $mode === 'custom' ? 'Custom rates' : 'Master rate, with custom lines';
        $line = $label.' on '.$count.' product'.($count === 1 ? '' : 's').'.';

        return $below > 0 ? $line.' '.$below.' sit below the floor.' : $line;
    }
}
