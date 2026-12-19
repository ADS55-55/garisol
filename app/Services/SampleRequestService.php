<?php

namespace App\Services;

use App\Enums\ApprovalType;
use App\Enums\StockBatchStatus;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\ProductPackSize;
use App\Models\Sample;
use App\Models\StockBatch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class SampleRequestService
{
    public function __construct(private readonly ApprovalService $approvals) {}

    /**
     * @param  array{product_id:int,batch_id:int,qty:float|string,pack_size_id?:int|null,pack_count?:float|string|null,customer_id?:int|null,lead_id?:int|null,note?:string|null,feedback_needed?:string|null,sample_group?:string|null}  $data
     */
    public function request(User $actor, array $data): Sample
    {
        $customerId = $data['customer_id'] ?? null;
        $leadId = $data['lead_id'] ?? null;
        if (! $customerId && ! $leadId) {
            throw new InvalidArgumentException('Choose a buyer or a lead.');
        }

        $batch = StockBatch::with(['product.unit', 'location.warehouse'])->findOrFail($data['batch_id']);
        if ((int) $batch->product_id !== (int) $data['product_id']) {
            throw new InvalidArgumentException('That batch does not match the material.');
        }
        if ($batch->status !== StockBatchStatus::AVAILABLE) {
            throw new RuntimeException('That batch is not available.');
        }

        $pack = null;
        if (! empty($data['pack_size_id'])) {
            $pack = ProductPackSize::query()
                ->where('product_id', $batch->product_id)
                ->find($data['pack_size_id']);
            if (! $pack) {
                throw new InvalidArgumentException('Choose a packing for this material.');
            }
        }

        $qty = (float) $data['qty'];
        if (! empty($data['pack_count']) && $pack && (float) $pack->quantity > 0) {
            $qty = round((float) $data['pack_count'] * (float) $pack->quantity, 3);
        }
        if ($qty <= 0) {
            throw new InvalidArgumentException('Enter a quantity.');
        }
        if ($qty - (float) $batch->qty_available > 0.0001) {
            throw new RuntimeException('Only '.$this->qtyLabel((float) $batch->qty_available).' is available on this batch.');
        }

        $customer = $customerId ? Customer::findOrFail($customerId) : null;
        $lead = $leadId ? Lead::findOrFail($leadId) : null;
        $party = $customer?->name ?? $lead?->company_name ?? 'Sample';
        $unit = $batch->product?->unit?->code ?: 'kg';
        $unitCost = (float) ($batch->unit_cost ?? 0);
        $note = trim((string) ($data['note'] ?? ''));
        $feedback = trim((string) ($data['feedback_needed'] ?? ''));
        $packLabel = $pack?->label;
        $group = trim((string) ($data['sample_group'] ?? '')) ?: (string) Str::uuid();

        return DB::transaction(function () use ($actor, $batch, $customer, $lead, $party, $qty, $unit, $unitCost, $note, $feedback, $pack, $packLabel, $group) {
            $year = now()->format('y');
            $seq = Sample::query()->where('sample_no', 'like', 'SMP-'.$year.'-%')->count() + 1;
            $sample = Sample::create([
                'sample_no' => sprintf('SMP-%s-%04d', $year, $seq),
                'sample_group' => $group,
                'direction' => 'issued',
                'source' => 'stock_issue',
                'product_id' => $batch->product_id,
                'product_name' => $batch->product?->name ?? 'Sample',
                'batch_id' => $batch->id,
                'customer_id' => $customer?->id,
                'lead_id' => $lead?->id,
                'customer_name' => $party,
                'salesperson_name' => $actor->name,
                'qty' => $qty,
                'unit' => $unit,
                'pack_size_id' => $pack?->id,
                'pack_description' => $packLabel,
                'unit_cost' => $unitCost,
                'status' => 'pending_approval',
                'party' => $party,
                'version_label' => 'V1',
                'remarks' => $note !== '' ? $note : null,
                'feedback_needed' => $feedback !== '' ? $feedback : null,
                'sample_given' => false,
                'created_by' => $actor->id,
            ]);

            $warehouse = $batch->location?->warehouse?->name;
            $bin = $batch->location?->bin_code;
            $this->approvals->create(
                ApprovalType::SAMPLE_ISSUE,
                $actor,
                [
                    'sample_no' => $sample->sample_no,
                    'customer_id' => $customer?->id,
                    'lead_id' => $lead?->id,
                    'party_type' => $customer ? 'customer' : 'lead',
                    'customer_name' => $party,
                    'product_id' => $batch->product_id,
                    'product_name' => $batch->product?->name,
                    'item_code' => $batch->product?->item_code,
                    'batch_id' => $batch->id,
                    'batch_no' => $batch->batch_no,
                    'qty' => $qty,
                    'unit' => $unit,
                    'pack_size_id' => $pack?->id,
                    'pack_label' => $packLabel,
                    'unit_cost' => $unitCost,
                    'cost' => round($unitCost * $qty, 2),
                    'note' => $note !== '' ? $note : null,
                    'feedback_needed' => $feedback !== '' ? $feedback : null,
                ],
                [
                    'warehouse' => $warehouse,
                    'bin' => $bin,
                    'qty_available' => (float) $batch->qty_available,
                    'party_type' => $customer ? 'Existing customer' : 'New lead',
                ],
                $sample,
            );

            return $sample;
        });
    }

    public function dispatch(Sample $sample, User $actor): Sample
    {
        if ($sample->status !== 'issued') {
            throw new InvalidArgumentException('Approve the sample before it leaves.');
        }
        if ($sample->dispatched_at) {
            return $sample;
        }

        $sample->update([
            'delivery_note_no' => 'DN-'.$sample->sample_no,
            'dispatched_at' => now(),
        ]);

        return $sample->fresh();
    }

    private function qtyLabel(float $qty): string
    {
        return rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.') ?: '0';
    }
}
