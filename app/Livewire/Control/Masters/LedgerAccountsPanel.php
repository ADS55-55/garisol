<?php

namespace App\Livewire\Control\Masters;

use App\Enums\AccountGroup;
use App\Models\LedgerAccount;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Component;

class LedgerAccountsPanel extends Component
{
    use AuthorizesRequests;

    public string $search = '';

    public string $activeGroup = 'asset';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $group = '';

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', LedgerAccount::class);
        LedgerAccount::ensureSystemAccounts();
        $this->group = $this->activeGroup;
    }

    public function showGroup(string $group): void
    {
        $this->activeGroup = AccountGroup::from($group)->value;
        $this->search = '';
    }

    public function openCreate(): void
    {
        $this->authorize('create', LedgerAccount::class);
        $this->editingId = null;
        $this->name = '';
        $this->group = $this->activeGroup;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $account = LedgerAccount::query()->findOrFail($id);
        $this->authorize('update', $account);

        if ($account->is_system) {
            return;
        }

        $this->editingId = $account->id;
        $this->name = $account->name;
        $this->group = $account->group->value;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->name = trim($this->name);

        $validated = $this->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('ledger_accounts', 'name')->whereNull('deleted_at')->ignore($this->editingId),
            ],
            'group' => ['required', Rule::enum(AccountGroup::class)],
        ], [
            'name.unique' => 'An account with this name is already in the master.',
        ], [
            'name' => 'account name',
            'group' => 'group',
        ]);

        $payload = [
            'name' => $validated['name'],
            'group' => $validated['group'],
        ];

        if ($this->editingId) {
            $account = LedgerAccount::query()->findOrFail($this->editingId);
            $this->authorize('update', $account);
            abort_if($account->is_system, 403);
            $account->update($payload);
            $this->flash = 'Account updated.';
        } else {
            $this->authorize('create', LedgerAccount::class);
            LedgerAccount::create($payload + [
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 100,
            ]);
            $this->flash = 'Account added.';
        }

        $this->activeGroup = $validated['group'];
        $this->showModal = false;
    }

    public function delete(int $id): void
    {
        $account = LedgerAccount::query()->findOrFail($id);
        $this->authorize('delete', $account);

        if ($account->is_system) {
            $this->flash = 'This account is part of the books and stays.';

            return;
        }

        $account->delete();
        $this->flash = 'Account removed.';
    }

    public function render()
    {
        $group = AccountGroup::tryFrom($this->activeGroup) ?? AccountGroup::Asset;
        $this->activeGroup = $group->value;

        $accounts = LedgerAccount::query()
            ->where('group', $group->value)
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('livewire.control.masters.ledger-accounts-panel', [
            'groups' => AccountGroup::inOrder(),
            'accounts' => $accounts,
            'active' => $group,
        ]);
    }
}
