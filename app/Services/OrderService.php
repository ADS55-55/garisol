<?php

namespace App\Services;

use App\Enums\ApprovalType;
use App\Enums\SalesOrderStatus;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderLine;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly CreditService $credit,
        private readonly NumberSeriesService $numbers,
        private readonly ApprovalService $approvals,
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
                'rate' => $price['effective_price'],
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
            $intraState = $customer->state_code === $companyState;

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
                $gst = round($taxable * $gstPct / 100, 2);

                $belowFloor = $rate < $price['floor_price'] - 0.0001;
                $belowEffective = $rate < $price['effective_price'] - 0.0001;

                if ($belowFloor || $belowEffective) {
                    $priceViolations[] = [
                        'product_id' => $product->id,
                        'item_code' => $product->item_code,
                        'rate' => $rate,
                        'effective_price' => $price['effective_price'],
                        'floor_price' => $price['floor_price'],
                        'special_rate' => $price['special_rate'],
                        'below_floor' => $belowFloor,
                        'below_effective' => $belowEffective,
                    ];
                }

                $builtLines[] = [
                    'product_id' => $product->id,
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
            $creditBreach = $projectedOutstanding > $credit['credit_limit'] + 0.0001;

            $order = SalesOrder::create([
                'so_number' => $this->numbers->next('SO'),
                'customer_id' => $customer->id,
                'owner_id' => $owner->id,
                'status' => SalesOrderStatus::DRAFT,
                'order_date' => $orderDate,
                'remarks' => $data['remarks'] ?? null,
                'total_taxable' => round($totalTaxable, 2),
                'total_gst' => round($totalGst, 2),
                'grand_total' => $grandTotal,
            ]);

            foreach ($builtLines as $line) {
                SalesOrderLine::create([
                    'so_id' => $order->id,
                    'product_id' => $line['product_id'],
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

            $chain = Setting::query()->where('key', 'approval_chain')->value('value');
            $autoApprove = (bool) (is_array($chain)
                ? ($chain['auto_approve_clean'] ?? config('garrisol.approval.auto_approve_clean', true))
                : config('garrisol.approval.auto_approve_clean', true));

            $hasViolations = $priceViolations !== [] || $creditBreach;

            if (! $hasViolations && $autoApprove) {
                $order->update(['status' => SalesOrderStatus::APPROVED]);

                return $order->fresh(['lines.product', 'customer', 'owner']);
            }

            if (! $hasViolations) {
                // No violations but auto-approve off — still APPROVED (nothing to approve).
                $order->update(['status' => SalesOrderStatus::APPROVED]);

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

            if ($priceViolations !== []) {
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

            if ($creditBreach) {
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
                ->whereIn('status', [\App\Enums\ApprovalStatus::PENDING_L1, \App\Enums\ApprovalStatus::PENDING_L2])
                ->update([
                    'status' => \App\Enums\ApprovalStatus::REJECTED,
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
        $intra = $order->customer?->state_code === config('garrisol.company.state_code', '33');
        $gst = (float) $order->total_gst;

        if ($intra) {
            $half = round($gst / 2, 2);

            return ['cgst' => $half, 'sgst' => $half, 'igst' => 0.0, 'intra_state' => true];
        }

        return ['cgst' => 0.0, 'sgst' => 0.0, 'igst' => $gst, 'intra_state' => false];
    }
}
