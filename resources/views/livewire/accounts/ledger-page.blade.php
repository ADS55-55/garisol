<section class="gr-content cust-page">
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    @if ($account)
        <div class="led-statement">
            <div class="led-statement-top">
                <div>
                    <a class="led-back" href="{{ route('accounts.ledger') }}">All customers</a>
                    <h2>{{ $account->name }}</h2>
                    <p>{{ $account->customer_code }}{{ $account->city ? ' · '.$account->city : '' }}</p>
                </div>
                <div class="led-statement-actions">
                    <button type="button" class="gr-btn sm" wire:click="email">Email</button>
                    <button type="button" class="gr-btn sm" wire:click="export">Export</button>
                </div>
            </div>

            <div class="led-filters">
                <input class="gr-input" type="date" wire:model.live="from">
                <span class="gr-quiet">to</span>
                <input class="gr-input" type="date" wire:model.live="to">
                <div class="inv-seg">
                    <button type="button" class="{{ $preset === 'month' ? 'on' : '' }}" wire:click="applyPreset('month')">This month</button>
                    <button type="button" class="{{ $preset === 'quarter' ? 'on' : '' }}" wire:click="applyPreset('quarter')">Quarter</button>
                    <button type="button" class="{{ $preset === 'custom' ? 'on' : '' }}" wire:click="$set('preset', 'custom')">This year</button>
                </div>
            </div>

            <div class="leads-kpi-grid led-kpis">
                <div class="leads-kpi tone-all" style="cursor:default">
                    <div class="leads-kpi-top"><span class="leads-kpi-label">Opening</span></div>
                    <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($opening) }}</div>
                    <div class="leads-kpi-foot">{{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }}</div>
                </div>
                <div class="leads-kpi tone-dropped" style="cursor:default">
                    <div class="leads-kpi-top"><span class="leads-kpi-label">Debit</span></div>
                    <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($debits) }}</div>
                    <div class="leads-kpi-foot">Goods sold, and debit notes</div>
                </div>
                <div class="leads-kpi tone-converted" style="cursor:default">
                    <div class="leads-kpi-top"><span class="leads-kpi-label">Credit</span></div>
                    <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($credits) }}</div>
                    <div class="leads-kpi-foot">Payments, and credit notes</div>
                </div>
                <div class="leads-kpi tone-open" style="cursor:default">
                    <div class="leads-kpi-top"><span class="leads-kpi-label">They owe</span></div>
                    <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($closing) }}</div>
                    <div class="leads-kpi-foot">Closing · {{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}</div>
                </div>
            </div>

            <div class="gr-table-wrap">
                <table class="gr-table led-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Transaction</th>
                            <th>Against</th>
                            <th class="num">Debit</th>
                            <th class="num led-split">Credit</th>
                            <th class="num">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="led-rule">
                            <td>{{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }}</td>
                            <td colspan="2"><b>Opening balance</b></td>
                            <td class="num led-blank">—</td>
                            <td class="num led-blank led-split">—</td>
                            <td class="num"><b>{{ format_inr($opening) }}</b></td>
                        </tr>
                        @forelse ($entries as $entry)
                            <tr wire:key="led-{{ $loop->index }}">
                                <td>{{ $entry['date'] ? \Illuminate\Support\Carbon::parse($entry['date'])->format('d M Y') : '—' }}</td>
                                <td>
                                    <strong>{{ $entry['particular'] ?? $entry['type'] }}</strong>
                                    <small>{{ $entry['ref'] }}</small>
                                </td>
                                <td>{{ $entry['against'] ?? '—' }}</td>
                                <td class="num {{ $entry['debit'] ? 'led-dr' : 'led-blank' }}">{{ $entry['debit'] ? format_inr($entry['debit']) : '—' }}</td>
                                <td class="num led-split {{ $entry['credit'] ? 'led-cr' : 'led-blank' }}">{{ $entry['credit'] ? format_inr($entry['credit']) : '—' }}</td>
                                <td class="num"><b>{{ format_inr($entry['balance']) }}</b></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="gr-muted">No transactions in this period.</td></tr>
                        @endforelse
                        <tr class="led-rule">
                            <td>{{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}</td>
                            <td colspan="2"><b>Closing balance</b></td>
                            <td class="num">{{ format_inr($debits) }}</td>
                            <td class="num led-split">{{ format_inr($credits) }}</td>
                            <td class="num"><b>{{ format_inr($closing) }}</b></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="leads-kpi-grid">
            <div class="leads-kpi tone-open" style="cursor:default">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">They owe us</span>
                    <span class="leads-kpi-icon"><i data-lucide="wallet"></i></span>
                </div>
                <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($summary['owed']) }}</div>
                <div class="leads-kpi-foot">Debit still open after credits</div>
            </div>
            <div class="leads-kpi tone-dropped" style="cursor:default">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">Customers owing</span>
                    <span class="leads-kpi-icon"><i data-lucide="users"></i></span>
                </div>
                <div class="leads-kpi-value">{{ $summary['owing_count'] }}</div>
                <div class="leads-kpi-foot">Balance above zero</div>
            </div>
            <div class="leads-kpi tone-converted" style="cursor:default">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">Settled</span>
                    <span class="leads-kpi-icon"><i data-lucide="circle-check"></i></span>
                </div>
                <div class="leads-kpi-value">{{ $summary['settled'] }}</div>
                <div class="leads-kpi-foot">Debit and credit have met</div>
            </div>
            <div class="leads-kpi tone-hold" style="cursor:default">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">Largest balance</span>
                    <span class="leads-kpi-icon"><i data-lucide="landmark"></i></span>
                </div>
                <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($summary['highest']['balance'] ?? 0) }}</div>
                <div class="leads-kpi-foot">{{ $summary['highest']['name'] ?? 'No one owes anything' }}</div>
            </div>
        </div>

        <div class="rcv-book-bar">
            <div class="leads-search-wrap">
                <i data-lucide="search"></i>
                <input type="search" class="leads-search" placeholder="Search customer…" wire:model.live.debounce.300ms="search">
            </div>
            <select class="gr-input" wire:model.live="sort">
                <option value="owed">Who owes the most</option>
                <option value="debit">Highest debit</option>
                <option value="name">Name</option>
            </select>
            <div class="inv-seg">
                <button type="button" class="{{ $only === 'all' ? 'on' : '' }}" wire:click="$set('only', 'all')">All</button>
                <button type="button" class="{{ $only === 'owing' ? 'on' : '' }}" wire:click="$set('only', 'owing')">Owes us</button>
                <button type="button" class="{{ $only === 'settled' ? 'on' : '' }}" wire:click="$set('only', 'settled')">Settled</button>
            </div>
        </div>

        <div class="gr-table-wrap">
            <table class="gr-table led-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th class="num">Debit</th>
                        <th class="num led-split">Credit</th>
                        <th class="num">They owe</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr wire:key="cust-{{ $row['id'] }}">
                            <td>
                                <strong>{{ $row['name'] }}</strong>
                                <small>{{ $row['code'] }}{{ $row['city'] ? ' · '.$row['city'] : '' }}</small>
                            </td>
                            <td class="num led-dr">{{ $row['debit'] ? format_inr($row['debit']) : '—' }}</td>
                            <td class="num led-cr led-split">{{ $row['credit'] ? format_inr($row['credit']) : '—' }}</td>
                            <td class="num"><b>{{ format_inr($row['balance']) }}</b></td>
                            <td class="num">
                                <a class="gr-btn sm primary" href="{{ route('accounts.ledger', ['customer' => $row['id']]) }}">View ledger</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="gr-muted">No customer matches this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</section>
