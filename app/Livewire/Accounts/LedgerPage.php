<?php

namespace App\Livewire\Accounts;

use App\Models\Customer;
use App\Services\AuditService;
use App\Services\ReceivablesService;
use App\Services\Settings;
use App\Support\SimpleXlsx;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.garrisol')]
#[Title('Customer Ledger')]
class LedgerPage extends Component
{
    public string $workspace = 'ACCOUNTS';

    #[Url]
    public ?int $customer = null;

    public string $preset = 'month';

    public string $from = '';

    public string $to = '';

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
        $today = now()->timezone('Asia/Kolkata');
        $this->preset = 'custom';
        $this->from = ($today->month >= 4 ? $today->copy()->month(4)->startOfMonth() : $today->copy()->subYear()->month(4)->startOfMonth())->toDateString();
        $this->to = $today->toDateString();
    }

    public function applyPreset(string $preset): void
    {
        $this->preset = $preset;
        $today = now()->timezone('Asia/Kolkata');
        if ($preset === 'month') {
            $this->from = $today->copy()->startOfMonth()->toDateString();
            $this->to = $today->toDateString();
        } elseif ($preset === 'quarter') {
            $this->from = $today->copy()->firstOfQuarter()->toDateString();
            $this->to = $today->toDateString();
        }
    }

    public function export(ReceivablesService $receivables): StreamedResponse
    {
        $packed = $this->statementData($receivables);
        abort_unless($packed['customer'], 404);
        $rows = [[$packed['from'], 'Opening', '', '', '', $packed['opening']]];
        foreach ($packed['entries'] as $entry) {
            $rows[] = [$entry['date'], $entry['type'], $entry['ref'], $entry['debit'] ?: '', $entry['credit'] ?: '', $entry['balance']];
        }
        $rows[] = [$packed['to'], 'Closing', '', $packed['debits'], $packed['credits'], $packed['closing']];
        $binary = SimpleXlsx::binary(['Date', 'Type', 'Reference', 'Debit', 'Credit', 'Balance'], $rows);

        return response()->streamDownload(fn () => print ($binary), 'ledger-'.$packed['customer']->customer_code.'.xlsx');
    }

    public function email(ReceivablesService $receivables, AuditService $audit, Settings $settings): void
    {
        $packed = $this->statementData($receivables);
        $customer = $packed['customer'];
        abort_unless($customer, 404);
        if (! $customer->email) {
            $this->flash = $customer->name.' has no email on file.';

            return;
        }

        $company = $settings->company();
        $lines = [$company['legal_name'] ?? 'Garrisol', 'Statement for '.$customer->name, $packed['from'].' to '.$packed['to'], ''];
        $lines[] = 'Opening '.format_inr($packed['opening']);
        foreach ($packed['entries'] as $entry) {
            $lines[] = $entry['date'].' '.$entry['type'].' '.$entry['ref'].' Dr '.format_inr($entry['debit']).' Cr '.format_inr($entry['credit']).' Bal '.format_inr($entry['balance']);
        }
        $lines[] = 'Closing '.format_inr($packed['closing']);

        try {
            Mail::raw(implode("\n", $lines), function ($message) use ($customer, $company) {
                $message->to($customer->email)->subject('Account statement · '.($company['legal_name'] ?? 'Garrisol'));
            });
        } catch (\Throwable $e) {
            $this->flash = 'The statement could not be sent. '.$e->getMessage();

            return;
        }

        $audit->log('ledger.emailed', Customer::class, $customer->id, null, [
            'email' => $customer->email,
            'from' => $packed['from'],
            'to' => $packed['to'],
        ], module: 'accounts', entityLabel: $customer->name);

        $this->flash = 'Statement sent to '.$customer->email.'.';
    }

    public function render(ReceivablesService $receivables)
    {
        return view('livewire.accounts.ledger-page', array_merge(
            $this->statementData($receivables),
            ['customers' => Customer::query()->orderBy('name')->limit(300)->get(['id', 'name', 'customer_code'])],
        ))->layoutData(['workspace' => $this->workspace, 'title' => 'Customer Ledger']);
    }

    /**
     * @return array<string, mixed>
     */
    private function statementData(ReceivablesService $receivables): array
    {
        $customer = $this->customer ? Customer::query()->find($this->customer) : null;
        $from = $this->from ?: now()->startOfMonth()->toDateString();
        $to = $this->to ?: now()->toDateString();
        $all = $customer ? $receivables->customerLedger($customer) : [];
        $opening = 0.0;
        $entries = [];
        foreach ($all as $entry) {
            $date = $entry['date'] ?? '';
            if ($date !== '' && $date < $from) {
                $opening = (float) $entry['balance'];
            } elseif ($date === '' || ($date >= $from && $date <= $to)) {
                $entries[] = $entry;
            }
        }
        $debits = round(collect($entries)->sum('debit'), 2);
        $credits = round(collect($entries)->sum('credit'), 2);
        $closing = $entries === [] ? $opening : (float) $entries[array_key_last($entries)]['balance'];
        $ageing = ['b0_15' => 0, 'b16_30' => 0, 'b31_60' => 0, 'b60' => 0];
        if ($customer) {
            $row = $receivables->ageing('customer')->firstWhere('customer_id', $customer->id);
            if ($row) {
                $ageing = $row;
            }
        }

        return compact('customer', 'from', 'to', 'opening', 'entries', 'debits', 'credits', 'closing', 'ageing');
    }
}
