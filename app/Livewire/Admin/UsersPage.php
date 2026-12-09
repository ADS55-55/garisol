<?php

namespace App\Livewire\Admin;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Users')]
class UsersPage extends Component
{
    use WithPagination;

    public string $workspace = 'COMMAND';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $user_type = 'AGENT';

    public string $flash = '';

    public function mount(): void
    {
        abort_unless($this->isSuperAdmin(), 403);
    }

    public function createUser(): void
    {
        abort_unless($this->isSuperAdmin(), 403);

        $validated = Validator::make([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'user_type' => $this->user_type,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'user_type' => ['required', Rule::enum(UserType::class)],
        ])->validate();

        $type = UserType::from($validated['user_type']);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'user_type' => $type,
            'is_active' => true,
        ]);

        $user->syncRoles([$type->value]);

        $this->reset(['name', 'email', 'password']);
        $this->user_type = UserType::AGENT->value;
        $this->flash = "Created {$user->name} ({$type->value}).";
        $this->resetPage();
    }

    public function toggleActive(int $userId): void
    {
        abort_unless($this->isSuperAdmin(), 403);

        $user = User::findOrFail($userId);

        if ($user->id === auth()->id()) {
            $this->flash = 'You cannot deactivate your own account.';

            return;
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $this->flash = $user->is_active
            ? "{$user->name} activated."
            : "{$user->name} deactivated.";
    }

    public function render()
    {
        return view('livewire.admin.users-page', [
            'users' => User::query()
                ->orderBy('name')
                ->paginate(15),
            'userTypes' => UserType::cases(),
            'typeLabels' => $this->typeLabels(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function typeLabels(): array
    {
        return [
            UserType::ADMIN->value => 'Super Admin',
            UserType::SALES_HEAD->value => 'Sales Head',
            UserType::IN_HOUSE_SALES->value => 'In-house Sales',
            UserType::AGENT->value => 'Sales Agent',
            UserType::INVENTORY->value => 'Inventory',
            UserType::ACCOUNTS->value => 'Accounts',
            UserType::HR->value => 'HR',
        ];
    }

    private function isSuperAdmin(): bool
    {
        $user = auth()->user();

        return $user
            && ($user->user_type === UserType::ADMIN || $user->hasRole('ADMIN'));
    }
}
