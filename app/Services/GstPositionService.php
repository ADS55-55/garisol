<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\NoteStatus;
use App\Enums\NoteType;
use App\Models\CreditDebitNote;
use App\Models\Invoice;
use Illuminate\Support\Carbon;

class GstPositionService
{
    /**
     * Output GST comes from sales invoices. Input GST is reserved for purchase bills,
     * which do not carry a tax split yet.
     *
     * @return array{
     *     output: array{cgst:float,sgst:float,igst:float,total:float},
     *     input: array{cgst:float,sgst:float,igst:float,total:float},
     *     difference: array{cgst:float,sgst:float,igst:float,total:float}
     * }
     */
    public function between(string $from, string $to): array
    {
        $from = Carbon::parse($from)->toDateString();
        $to = Carbon::parse($to)->toDateString();
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $output = $this->blank();
        $sales = Invoice::query()
            ->where('status', '!=', InvoiceStatus::CANCELLED->value)
            ->whereDate('invoice_date', '>=', $from)
            ->whereDate('invoice_date', '<=', $to)
            ->selectRaw('COALESCE(SUM(cgst), 0) as cgst, COALESCE(SUM(sgst), 0) as sgst, COALESCE(SUM(igst), 0) as igst')
            ->first();

        $output['cgst'] = round((float) $sales->cgst, 2);
        $output['sgst'] = round((float) $sales->sgst, 2);
        $output['igst'] = round((float) $sales->igst, 2);

        $notes = CreditDebitNote::query()
            ->with('invoice:id,cgst,sgst,igst')
            ->where('status', NoteStatus::APPROVED->value)
            ->whereDate('updated_at', '>=', $from)
            ->whereDate('updated_at', '<=', $to)
            ->get(['invoice_id', 'type', 'gst_amount']);

        foreach ($notes as $note) {
            $sign = $note->type === NoteType::CREDIT ? -1 : 1;
            $split = $this->splitLikeInvoice((float) $note->gst_amount, $note->invoice);
            foreach (['cgst', 'sgst', 'igst'] as $head) {
                $output[$head] = round($output[$head] + ($sign * $split[$head]), 2);
            }
        }

        $output['total'] = round($output['cgst'] + $output['sgst'] + $output['igst'], 2);
        $input = $this->blank();
        $input['total'] = 0.0;

        $difference = $this->blank();
        foreach (['cgst', 'sgst', 'igst', 'total'] as $head) {
            $difference[$head] = round($output[$head] - $input[$head], 2);
        }

        return compact('output', 'input', 'difference');
    }

    /**
     * @return array{cgst:float,sgst:float,igst:float,total:float}
     */
    private function blank(): array
    {
        return ['cgst' => 0.0, 'sgst' => 0.0, 'igst' => 0.0, 'total' => 0.0];
    }

    /**
     * @return array{cgst:float,sgst:float,igst:float}
     */
    private function splitLikeInvoice(float $gst, ?Invoice $invoice): array
    {
        $gst = round($gst, 2);
        if ($gst === 0.0) {
            return ['cgst' => 0.0, 'sgst' => 0.0, 'igst' => 0.0];
        }

        $igst = (float) ($invoice->igst ?? 0);
        $intra = (float) ($invoice->cgst ?? 0) + (float) ($invoice->sgst ?? 0);

        if ($igst > 0 && $intra <= 0) {
            return ['cgst' => 0.0, 'sgst' => 0.0, 'igst' => $gst];
        }

        $cgst = round($gst / 2, 2);

        return ['cgst' => $cgst, 'sgst' => round($gst - $cgst, 2), 'igst' => 0.0];
    }
}
