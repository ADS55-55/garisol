<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <x-data-table-toolbar :search="$search" :per-page="$perPage">
        @can('create', App\Models\HsnCode::class)
            <button type="button" class="gr-btn primary" wire:click="openCreate">New HSN</button>
        @endcan
    </x-data-table-toolbar>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('code')">HSN code</th>
                    <th class="gr-sortable" wire:click="sortBy('cgst_pct')">CGST</th>
                    <th class="gr-sortable" wire:click="sortBy('sgst_pct')">SGST</th>
                    <th class="gr-sortable" wire:click="sortBy('intra_gst_pct')">Intra-state</th>
                    <th class="gr-sortable" wire:click="sortBy('inter_gst_pct')">IGST</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($codes as $hsn)
                    <tr wire:key="hsn-{{ $hsn->id }}">
                        <td class="gr-mono" style="font-weight:600">{{ $hsn->code }}</td>
                        <td class="gr-mono">{{ rtrim(rtrim((string) $hsn->cgst_pct, '0'), '.') }}%</td>
                        <td class="gr-mono">{{ rtrim(rtrim((string) $hsn->sgst_pct, '0'), '.') }}%</td>
                        <td class="gr-mono">{{ rtrim(rtrim((string) $hsn->intra_gst_pct, '0'), '.') }}%</td>
                        <td class="gr-mono">{{ rtrim(rtrim((string) $hsn->inter_gst_pct, '0'), '.') }}%</td>
                        <td>
                            <div class="gr-row" style="justify-content:flex-end">
                                @can('update', $hsn)
                                    <button type="button" class="gr-btn" wire:click="openEdit({{ $hsn->id }})">Edit</button>
                                @endcan
                                @can('delete', $hsn)
                                    <button type="button" class="gr-btn danger" wire:click="delete({{ $hsn->id }})" wire:confirm="Remove this HSN code?">Remove</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="gr-muted">No HSN codes yet. Add a code, then type CGST, SGST, intra-state, or IGST — the other three follow.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$codes" />

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <div>
                        <strong>{{ $editingId ? 'Edit HSN code' : 'New HSN code' }}</strong>
                        <p>Type any one rate. CGST and SGST stay equal, and their sum is both the intra-state rate and IGST.</p>
                    </div>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:14px">
                    <div>
                        <label class="gr-label">HSN code</label>
                        <input class="gr-input gr-mono" wire:model="code" inputmode="numeric" placeholder="27101290" autocomplete="off">
                        @error('code') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">CGST %</label>
                            <input class="gr-input gr-mono" type="number" min="0" max="100" step="0.01" wire:model.blur="cgstPct" placeholder="9">
                            <div class="gr-muted" style="margin-top:6px;font-size:12px">SGST matches this. Intra-state and IGST become double.</div>
                            @error('cgstPct') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">SGST %</label>
                            <input class="gr-input gr-mono" type="number" min="0" max="100" step="0.01" wire:model.blur="sgstPct" placeholder="9">
                            <div class="gr-muted" style="margin-top:6px;font-size:12px">Same as CGST.</div>
                            @error('sgstPct') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Intra-state GST %</label>
                            <input class="gr-input gr-mono" type="number" min="0" max="100" step="0.01" wire:model.blur="intraGstPct" placeholder="18">
                            <div class="gr-muted" style="margin-top:6px;font-size:12px">Same state. Splits equally into CGST and SGST.</div>
                            @error('intraGstPct') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">IGST %</label>
                            <input class="gr-input gr-mono" type="number" min="0" max="100" step="0.01" wire:model.blur="interGstPct" placeholder="18">
                            <div class="gr-muted" style="margin-top:6px;font-size:12px">Other states. Splits the same way as intra-state.</div>
                            @error('interGstPct') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save">Save</button>
                </div>
            </div>
        </div>
    @endif
</div>
