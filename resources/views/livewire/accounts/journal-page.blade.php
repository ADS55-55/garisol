<section class="gr-content">
    <div class="gr-between" style="align-items:flex-end;margin-bottom:18px">
        <div>
            <h1 style="margin:0;font-size:28px;letter-spacing:-.03em;font-weight:600">New Journal</h1>
        </div>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-table-wrap" style="padding:22px 22px 18px">
        <div style="display:grid;grid-template-columns:220px minmax(0,520px);gap:14px 20px;align-items:center;margin-bottom:22px">
            <label class="gr-label" style="margin:0">Date</label>
            <input type="date" class="gr-input" wire:model="journalDate">

            <label class="gr-label" style="margin:0">Reverse journal date</label>
            <div>
                <input type="date" class="gr-input" wire:model="reverseDate">
                <label class="gr-row" style="margin-top:8px;gap:8px">
                    <input type="checkbox" class="gr-check" wire:model="publishReverseOnDate">
                    <span>Publish the reverse journal only on the reverse journal date</span>
                </label>
                @error('reverseDate') <div class="gr-error">{{ $message }}</div> @enderror
            </div>

            <label class="gr-label" style="margin:0">Journal no.</label>
            <input class="gr-input gr-mono" value="{{ $nextNumber }}" readonly>

            <label class="gr-label" style="margin:0">Reference no.</label>
            <input class="gr-input" wire:model="reference" maxlength="80">

            <label class="gr-label" style="margin:0;align-self:start;padding-top:10px">Notes</label>
            <div>
                <textarea class="gr-input" wire:model="notes" maxlength="500" rows="3" placeholder="Max. 500 characters"></textarea>
                @error('notes') <div class="gr-error">{{ $message }}</div> @enderror
                @error('journalDate') <div class="gr-error">{{ $message }}</div> @enderror
            </div>

            <label class="gr-label" style="margin:0">Reporting method</label>
            <div class="gr-row" style="gap:16px;flex-wrap:wrap">
                <label class="gr-row" style="gap:6px"><input type="radio" wire:model="reportingMethod" value="accrual_and_cash"> Accrual and cash</label>
                <label class="gr-row" style="gap:6px"><input type="radio" wire:model="reportingMethod" value="accrual"> Accrual only</label>
                <label class="gr-row" style="gap:6px"><input type="radio" wire:model="reportingMethod" value="cash"> Cash only</label>
            </div>

            <label class="gr-label" style="margin:0">Currency</label>
            <input class="gr-input" value="INR — Indian Rupee" readonly>
        </div>

        @error('lines') <div class="gr-error" style="margin-bottom:10px">{{ $message }}</div> @enderror

        <table class="gr-table">
            <thead>
                <tr>
                    <th>Account</th>
                    <th>Description</th>
                    <th>Contact</th>
                    <th class="num">Debits</th>
                    <th class="num">Credits</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lines as $index => $line)
                    <tr wire:key="journal-line-{{ $index }}">
                        <td style="min-width:200px">
                            <select class="gr-input" wire:model="lines.{{ $index }}.account_id">
                                <option value="">Select an account</option>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }}</option>
                                @endforeach
                            </select>
                            @error('lines.'.$index.'.account_id') <div class="gr-error">{{ $message }}</div> @enderror
                        </td>
                        <td>
                            <input class="gr-input" wire:model="lines.{{ $index }}.description" placeholder="Description">
                        </td>
                        <td style="min-width:180px">
                            <select class="gr-input" wire:model="lines.{{ $index }}.contact">
                                <option value="">Select contact</option>
                                @if ($customers->isNotEmpty())
                                    <optgroup label="Customers">
                                        @foreach ($customers as $customer)
                                            <option value="{{ $customer->name }}">{{ $customer->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if ($suppliers->isNotEmpty())
                                    <optgroup label="Suppliers">
                                        @foreach ($suppliers as $supplier)
                                            <option value="{{ $supplier->name }}">{{ $supplier->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                        </td>
                        <td>
                            <input class="gr-input gr-mono" type="number" min="0" step="0.01" wire:model.live="lines.{{ $index }}.debit" placeholder="0.00" style="text-align:right">
                            @error('lines.'.$index.'.debit') <div class="gr-error">{{ $message }}</div> @enderror
                        </td>
                        <td>
                            <input class="gr-input gr-mono" type="number" min="0" step="0.01" wire:model.live="lines.{{ $index }}.credit" placeholder="0.00" style="text-align:right">
                        </td>
                        <td>
                            @if (count($lines) > 2)
                                <button type="button" class="gr-icon-btn" wire:click="removeLine({{ $index }})" aria-label="Remove row"><i data-lucide="x"></i></button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <button type="button" class="gr-btn" style="margin-top:12px" wire:click="addLine">Add new row</button>

        <div style="display:flex;justify-content:flex-end;margin-top:18px">
            <table class="gr-table" style="width:auto;min-width:320px">
                <tbody>
                    <tr>
                        <td>Sub total</td>
                        <td class="num gr-mono">{{ format_inr($debitTotal, false) }}</td>
                        <td class="num gr-mono">{{ format_inr($creditTotal, false) }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight:650">Total (₹)</td>
                        <td class="num gr-mono" style="font-weight:650">{{ format_inr($debitTotal, false) }}</td>
                        <td class="num gr-mono" style="font-weight:650">{{ format_inr($creditTotal, false) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="gr-row" style="justify-content:flex-end;margin-top:16px">
            <button type="button" class="gr-btn primary" wire:click="save">Save journal</button>
        </div>
    </div>

    @if ($journals->isNotEmpty())
        <h2 class="gr-section-title" style="margin:22px 0 10px;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:var(--quiet)">Saved</h2>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Journal</th>
                        <th>Notes</th>
                        <th class="num">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($journals as $journal)
                        <tr wire:key="saved-{{ $journal->id }}">
                            <td class="gr-mono">{{ $journal->journal_date->format('d/m/Y') }}</td>
                            <td style="font-weight:600">{{ $journal->journal_no }}</td>
                            <td>{{ $journal->notes }}</td>
                            <td class="num gr-mono">{{ format_inr($journal->lines->sum('debit'), false) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
