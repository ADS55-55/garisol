<section class="portal-pad">
    <section class="portal-flow">
        <div class="portal-flow-head">
            <a href="{{ route('portal.today') }}" class="portal-back" wire:navigate>
                <i data-lucide="arrow-left"></i> Today
            </a>
            @include('livewire.portal.partials.meet-progress', ['meetStep' => 2])
            <div class="portal-step-meta">Step 2 of 3 · {{ $returnVisit ? 'Return visit' : 'First prospect' }}</div>
            <h1 class="portal-flow-title">Log the visit</h1>
            <p class="portal-flow-sub">
                {{ $lead->company_name }}
                @if ($lead->city) · {{ $lead->city }} @endif
                @if ($lead->contact_name)
                    <span class="portal-flow-contact">{{ $lead->contact_name }}</span>
                @endif
            </p>
        </div>

        <form wire:submit.prevent="save" class="portal-flow-card">
            <div class="portal-flow-field">
                <span class="gr-label">Visit type</span>
                <div class="portal-visit-type">{{ $returnVisit ? 'Return visit' : 'First prospect' }}</div>
            </div>

            @if ($sampleAlreadyGiven)
                <div class="portal-sample-given" role="status">
                    <span class="portal-sample-given-icon"><i data-lucide="flask-conical"></i></span>
                    <div>
                        <strong>Sample already given</strong>
                        <p>
                            They've already received {{ $givenSampleNames->isNotEmpty() ? $givenSampleNames->join(', ') : 'a sample' }}{{ $sampleGivenAt ? ' on '.$sampleGivenAt->timezone('Asia/Kolkata')->format('d M Y') : '' }}.
                            This is another meeting — ask how it went.
                        </p>
                    </div>
                </div>
            @endif

            <div class="portal-flow-field">
                <label class="gr-label" for="customer_response">Customer response</label>
                <textarea
                    class="gr-input portal-textarea"
                    id="customer_response"
                    wire:model.live="customer_response"
                    rows="4"
                    placeholder="What did they say? Price concerns, product interest, timing…"
                    required
                ></textarea>
                @error('customer_response')<div class="gr-error">{{ $message }}</div>@enderror
            </div>

            <div class="portal-flow-field">
                <span class="gr-label">Outcome</span>
                <div class="portal-outcome-grid" role="radiogroup" aria-label="Visit outcome">
                    @foreach ($outcomes as $option)
                        <button
                            type="button"
                            class="portal-outcome {{ $outcome === $option['value'] ? 'is-selected' : '' }}"
                            wire:click.prevent="selectOutcome('{{ $option['value'] }}')"
                            role="radio"
                            aria-checked="{{ $outcome === $option['value'] ? 'true' : 'false' }}"
                        >
                            <span class="portal-outcome-icon"><i data-lucide="{{ $option['icon'] }}"></i></span>
                            <span class="portal-outcome-text">
                                <strong>{{ $option['label'] }}</strong>
                                <small>{{ $option['hint'] }}</small>
                            </span>
                        </button>
                    @endforeach
                </div>
                @error('outcome')<div class="gr-error">{{ $message }}</div>@enderror
            </div>

            <button
                type="button"
                class="portal-outcome {{ $giveSample ? 'is-selected' : '' }}"
                wire:click.prevent="toggleGiveSample"
            >
                <span class="portal-outcome-icon"><i data-lucide="flask-conical"></i></span>
                <span class="portal-outcome-text">
                    <strong>Give sample</strong>
                    <small>
                        @if ($giveSample)
                            Negotiating is selected · add one or more materials
                        @elseif ($sampleAlreadyGiven)
                            Give another sample if they need more
                        @else
                            Leaves with them · sets Negotiating
                        @endif
                    </small>
                </span>
            </button>

            @if ($giveSample)
                <div class="portal-sample" wire:key="sample-block">
                    <div class="portal-sample-head">
                        <span class="gr-label">Sample</span>
                        <small>Stock leaves only after approval. Then it is marked as given.</small>
                    </div>

                    @error('sampleLines')<div class="gr-error">{{ $message }}</div>@enderror

                    @foreach ($sampleLines as $i => $line)
                        @php $meta = $lineMeta[$i] ?? ['packs' => collect(), 'lots' => collect(), 'pack' => null, 'qty' => 0]; @endphp
                        <div class="portal-sample-line" wire:key="sample-line-{{ $i }}">
                            <div class="portal-sample-line-top">
                                <strong>Sample {{ $i + 1 }}</strong>
                                @if (count($sampleLines) > 1)
                                    <button type="button" class="portal-sample-remove" wire:click="removeSampleLine({{ $i }})">Remove</button>
                                @endif
                            </div>

                            <div class="portal-flow-field">
                                <label class="gr-label" for="sample-product-{{ $i }}">Material</label>
                                <select class="gr-input" id="sample-product-{{ $i }}" wire:model.live="sampleLines.{{ $i }}.product_id">
                                    <option value="">Choose from inventory</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->item_code }} — {{ $product->name }}</option>
                                    @endforeach
                                </select>
                                @error('sampleLines.'.$i.'.product_id')<div class="gr-error">{{ $message }}</div>@enderror
                            </div>

                            @if (($meta['packs'] ?? collect())->isNotEmpty())
                                <div class="portal-flow-field">
                                    <span class="gr-label">Packing</span>
                                    <div class="so-packs">
                                        @foreach ($meta['packs'] as $pack)
                                            <button
                                                type="button"
                                                class="{{ (string) ($line['pack_size_id'] ?? '') === (string) $pack->id ? 'on' : '' }}"
                                                wire:click="chooseSamplePack({{ $i }}, '{{ $pack->id }}')"
                                            >{{ $pack->label }}</button>
                                        @endforeach
                                    </div>
                                    @error('sampleLines.'.$i.'.pack_size_id')<div class="gr-error">{{ $message }}</div>@enderror
                                </div>
                            @endif

                            @if (($meta['lots'] ?? collect())->isNotEmpty())
                                <div class="portal-flow-field">
                                    <label class="gr-label" for="sample-batch-{{ $i }}">Batch</label>
                                    <select class="gr-input" id="sample-batch-{{ $i }}" wire:model.live="sampleLines.{{ $i }}.batch_id">
                                        <option value="">Choose a batch</option>
                                        @foreach ($meta['lots'] as $lot)
                                            <option value="{{ $lot['id'] }}">{{ $lot['batch_no'] }} · {{ $lot['bin'] }} · {{ rtrim(rtrim(number_format($lot['available'], 3, '.', ''), '0'), '.') }} available</option>
                                        @endforeach
                                    </select>
                                    @error('sampleLines.'.$i.'.batch_id')<div class="gr-error">{{ $message }}</div>@enderror
                                </div>
                            @elseif ($line['product_id'] && (($meta['packs'] ?? collect())->isEmpty() || ($line['pack_size_id'] ?? '') !== ''))
                                <p class="gr-quiet" style="margin:0">No saleable batches{{ ($meta['packs'] ?? collect())->isNotEmpty() ? ' in this packing' : '' }}.</p>
                            @endif

                            <div class="portal-flow-field">
                                <label class="gr-label" for="sample-qty-{{ $i }}">
                                    {{ ($meta['pack'] ?? null) ? 'How many packs' : 'Quantity' }}
                                </label>
                                <input
                                    class="gr-input"
                                    id="sample-qty-{{ $i }}"
                                    type="number"
                                    min="0"
                                    step="0.001"
                                    wire:model.live="sampleLines.{{ $i }}.pack_count"
                                    placeholder="0"
                                >
                                @if (($meta['pack'] ?? null) && ($meta['qty'] ?? 0) > 0)
                                    <small class="gr-quiet">{{ rtrim(rtrim(number_format($meta['qty'], 3, '.', ''), '0'), '.') }} {{ $meta['product']?->uom ?: 'kg' }} total</small>
                                @endif
                                @error('sampleLines.'.$i.'.pack_count')<div class="gr-error">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    @endforeach

                    <button type="button" class="gr-btn" wire:click="addSampleLine">
                        <i data-lucide="plus"></i> Add another sample
                    </button>

                    <div class="portal-flow-field">
                        <label class="gr-label" for="sampleFeedback">Feedback to collect</label>
                        <textarea class="gr-input portal-textarea" id="sampleFeedback" rows="3" wire:model="sampleFeedback" placeholder="What should they tell us after trying these samples?"></textarea>
                        @error('sampleFeedback')<div class="gr-error">{{ $message }}</div>@enderror
                    </div>
                </div>
            @endif

            @if ($outcome === 'NEGOTIATING')
                <div class="portal-negotiate" wire:key="negotiate-fields">
                    <div class="portal-flow-field">
                        <label class="gr-label" for="next_action">Next action</label>
                        <input
                            class="gr-input"
                            id="next_action"
                            type="text"
                            wire:model.live="next_action"
                            placeholder="e.g. Bring revised softener quote"
                            required
                        >
                        @error('next_action')<div class="gr-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="portal-flow-field">
                        <label class="gr-label" for="next_action_date">When should you come back?</label>
                        <input
                            class="gr-input"
                            id="next_action_date"
                            type="date"
                            wire:model.live="next_action_date"
                            min="{{ now()->toDateString() }}"
                            required
                        >
                        @error('next_action_date')<div class="gr-error">{{ $message }}</div>@enderror
                    </div>
                </div>
            @endif

            <div class="portal-flow-actions">
                <a href="{{ route('portal.today') }}" class="gr-btn" wire:navigate>Cancel</a>
                <button type="submit" class="gr-btn primary portal-flow-cta" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">
                        {{ $giveSample ? 'Send sample for approval' : ($outcome === 'INTERESTED' ? 'Continue to onboarding' : 'Save visit') }}
                    </span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
            </div>
        </form>
    </section>
</section>
