<?php

namespace App\Livewire\Accounts;

use App\Models\Customer;
use App\Models\Journal;
use App\Models\LedgerAccount;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.garrisol')]
class JournalPage extends Component
{
    public string $workspace = 'ACCOUNTS';

    public string $journalDate = '';

    public string $reverseDate = '';

    public bool $publishReverseOnDate = false;

    public string $reference = '';

    public string $notes = '';

    public string $reportingMethod = 'accrual_and_cash';

    /** @var list<array{account_id:string,description:string,contact:string,debit:string,credit:string}> */
    public array $lines = [];

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
        LedgerAccount::ensureSystemAccounts();
        $this->journalDate = now()->timezone('Asia/Kolkata')->toDateString();
        $this->lines = [$this->blankLine(), $this->blankLine()];
    }

    public function addLine(): void
    {
        $this->lines[] = $this->blankLine();
    }

    public function removeLine(int $index): void
    {
        if (count($this->lines) <= 2) {
            return;
        }

        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function updatedLines(mixed $value, string $key): void
    {
        if (! str_contains($key, '.')) {
            return;
        }

        [$index, $side] = explode('.', $key, 2);
        if (! in_array($side, ['debit', 'credit'], true) || (float) $value <= 0) {
            return;
        }

        $other = $side === 'debit' ? 'credit' : 'debit';
        $this->lines[(int) $index][$other] = '';
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);

        $allowed = LedgerAccount::query()->where('is_system', false)->where('is_active', true)->pluck('id')->all();

        $this->validate([
            'journalDate' => ['required', 'date'],
            'reverseDate' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['required', 'string', 'max:500'],
            'reportingMethod' => ['required', 'in:accrual_and_cash,accrual,cash'],
        ], [], [
            'journalDate' => 'date',
            'reverseDate' => 'reverse journal date',
            'notes' => 'notes',
        ]);

        $prepared = [];
        foreach ($this->lines as $index => $line) {
            $debit = round((float) ($line['debit'] !== '' ? $line['debit'] : 0), 2);
            $credit = round((float) ($line['credit'] !== '' ? $line['credit'] : 0), 2);
            $accountId = (int) ($line['account_id'] ?? 0);

            if ($accountId === 0 && $debit === 0.0 && $credit === 0.0 && trim((string) ($line['description'] ?? '')) === '') {
                continue;
            }

            if ($accountId === 0 || ! in_array($accountId, $allowed, true)) {
                $this->addError('lines.'.$index.'.account_id', 'Choose one of your own accounts.');

                return;
            }

            if ($debit > 0 && $credit > 0) {
                $this->addError('lines.'.$index.'.debit', 'A line is either a debit or a credit.');

                return;
            }

            if ($debit <= 0 && $credit <= 0) {
                $this->addError('lines.'.$index.'.debit', 'Enter a debit or a credit.');

                return;
            }

            $prepared[] = [
                'ledger_account_id' => $accountId,
                'description' => trim((string) ($line['description'] ?? '')) ?: null,
                'contact_name' => trim((string) ($line['contact'] ?? '')) ?: null,
                'debit' => $debit,
                'credit' => $credit,
            ];
        }

        if (count($prepared) < 2) {
            $this->addError('lines', 'A journal needs at least two lines.');

            return;
        }

        $debitTotal = round(collect($prepared)->sum('debit'), 2);
        $creditTotal = round(collect($prepared)->sum('credit'), 2);

        if ($debitTotal <= 0 || abs($debitTotal - $creditTotal) > 0.001) {
            $this->addError('lines', 'Debits and credits have to match.');

            return;
        }

        DB::transaction(function () use ($prepared) {
            $journal = Journal::create([
                'journal_no' => Journal::nextNumber(),
                'journal_date' => $this->journalDate,
                'reverse_date' => $this->reverseDate !== '' ? $this->reverseDate : null,
                'publish_reverse_on_date' => $this->publishReverseOnDate,
                'reference' => trim($this->reference) ?: null,
                'notes' => trim($this->notes),
                'reporting_method' => $this->reportingMethod,
                'created_by_id' => auth()->id(),
            ]);

            foreach ($prepared as $line) {
                $journal->lines()->create($line);
            }

            if ($this->reverseDate !== '') {
                $reversal = Journal::create([
                    'journal_no' => Journal::nextNumber(),
                    'journal_date' => $this->reverseDate,
                    'reference' => $journal->journal_no,
                    'notes' => 'Reversal of '.$journal->journal_no,
                    'reporting_method' => $this->reportingMethod,
                    'created_by_id' => auth()->id(),
                ]);

                foreach ($prepared as $line) {
                    $reversal->lines()->create([
                        'ledger_account_id' => $line['ledger_account_id'],
                        'description' => $line['description'],
                        'contact_name' => $line['contact_name'],
                        'debit' => $line['credit'],
                        'credit' => $line['debit'],
                    ]);
                }
            }
        });

        $this->reset(['reference', 'notes', 'reverseDate', 'publishReverseOnDate']);
        $this->lines = [$this->blankLine(), $this->blankLine()];
        $this->journalDate = now()->timezone('Asia/Kolkata')->toDateString();
        $this->flash = 'Journal saved.';
    }

    public function render()
    {
        $debit = 0.0;
        $credit = 0.0;
        foreach ($this->lines as $line) {
            $debit += (float) ($line['debit'] !== '' ? $line['debit'] : 0);
            $credit += (float) ($line['credit'] !== '' ? $line['credit'] : 0);
        }

        return view('livewire.accounts.journal-page', [
            'accounts' => LedgerAccount::query()->where('is_system', false)->where('is_active', true)->orderBy('name')->get(),
            'customers' => Customer::query()->orderBy('name')->limit(200)->get(['id', 'name']),
            'suppliers' => Supplier::query()->orderBy('name')->limit(200)->get(['id', 'name']),
            'journals' => Journal::query()->with('lines.account')->latest('journal_date')->latest('id')->limit(12)->get(),
            'nextNumber' => Journal::nextNumber(),
            'debitTotal' => round($debit, 2),
            'creditTotal' => round($credit, 2),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Journals']);
    }

    /**
     * @return array{account_id:string,description:string,debit:string,credit:string}
     */
    private function blankLine(): array
    {
        return ['account_id' => '', 'description' => '', 'contact' => '', 'debit' => '', 'credit' => ''];
    }
}
