<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\SalesOrderStatus;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderLine;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly CreditService $credit,
        private readonly NumberSeriesService $numbers,
        private readonly ApprovalService $approvals,
        private readonly GradeService $grades,
        private readonly AuditService $audit,
    ) {}

    /**
     * Buyer self-serve order — attributed to the account owner, rates locked to effective price.
     *
     * @param  array{order_date?:string,remarks?:?string,lines:list<array{product_id:int,qty:float|string,uom?:string,rate?:float|string}>}  $data
     */
    public function placeForBuyer(Customer $customer, array $data): SalesOrder
    {
        $owner = User::query()->findOrFail($customer->owner_id);
        $orderDate = $data['order_date'] ?? now()->toDateString();

        $lines = [];
        foreach ($data['lines'] ?? [] as $row) {
            $product = Product::findOrFail($row['product_id']);
            $price = $this->pricing->effectivePrice($customer, $product, $orderDate);
            $lines[] = [
                'product_id' => $product->id,
                'qty' => $row['qty'],
                'uom' => $row['uom'] ?? $product->uom,
                'rate' => $row['rate'] ?? $price['effective_price'],
            ];
        }

        return $this->place([
            'customer_id' => $customer->id,
            'order_date' => $orderDate,
            'remarks' => $data['remarks'] ?? null,
            'lines' => $lines,
        ], $owner);
    }

    /**
     * @param  array{customer_id:int,order_date?:string,remarks?:?string,lines:list<array{product_id:int,qty:float|string,rate:float|string,uom?:string}>}  $data
     */
    public function place(array $data, User $owner): SalesOrder
    {
        if (empty($data['lines'])) {
            throw new InvalidArgumentException('Order requires at least one line.');
        }

        return DB::transaction(function () use ($data, $owner) {
            $customer = Customer::query()->ownedBy($owner)->findOrFail($data['customer_id']);
            $orderDate = $data['order_date'] ?? now()->toDateString();
            $companyState = (string) config('garrisol.company.state_code', '33');
            $fallbackIntra = $customer->state_code === $companyState;
            $taxMode = self::normalizeTaxMode($data['tax_mode'] ?? null, $fallbackIntra);
            $intraState = $taxMode !== 'igst';

            $builtLines = [];
            $totalTaxable = 0.0;
            $totalGst = 0.0;
            $priceViolations = [];

            foreach ($data['lines'] as $row) {
                $product = Product::findOrFail($row['product_id']);
                $price = $this->pricing->effectivePrice($customer, $product, $orderDate);
                $qty = (float) $row['qty'];
                $rate = (float) $row['rate'];
                $gstPct = (float) $product->gst_rate_pct;
                $taxable = round($qty * $rate, 2);
                $tax = self::applyTax($taxable, $gstPct, $taxMode, $fallbackIntra);
                $gst = $tax['gst'];
                $gstPct = $tax['pct'];

                $base = max((float) $price['floor_price'], (float) $price['standard_price']);
                if ($base <= 0) {
                    throw ValidationException::withMessages([
                        'lines' => $product->item_code.' has no base selling price yet. Set it in Control → Pricing → Buyer first.',
                    ]);
                }
                if ($rate <= $base + 0.0001) {
                    throw ValidationException::withMessages([
                        'lines' => $product->item_code.' has to sell above the base price of '.format_inr($base).'. The order cannot be placed.',
                    ]);
                }

                $builtLines[] = [
                    'product_id' => $product->id,
                    'batch_id' => $row['batch_id'] ?? null,
                    'qty' => $qty,
                    'uom' => $row['uom'] ?? $product->uom,
                    'rate' => $rate,
                    'effective_base_rate' => $price['effective_price'],
                    'gst_rate_pct' => $gstPct,
                    'line_taxable' => $taxable,
                    'line_gst' => $gst,
                    'line_total' => round($taxable + $gst, 2),
                    'pricing' => $price,
                    'product' => $product,
                ];

                $totalTaxable += $taxable;
                $totalGst += $gst;
            }

            $grandTotal = round($totalTaxable + $totalGst, 2);
            $credit = $this->credit->outstanding($customer);
            $projectedOutstanding = $credit['outstanding'] + $grandTotal;
            $customer->loadMissing('paymentTerm');
            $paidInFull = (float) ($customer->paymentTerm?->advance_pct ?? 0) >= 100;
            if (! $customer->in_main_book && ! $paidInFull) {
                throw ValidationException::withMessages([
                    'customer_id' => 'CRM customers can only place an order on 100% advance.',
                ]);
            }
            $creditBreach = ! $paidInFull && $projectedOutstanding > $credit['credit_limit'] + 0.0001;

            $order = SalesOrder::create([
                'so_number' => $this->numbers->next('SO'),
                'customer_id' => $customer->id,
                'owner_id' => $owner->id,
                'status' => SalesOrderStatus::DRAFT,
                'order_date' => $orderDate,
                'remarks' => $data['remarks'] ?? null,
                'tax_mode' => $taxMode,
                'total_taxable' => round($totalTaxable, 2),
                'total_gst' => round($totalGst, 2),
                'grand_total' => $grandTotal,
            ]);

            foreach ($builtLines as $line) {
                SalesOrderLine::create([
                    'so_id' => $order->id,
                    'product_id' => $line['product_id'],
                    'batch_id' => $line['batch_id'] ?? null,
                    'qty' => $line['qty'],
                    'uom' => $line['uom'],
                    'rate' => $line['rate'],
                    'effective_base_rate' => $line['effective_base_rate'],
                    'gst_rate_pct' => $line['gst_rate_pct'],
                    'line_taxable' => $line['line_taxable'],
                    'line_gst' => $line['line_gst'],
                    'line_total' => $line['line_total'],
                ]);
            }

            $order->load('lines.product');

            $customer->loadMissing('grade');
            $grade = $customer->grade;
            $priceNeedsApproval = $priceViolations !== [] && ! ($grade && $this->grades->priceBreachIsAllowed($grade, $priceViolations));
            $creditNeedsApproval = $creditBreach && ! ($grade && $this->grades->creditBreachIsAllowed($grade, (float) $credit['credit_limit'], $projectedOutstanding));

            if (! $priceNeedsApproval && ! $creditNeedsApproval) {
                $note = ($grade && ($priceViolations !== [] || $creditBreach))
                    ? 'Auto-approved (Grade '.$grade->code.' rule)'
                    : null;
                $order->update([
                    'status' => SalesOrderStatus::APPROVED,
                    'auto_approval_note' => $note,
                ]);

                if ($note) {
                    $this->audit->log(
                        action: 'order.auto_approved',
                        entityType: $order->getMorphClass(),
                        entityId: $order->id,
                        after: ['note' => $note, 'grade' => $grade->code],
                        userId: $owner->id,
                        module: 'Operations',
                        entityLabel: $order->so_number,
                    );
                }

                return $order->fresh(['lines.product', 'customer', 'owner']);
            }

            $order->update(['status' => SalesOrderStatus::PENDING_APPROVAL]);

            $snapshot = [
                'so_number' => $order->so_number,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'grand_total' => $grandTotal,
                'total_taxable' => $totalTaxable,
                'total_gst' => $totalGst,
                'intra_state' => $intraState,
                'lines' => $order->lines->map(fn (SalesOrderLine $l) => [
                    'id' => $l->id,
                    'product_id' => $l->product_id,
                    'item_code' => $l->product?->item_code,
                    'qty' => (float) $l->qty,
                    'rate' => (float) $l->rate,
                    'effective_base_rate' => (float) $l->effective_base_rate,
                    'line_total' => (float) $l->line_total,
                ])->all(),
            ];

            $contextBase = [
                'outstanding' => $credit['outstanding'],
                'credit_limit' => $credit['credit_limit'],
                'available_credit' => $credit['available_credit'],
                'overdue_days' => $credit['overdue_days'],
                'projected_outstanding' => $projectedOutstanding,
                'order_total' => $grandTotal,
            ];

            if ($priceNeedsApproval) {
                $payload = $snapshot + ['violations' => $priceViolations];
                foreach ($order->lines as $line) {
                    $payload['line_rate_'.$line->id] = (float) $line->rate;
                }

                $this->approvals->create(
                    ApprovalType::PRICE_VARIANCE,
                    $owner,
                    $payload,
                    $contextBase + [
                        'risk_summary' => count($priceViolations).' line(s) below effective/floor price on '.$order->so_number,
                        'effective_prices' => collect($priceViolations)->mapWithKeys(
                            fn ($v) => [$v['item_code'] => $v['effective_price']]
                        )->all(),
                    ],
                    $order,
                );
            }

            if ($creditNeedsApproval) {
                $this->approvals->create(
                    ApprovalType::CREDIT_BREACH,
                    $owner,
                    $snapshot + [
                        'breach_amount' => round($projectedOutstanding - $credit['credit_limit'], 2),
                    ],
                    $contextBase + [
                        'risk_summary' => sprintf(
                            'Credit breach: order %s + outstanding %s exceeds limit %s (overdue %sd)',
                            format_inr($grandTotal),
                            format_inr($credit['outstanding']),
                            format_inr($credit['credit_limit']),
                            $credit['overdue_days'],
                        ),
                    ],
                    $order,
                );
            }

            return $order->fresh(['lines.product', 'customer', 'owner']);
        });
    }

    public function recomputeTotals(SalesOrder $order): SalesOrder
    {
        $order->load('lines');
        $taxable = (float) $order->lines->sum('line_taxable');
        $gst = (float) $order->lines->sum('line_gst');
        $order->update([
            'total_taxable' => round($taxable, 2),
            'total_gst' => round($gst, 2),
            'grand_total' => round($taxable + $gst, 2),
        ]);

        return $order->fresh(['lines.product']);
    }

    public function applyLineRateModifications(SalesOrder $order, array $resolvedValue): void
    {
        foreach ($resolvedValue as $key => $rate) {
            if (! str_starts_with((string) $key, 'line_rate_')) {
                continue;
            }
            $lineId = (int) str_replace('line_rate_', '', (string) $key);
            $line = $order->lines()->whereKey($lineId)->first();
            if (! $line) {
                continue;
            }
            $rate = (float) $rate;
            $taxable = round((float) $line->qty * $rate, 2);
            $gst = round($taxable * (float) $line->gst_rate_pct / 100, 2);
            $line->update([
                'rate' => $rate,
                'line_taxable' => $taxable,
                'line_gst' => $gst,
                'line_total' => round($taxable + $gst, 2),
            ]);
        }

        $this->recomputeTotals($order);
    }

    public function cancel(SalesOrder $order, User $by): SalesOrder
    {
        if (! in_array($order->status, [SalesOrderStatus::DRAFT, SalesOrderStatus::PENDING_APPROVAL], true)) {
            throw new InvalidArgumentException('Only DRAFT or PENDING_APPROVAL orders can be cancelled.');
        }

        return DB::transaction(function () use ($order, $by) {
            ApprovalRequest::query()
                ->where('entity_type', $order->getMorphClass())
                ->where('entity_id', $order->id)
                ->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])
                ->update([
                    'status' => ApprovalStatus::REJECTED,
                    'l1_note' => 'Order cancelled by '.$by->name,
                    'l1_by_id' => $by->id,
                    'l1_at' => now(),
                ]);

            $order->update(['status' => SalesOrderStatus::CANCELLED]);

            return $order->fresh();
        });
    }

    public function taxSplit(SalesOrder $order): array
    {
        $order->loadMissing('customer');
        $fallbackIntra = $order->customer?->state_code === config('garrisol.company.state_code', '33');
        $tax = self::applyTax((float) $order->total_taxable, 0, $order->tax_mode, $fallbackIntra);
        $gst = $tax['mode'] === 'none' ? 0.0 : (float) $order->total_gst;

        if ($tax['mode'] === 'none') {
            return ['cgst' => 0.0, 'sgst' => 0.0, 'igst' => 0.0, 'intra_state' => false, 'tax_mode' => 'none'];
        }

        if ($tax['mode'] === 'igst') {
            return ['cgst' => 0.0, 'sgst' => 0.0, 'igst' => $gst, 'intra_state' => false, 'tax_mode' => 'igst'];
        }

        $half = round($gst / 2, 2);

        return ['cgst' => $half, 'sgst' => round($gst - $half, 2), 'igst' => 0.0, 'intra_state' => true, 'tax_mode' => 'cgst_sgst'];
    }

    public static function normalizeTaxMode(?string $mode, bool $fallbackIntra): string
    {
        return in_array($mode, ['cgst_sgst', 'igst', 'none'], true)
            ? $mode
            : ($fallbackIntra ? 'cgst_sgst' : 'igst');
    }

    /**
     * @return array{mode:string,pct:float,gst:float,cgst:float,sgst:float,igst:float}
     */
    public static function applyTax(float $taxable, float $gstPct, ?string $taxMode, bool $fallbackIntra): array
    {
        $mode = self::normalizeTaxMode($taxMode, $fallbackIntra);
        if ($mode === 'none') {
            return ['mode' => $mode, 'pct' => 0.0, 'gst' => 0.0, 'cgst' => 0.0, 'sgst' => 0.0, 'igst' => 0.0];
        }

        $gst = round($taxable * $gstPct / 100, 2);
        if ($mode === 'igst') {
            return ['mode' => $mode, 'pct' => $gstPct, 'gst' => $gst, 'cgst' => 0.0, 'sgst' => 0.0, 'igst' => $gst];
        }

        $cgst = round($gst / 2, 2);

        return ['mode' => $mode, 'pct' => $gstPct, 'gst' => $gst, 'cgst' => $cgst, 'sgst' => round($gst - $cgst, 2), 'igst' => 0.0];
    }
}
