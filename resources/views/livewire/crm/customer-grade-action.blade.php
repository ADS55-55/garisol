<div>
    <button type="button" class="gr-btn" wire:click="open">Grading</button>

    @if ($show)
        <div class="gr-modal-backdrop" wire:click.self="$set('show', false)">
            <div class="gr-modal grade-modal">
                <div class="gr-modal-head">
                    <strong>Grading · {{ $customer->name }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('show', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body grade-modal-body">
                    <div class="grade-now">
                        <div>
                            <div class="gr-kpi-label">Current</div>
                            <div class="grade-now-value">
                                @include('partials.grade-badge', ['customer' => $customer])
                                @unless ($customer->grade)
                                    <span class="gr-quiet">No grade</span>
                                @endunless
                            </div>
                        </div>
                        <div>
                            <div class="gr-kpi-label">System suggestion</div>
                            <div class="grade-now-value">
                                @if ($suggestion)
                                    <span class="gr-pill grade-{{ strtolower($suggestion->code) }}">{{ $suggestion->code }}</span>
                                    <span>{{ $suggestion->label }}</span>
                                @else
                                    <span class="gr-quiet">No active grades</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if ($metrics)
                        <div class="grade-metrics">
                            <span>Billed {{ format_inr($metrics['billed']) }}</span>
                            <span>Delay {{ $metrics['delay'] }}d</span>
                            <span>Overdue {{ $metrics['overdue_pct'] }}%</span>
                            <span>Bounces {{ $metrics['bounces'] }}</span>
                        </div>
                    @endif

                    <div>
                        <label class="gr-label">New grade</label>
                        <select class="gr-input" wire:model="gradeId">
                            @foreach ($grades as $grade)
                                <option value="{{ $grade->id }}">{{ $grade->code }} · {{ $grade->label }}</option>
                            @endforeach
                        </select>
                        @error('gradeId') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Reason</label>
                        <textarea class="gr-input" wire:model="reason" rows="3" placeholder="Why this grade"></textarea>
                        @error('reason') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <label class="gr-row">
                        <input type="checkbox" class="gr-check" wire:model="locked">
                        Lock this grade
                    </label>
                    <p class="gr-quiet" style="margin:0;font-size:12px">Locked grades stay put when grades are recalculated. Leave it off to let the system decide later.</p>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="letSystemDecide">Let the system decide</button>
                    <button type="button" class="gr-btn primary" wire:click="save">Save grade</button>
                </div>
            </div>
        </div>
    @endif
</div>
