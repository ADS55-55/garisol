<?php

namespace App\Livewire\Crm;

use App\Enums\ApprovalType;
use App\Enums\LeadStatus;
use App\Http\Requests\Crm\SubmitOnboardingRequest;
use App\Models\Lead;
use App\Models\PaymentTerm;
use App\Services\ApprovalService;
use App\Services\StorageService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.garrisol')]
#[Title('Customer onboarding')]
class OnboardingWizard extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public string $workspace = 'CRM';

    public int $step = 1;

    public ?int $leadId = null;

    public array $form = [];

    public $gst_cert = null;

    public $pan_file = null;

    public $cheque_leaf = null;

    public string $flash = '';

    public ?int $submittedApprovalId = null;

    public function mount(?int $lead = null): void
    {
        $this->authorize('create', \App\Models\Customer::class);
        $this->leadId = $lead;
        $this->resetForm();

        if ($lead) {
            $leadModel = Lead::ownedBy(auth()->user())->findOrFail($lead);
            $this->authorize('update', $leadModel);
            abort_unless($leadModel->status === LeadStatus::OPEN, 422, 'Lead is not open for conversion.');

            $this->form['name'] = $leadModel->company_name;
            $this->form['contact_name'] = $leadModel->contact_name;
            $this->form['phone'] = $leadModel->phone;
            $this->form['city'] = $leadModel->city;
            $this->form['lead_id'] = $leadModel->id;
        }
    }

    public function nextStep(): void
    {
        $this->validateStep($this->step);
        $this->step = min(4, $this->step + 1);
    }

    public function prevStep(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function submit(ApprovalService $approvals, StorageService $storage): void
    {
        $this->authorize('create', \App\Models\Customer::class);
        $this->validateStep(1);
        $this->validateStep(2);

        $payload = $this->form;
        $payload['gst_cert'] = $this->gst_cert;
        $payload['pan_file'] = $this->pan_file;
        $payload['cheque_leaf'] = $this->cheque_leaf;
        $payload['owner_id'] = $payload['owner_id'] ?: auth()->id();

        $validated = Validator::make($payload, (new SubmitOnboardingRequest)->rules())->validate();
        unset($validated['gst_cert'], $validated['pan_file'], $validated['cheque_leaf']);

        $lead = null;
        if ($this->leadId) {
            $lead = Lead::ownedBy(auth()->user())->findOrFail($this->leadId);
            $this->authorize('update', $lead);
            abort_unless($lead->status === LeadStatus::OPEN, 422);
            $validated['lead_id'] = $lead->id;
        }

        $context = [
            'lead_visit_count' => $lead?->visits()->count() ?? 0,
            'met_by' => $lead?->metBy?->name ?? auth()->user()->name,
            'met_by_id' => $lead?->met_by_id ?? auth()->id(),
            'risk_summary' => null,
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
            $lead->update(['status' => LeadStatus::CONVERTING]);
        }

        $this->submittedApprovalId = $request->id;
        $this->flash = 'Submitted for approval — no customer has been created yet.';
        $this->step = 4;
    }

    public function render()
    {
        return view('livewire.crm.onboarding-wizard', [
            'terms' => PaymentTerm::orderBy('label')->get(),
            'lead' => $this->leadId ? Lead::find($this->leadId) : null,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Onboarding',
        ]);
    }

    private function validateStep(int $step): void
    {
        if ($step === 1) {
            Validator::make($this->form, [
                'name' => ['required', 'string', 'max:190'],
                'contact_name' => ['required', 'string', 'max:120'],
                'phone' => ['required', 'string', 'max:20'],
                'city' => ['required', 'string', 'max:80'],
                'state_code' => ['required', 'string', 'size:2'],
                'address' => ['required', 'string'],
            ])->validate();
        }

        if ($step === 2) {
            Validator::make($this->form, [
                'payment_term_id' => ['required', 'exists:payment_terms,id'],
                'credit_limit' => ['required', 'numeric', 'min:0'],
                'credit_period_days' => ['required', 'integer', 'min:0', 'max:365'],
            ])->validate();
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
            'owner_id' => auth()->id(),
        ];
    }
}
