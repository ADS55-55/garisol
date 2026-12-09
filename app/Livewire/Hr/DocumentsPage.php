<?php

namespace App\Livewire\Hr;

use App\Models\HrDocument;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.garrisol')]
#[Title('Documents & Policies')]
class DocumentsPage extends Component
{
    use WithFileUploads;

    public string $workspace = 'HR';

    public string $title = '';

    public string $category = 'Policy';

    public string $audience = 'all';

    public $file;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('hr.view'), 403);
    }

    public function publish(): void
    {
        $this->validate(['title' => 'required|string|max:160']);
        $path = $this->file ? $this->file->store('hr-documents', 'public') : null;
        HrDocument::query()->create([
            'title' => $this->title,
            'category' => $this->category,
            'audience' => $this->audience,
            'path' => $path,
            'original_name' => $this->file?->getClientOriginalName(),
            'published_by' => auth()->id(),
            'published_at' => now(),
        ]);
        $this->reset(['title', 'file']);
    }

    public function render()
    {
        return view('livewire.hr.documents-page', [
            'documents' => HrDocument::query()->withCount('acks')->latest()->get(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Documents & Policies']);
    }
}
