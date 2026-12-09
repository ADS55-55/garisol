<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <p class="gr-muted" style="font-size:12px;margin-top:0">
        Format, next number, and reset rule. The generator still prints prefix plus the padded next number.
    </p>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Key</th>
                    <th>Prefix</th>
                    <th>FY</th>
                    <th>Pad</th>
                    <th>Next #</th>
                    <th>Reset</th>
                    <th>Preview</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($series as $row)
                    @php $form = $forms[$row->id] ?? []; @endphp
                    <tr wire:key="series-{{ $row->id }}">
                        <td class="gr-mono" style="font-weight:600">{{ $row->key }}</td>
                        <td>
                            <input class="gr-input sm" style="min-width:120px" wire:model="forms.{{ $row->id }}.prefix">
                            @error('prefix') <div class="gr-error">{{ $message }}</div> @enderror
                        </td>
                        <td>
                            <input class="gr-input sm" style="width:90px" wire:model="forms.{{ $row->id }}.fy_label">
                        </td>
                        <td>
                            <input class="gr-input sm" style="width:70px" type="number" wire:model="forms.{{ $row->id }}.pad_length">
                        </td>
                        <td>
                            <input class="gr-input sm" style="width:90px" type="number" wire:model="forms.{{ $row->id }}.next_number">
                        </td>
                        <td>
                            <select class="gr-input sm" wire:model="forms.{{ $row->id }}.reset_rule">
                                <option value="yearly">Yearly (FY)</option>
                                <option value="never">Never</option>
                            </select>
                        </td>
                        <td class="gr-mono" style="font-size:11px">
                            {{ ($form['prefix'] ?? $row->prefix) }}{{ str_pad((string) ($form['next_number'] ?? $row->next_number), (int) ($form['pad_length'] ?? $row->pad_length), '0', STR_PAD_LEFT) }}
                        </td>
                        <td>
                            @can('update', $row)
                                <button type="button" class="gr-btn primary" wire:click="save({{ $row->id }})">Save</button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
