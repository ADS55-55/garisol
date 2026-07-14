<?php

namespace App\Livewire\Portal;

use App\Support\NotificationLinks;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Notifications')]
class PortalNotificationsPage extends Component
{
    use WithPagination;

    public function mount(): void
    {
        abort_unless(\App\Support\Navigation::isPortalUser(auth()->user()), 403);
    }

    public function markAsRead(string $id): void
    {
        $n = Auth::user()?->notifications()->whereKey($id)->first();
        if ($n && $n->read_at === null) {
            $n->markAsRead();
        }
    }

    public function markAllAsRead(): void
    {
        Auth::user()?->unreadNotifications->markAsRead();
    }

    public function open(string $id)
    {
        $n = Auth::user()?->notifications()->whereKey($id)->firstOrFail();
        if ($n->read_at === null) {
            $n->markAsRead();
        }

        $url = NotificationLinks::url($n->data ?? []);
        if ($url) {
            return $this->redirect($url, navigate: true);
        }
    }

    public function render()
    {
        $items = Auth::user()->notifications()->latest()->paginate(20);

        return view('livewire.portal.notifications-page', [
            'items' => $items,
        ])->layoutData(['title' => 'Notifications']);
    }
}
