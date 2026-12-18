<?php

namespace App\Services;

use App\Models\Grn;
use App\Models\SupplierPayment;
use App\Models\SupplierPaymentLine;
use Illuminate\Support\Collection;

class PayablesService
{
    /**
     * @return array{owed:float,paid_suppliers:float,sundry:float,open_grns:int,suppliers:int}
     */
    public function summary(): array
    {
        $open = $this->openGrnRows();

        return [
            'owed' => round($open->sum('open'), 2),
            'paid_suppliers' => round((float) SupplierPayment::query()->where('kind', 'grn')->sum('amount'), 2),
            'sundry' => round((float) SupplierPayment::query()->where('kind', 'sundry')->sum('amount'), 2),
            'open_grns' => $open->count(),
            'suppliers' => $open->pluck('supplier_id')->unique()->count(),
        ];
    }

    /**
     * Posted GRNs that still have an unpaid balance.
     *
     * @return Collection<int, array{id:int,number:string,invoice:?string,date:?string,open:float,supplier_id:int,supplier:string}>
     */
    public function openGrnRows(?int $supplierId = null): Collection
    {
        $paid = SupplierPaymentLine::query()
            ->selectRaw('grn_id, SUM(amount) as paid')
            ->groupBy('grn_id')
            ->pluck('paid', 'grn_id');

        return Grn::query()
            ->with(['lines', 'supplier'])
            ->where('status', 'POSTED')
            ->when($supplierId, fn ($query) => $query->where('supplier_id', $supplierId))
            ->orderBy('id')
            ->get()
            ->map(function (Grn $grn) use ($paid) {
                $value = round($grn->lines->sum(fn ($line) => (float) $line->qty_accepted * (float) $line->rate), 2);
                $open = max(0, round($value - (float) ($paid[$grn->id] ?? 0), 2));

                return [
                    'id' => $grn->id,
                    'number' => $grn->grn_number,
                    'invoice' => $grn->supplier_invoice_no,
                    'date' => $grn->supplier_invoice_date?->format('d M Y'),
                    'open' => $open,
                    'supplier_id' => (int) $grn->supplier_id,
                    'supplier' => $grn->supplier?->name ?? 'Supplier',
                ];
            })
            ->filter(fn (array $row) => $row['open'] > 0.009)
            ->values();
    }
}
