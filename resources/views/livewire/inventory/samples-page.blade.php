<section class="gr-content" x-on:keydown.escape.window="$wire.closeDrawer()">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Samples & Trials</h1>
            <p class="gr-subheading">Every sample from receipt or issue, through each trial version, to a final decision.</p>
        </div>
        <div class="inv-actions">
            @can('inventory.create')
                <button type="button" class="gr-btn" wire:click="openReceive"><i data-lucide="package-open"></i> Receive sample</button>
                <a class="gr-btn primary" href="{{ route('inv.outward') }}"><i data-lucide="plus"></i> Issue sample</a>
            @endcan
        </div>
    </div>
    <x-inv-links
        :uses="['Outward (sample issue)', 'CRM Customers & Leads', 'CTRL Trial parameters', 'Users']"
        :feeds="['Notifications to MD', 'CMD Action inbox', 'CMD Inventory view', 'RPT Trial reports']"
    />
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="inv-toolbar">
        <input class="gr-input" style="max-width:280px" placeholder="Search sample, product, customer…" wire:model.live.debounce.300ms="search">
    </div>

    <div class="inv-board">
        @foreach ($columns as $key => [$label, $color])
            @php $items = $samples->where('status', $key); @endphp
            <div class="inv-col">
                <div class="inv-col-h"><i style="background:{{ $color }}"></i>{{ $label }}<span>{{ $items->count() }}</span></div>
                @foreach ($items as $sample)
                    @php $days = (int) $sample->created_at?->startOfDay()->diffInDays(now()->startOfDay()); @endphp
                    <button type="button" class="inv-scard" wire:click="open({{ $sample->id }})" wire:key="smp-{{ $sample->id }}">
                        <div class="id"><span>{{ $sample->sample_no }}</span><span class="gr-pill">{{ $sample->version_label }}</span></div>
                        <div class="p">{{ $sample->product_name }}</div>
                        <div class="m">{{ $sample->customer_name ?: 'No customer' }}</div>
                        <div class="ft">
                            @if ($sample->result)
                                <span class="gr-pill {{ $sample->result === 'Approved' ? '' : 'danger' }}">{{ $sample->result }}</span>
                            @elseif ($sample->status === 'received' && $days > $sampleDays)
                                <span class="gr-pill danger">{{ $days }}d waiting</span>
                            @else
                                <span class="gr-pill">{{ $days }}d</span>
                            @endif
                            <span class="gr-quiet">{{ $sample->salesperson_name }}</span>
                        </div>
                    </button>
                @endforeach
            </div>
        @endforeach
    </div>

    @if ($showReceive)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong style="font-size:18px">Receive sample</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('showReceive', false)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body" style="min-height:0">
                <div class="inv-form">
                    <div>
                        <label class="gr-label">Received from</label>
                        <select class="gr-input" wire:model="source">
                            <option value="supplier">Supplier</option>
                            <option value="own_manufacturing_rnd">Own manufacturing / R&D</option>
                            <option value="customer_material">Customer material</option>
                            <option value="third_party_lab">Third-party lab</option>
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Supplier / party</label>
                        <input class="gr-input" wire:model="partyName">
                    </div>
                    <div class="s2">
                        <label class="gr-label">Product in master</label>
                        <select class="gr-input" wire:model.live="productId">
                            <option value="">Not in the product master</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}">{{ $product->item_code }} — {{ $product->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @unless ($productId)
                        <div class="s2">
                            <label class="gr-label">Product name</label>
                            <input class="gr-input" wire:model="productName">
                            @error('productName') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    @endunless
                    <div>
                        <label class="gr-label">Quantity</label>
                        <input class="gr-input" type="number" step="0.001" wire:model="qty">
                        @error('qty') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Unit</label>
                        <input class="gr-input" wire:model="unit">
                    </div>
                    <div>
                        <label class="gr-label">Pack</label>
                        <input class="gr-input" wire:model="packDescription" placeholder="1 kg bottle">
                    </div>
                    <div>
                        <label class="gr-label">Storage / custody</label>
                        <input class="gr-input" wire:model="custody">
                    </div>
                    <div class="s2">
                        <label class="gr-label">Customer</label>
                        <select class="gr-input" wire:model="customerId">
                            <option value="">—</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <p class="gr-quiet" style="margin-top:12px">Saving notifies Management users.</p>
            </div>
            <div class="inv-drawer-foot">
                <button type="button" class="gr-btn" wire:click="$set('showReceive', false)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="saveReceived">Save sample</button>
            </div>
        </aside>
    @endif

    @if ($openSample)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <div>
                    <strong style="font-size:18px">{{ $openSample->sample_no }}</strong>
                    <div class="gr-quiet">{{ $openSample->product_name }} · <span class="gr-pill">{{ $openSample->version_label }}</span></div>
                </div>
                <button type="button" class="gr-icon-btn" wire:click="closeDrawer" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body" style="min-height:0">
                <div class="inv-meta">
                    <div><small>Customer</small><b>{{ $openSample->customer_name ?: '—' }}</b></div>
                    <div><small>Salesperson</small><b>{{ $openSample->salesperson_name ?: '—' }}</b></div>
                    <div><small>Quantity</small><b>{{ rtrim(rtrim(number_format((float) $openSample->qty, 3, '.', ''), '0'), '.') }} {{ $openSample->unit }}</b></div>
                    <div><small>Custody</small><b>{{ $openSample->custody ?: '—' }}</b></div>
                </div>
                <div class="inv-tabs">
                    @foreach (['trials' => 'Trials & versions', 'eval' => 'Evaluation', 'docs' => 'Reports & media', 'custody' => 'Custody history'] as $key => $label)
                        <button type="button" class="{{ $drawerTab === $key ? 'on' : '' }}" wire:click="$set('drawerTab', '{{ $key }}')">{{ $label }}</button>
                    @endforeach
                </div>

                @if ($drawerTab === 'trials')
                    <div class="inv-versions">
                        @foreach ($openSample->versions as $version)
                            <div class="ver {{ $version->locked_at ? '' : 'cur' }}">
                                <div class="vb">{{ $version->label }}</div>
                                <div class="vc">
                                    <div class="top"><b>{{ $version->party ?: 'Trial' }}</b>
                                        @if ($version->result)<span class="gr-pill {{ $version->result === 'fail' ? 'danger' : '' }}">{{ $version->result }}</span>@endif
                                        <span class="gr-quiet">{{ $version->created_at?->timezone('Asia/Kolkata')->format('d M Y') }} · {{ $version->author?->name }}</span>
                                    </div>
                                    <p>{{ $version->summary ?: ($version->locked_at ? 'Recorded.' : 'In progress.') }}</p>
                                    @if ($version->observations)<p>{{ $version->observations }}</p>@endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="inv-actions" style="margin-top:12px">
                        <button type="button" class="gr-btn" wire:click="$set('drawerTab', 'eval')">Record result</button>
                        <button type="button" class="gr-btn" wire:click="newVersion">New version</button>
                        <button type="button" class="gr-btn" wire:click="sendThirdParty">Send to third party</button>
                    </div>
                    <p class="gr-quiet" style="margin-top:10px">A completed version stays locked. A retrial creates the next version and keeps the earlier record.</p>
                @endif

                @if ($drawerTab === 'eval')
                    @php $latest = $openSample->versions->last(); @endphp
                    @if ($parameters->isNotEmpty())
                        <div class="gr-table-wrap">
                            <table class="gr-table">
                                <thead>
                                    <tr><th>Parameter</th><th>Scoring</th><th class="num">Weight</th><th>Result</th><th>Pass mark</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($parameters as $parameter)
                                        <tr>
                                            <td><b>{{ $parameter->name }}</b></td>
                                            <td class="gr-muted">{{ $parameter->scoring_type?->value ?? $parameter->scoring_type }}</td>
                                            <td class="num">{{ $parameter->weight_percent }}%</td>
                                            <td><input class="gr-input" style="max-width:90px" wire:model.live="scores.{{ $parameter->id }}" @disabled($latest?->locked_at)></td>
                                            <td class="gr-muted">{{ $parameter->pass_mark ?: '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    <div class="inv-score">Overall {{ $weighted !== null ? $weighted : '—' }}</div>
                    <div class="inv-form" style="margin-top:12px">
                        <div class="s2">
                            <label class="gr-label">Observations (required)</label>
                            <textarea class="gr-input" rows="3" wire:model="observations" @disabled($latest?->locked_at)></textarea>
                            @error('observations') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div class="s2">
                            <label class="gr-label">Recommendation (required)</label>
                            <textarea class="gr-input" rows="3" wire:model="recommendation" @disabled($latest?->locked_at)></textarea>
                            @error('recommendation') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">What changed</label>
                            <input class="gr-input" wire:model="summary" @disabled($latest?->locked_at)>
                        </div>
                        <div>
                            <label class="gr-label">Next action</label>
                            <select class="gr-input" wire:model="outcome" @disabled($latest?->locked_at)>
                                <option value="approve">Approve</option>
                                <option value="reject">Reject</option>
                                <option value="retest">Retest</option>
                                <option value="modify">Modify</option>
                                <option value="send_third_party">Send for third-party trial</option>
                                <option value="await_input">Await further input</option>
                            </select>
                        </div>
                    </div>
                    @unless ($latest?->locked_at)
                        <button type="button" class="gr-btn primary" style="margin-top:12px" wire:click="recordResult">Save and lock this version</button>
                    @endunless
                @endif

                @if ($drawerTab === 'docs')
                    <div class="inv-docs">
                        @foreach ($openSample->documents as $document)
                            <a class="gr-card" href="{{ route('control.documents.download', $document) }}">{{ $document->original_name ?: $document->label }}</a>
                        @endforeach
                        <label class="gr-card" style="cursor:pointer">
                            Add a report, spec, or photo
                            <input type="file" wire:model="upload" style="display:block;margin-top:8px">
                        </label>
                    </div>
                    @if ($upload)
                        <button type="button" class="gr-btn primary" style="margin-top:12px" wire:click="saveUpload">Upload</button>
                    @endif
                @endif

                @if ($drawerTab === 'custody')
                    <div class="inv-tl">
                        <div class="e"><b>{{ $openSample->direction === 'issued' ? 'Issued from stock' : 'Received' }}</b><span>{{ $openSample->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i') }} · {{ $openSample->salesperson_name }} · {{ $openSample->custody ?: 'Custody not set' }}</span></div>
                        @foreach ($openSample->versions as $version)
                            <div class="e"><b>{{ $version->label }} {{ $version->locked_at ? 'locked' : 'open' }}</b><span>{{ $version->party }} · {{ $version->created_at?->timezone('Asia/Kolkata')->format('d M Y') }}</span></div>
                        @endforeach
                        @if ($openSample->closed_at)
                            <div class="e"><b>Closed {{ $openSample->result }}</b><span>{{ $openSample->closed_at->timezone('Asia/Kolkata')->format('d M Y H:i') }}</span></div>
                        @endif
                    </div>
                @endif
            </div>
            <div class="inv-drawer-foot">
                <span class="gr-quiet">Management is notified on receipt, a recorded trial, a retrial, and the final decision.</span>
                @if ($openSample->status !== 'done')
                    <button type="button" class="gr-btn danger" wire:click="closeAs('rejected')">Close as rejected</button>
                    <button type="button" class="gr-btn primary" wire:click="closeAs('approved')">Close as approved</button>
                @endif
            </div>
        </aside>
    @endif
</section>
