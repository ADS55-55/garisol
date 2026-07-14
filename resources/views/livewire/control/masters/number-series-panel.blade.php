<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <p class="gr-muted" style="font-size:12px;margin-top:0">
        Prefix and FY label are editable. Next number is system-owned and cannot be changed here.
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
                            <input class="gr-input sm" style="width:90px" value="{{ $form['next_number'] ?? $row->next_number }}" disabled title="Next number is not editable">
                        </td>
                        <td class="gr-mono" style="font-size:11px">
                            {{ ($form['prefix'] ?? $row->prefix) }}/{{ ($form['fy_label'] ?? $row->fy_label) }}/{{ str_pad((string) ($form['next_number'] ?? $row->next_number), (int) ($form['pad_length'] ?? $row->pad_length), '0', STR_PAD_LEFT) }}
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
