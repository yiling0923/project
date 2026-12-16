<?php

namespace App\Livewire;

use App\Models\User;
use App\Models\UserNotification;
use App\Support\Waiting;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The bell panel (mock js/notify.js, owner 19/11/2026 as P2). One per page, in the shell.
 * The 🔔 buttons (sidebar header; page header on phones) toggle it with the "bell-toggle" window event.
 *  - Waiting for you: worked out live (App\Support\Waiting).
 *  - Updates: what other people did that concerns you (user_notifications, written by Notify::fanout).
 * Clicking an item opens it (and marks the update read). Overview's Reminders use the same "bell-go" event.
 */
class Bell extends Component
{
    public const IC = ['act' => 'clipboard-check', 'good' => 'circle-check', 'warn' => 'pause', 'bad' => 'undo-2', 'info' => 'bell'];

    public const LINKS = ['confirm', 'project', 'campaign', 'roll', 'task', 'ftask'];

    /** The list is only worked out once the bell is opened (the number on the bell comes from the shell). */
    public bool $loaded = false;

    #[Computed]
    public function me(): User
    {
        return Auth::user();
    }

    /** Opening the panel works the list out again, and puts the new number on the bells. */
    public function refreshList(): void
    {
        $this->loaded = true;
        Waiting::forget();
        $this->js('window.pmsBellCount && pmsBellCount('.Waiting::bellCount($this->me).')');
    }

    /** Live sync (user 2026-11-25): an open panel shows the new list; a closed one does nothing. */
    #[On('live-sync')]
    public function liveSync(): void
    {
        if (! $this->loaded) {
            $this->skipRender();

            return;
        }
        Waiting::forget();
    }

    public function markAllRead(): void
    {
        UserNotification::where('user_id', $this->me->id)->whereNull('read_at')->update(['read_at' => now()]);
        $this->refreshList();
    }

    /** "For you" tray › Clear (user 2026-11-25): the updates are read. */
    #[On('bell-clear')]
    public function clearUpdates(): void
    {
        $this->markAllRead();
    }

    /** Open what a notification is about (mock openNote). $nid = the update to mark read; $nids = all of that task's updates (tray). */
    #[On('bell-go')]
    public function go(string $t = '', int $id = 0, ?int $nid = null, array $nids = [], string $act = ''): void
    {
        $ids = array_filter(array_map('intval', [$nid, ...$nids]));
        if ($ids) {
            UserNotification::where('user_id', $this->me->id)->whereKey($ids)->whereNull('read_at')->update(['read_at' => now()]);
        }
        $url = in_array($t, self::LINKS, true) && $id > 0 ? Waiting::url($t, $id, $this->me, $act) : null;
        if ($url) {
            $this->redirect($url);

            return;
        }
        $this->refreshList();
        if ($t !== '') {
            $this->dispatch('toast', message: 'This item is no longer there.', icon: 'info');
        }
    }

    public function render()
    {
        [$wait, $ups, $unread] = $this->loaded
            ? [Waiting::for($this->me), Waiting::updates($this->me), Waiting::unread($this->me)]
            : [[], collect(), 0];

        return view('livewire.bell', compact('wait', 'ups', 'unread'));
    }
}
