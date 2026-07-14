<?php

namespace App\Livewire\Control\Masters;

use App\Http\Requests\Control\UpdateNumberSeriesRequest;
use App\Models\NumberSeries;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

class NumberSeriesPanel extends Component
{
    use AuthorizesRequests;

    public array $forms = [];

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', NumberSeries::class);
        $this->loadForms();
    }

    public function save(int $id): void
    {
        $series = NumberSeries::findOrFail($id);
        $this->authorize('update', $series);

        $payload = $this->forms[$id] ?? [];
        // next_number is intentionally excluded — never editable from UI
        unset($payload['next_number'], $payload['key']);

        $validated = Validator::make($payload, (new UpdateNumberSeriesRequest)->rules())->validate();
        $series->update($validated);
        $this->flash = "Series {$series->key} updated.";
        $this->loadForms();
    }

    public function render()
    {
        return view('livewire.control.masters.number-series-panel', [
            'series' => NumberSeries::orderBy('key')->get(),
        ]);
    }

    private function loadForms(): void
    {
        $this->forms = NumberSeries::orderBy('key')->get()->mapWithKeys(function (NumberSeries $row) {
            return [
                $row->id => [
                    'prefix' => $row->prefix,
                    'fy_label' => $row->fy_label,
                    'pad_length' => $row->pad_length,
                    'next_number' => $row->next_number,
                    'key' => $row->key,
                ],
            ];
        })->all();
    }
}
