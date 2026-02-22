<?php

use Livewire\WithPagination;
use App\Models\User;
use Livewire\Component;
use Illuminate\Support\Facades\Hash;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $userId = null;
    public string $name = '';
    public ?string $email = null;
    public ?string $role = null;

    // password modal state
    public ?int $passwordUserId = null;
    public string $password = '';
    public string $password_confirmation = '';

    protected function rules(): array
    {
        return [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $this->userId],
            'password' => $this->userId ? ['nullable', 'string', 'min:4', 'confirmed'] : ['required', 'string', 'min:4', 'confirmed'],
            'password_confirmation' => $this->userId ? ['nullable', 'string', 'min:4'] : ['required', 'string', 'min:4'],
            //'role'  => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function passwordRules(): array
    {
        return [
            'password'              => ['required', 'string', 'min:4', 'confirmed'],
            'password_confirmation' => ['required', 'string', 'min:4'],
        ];
    }

    public function with(): array
    {
        return [
            'users' => User::query()
                ->when($this->search, fn ($q) =>
                    $q->where(function ($qq) {
                        $qq->where('name', 'like', "%{$this->search}%")
                           ->orWhere('email', 'like', "%{$this->search}%");
                    })
                )
                ->latest()
                ->paginate(15),
        ];
    }

    public function cancel(): void
    {
        $this->modal('user_modal')->close();
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->authorize('create', User::class);
        $this->resetForm();
        $this->modal('user_modal')->show();
    }

    public function openEdit(int $id): void
    {
        $user = User::findOrFail($id);
        $this->authorize('update', $user);

        $this->userId = $user->id;
        $this->name   = $user->name;
        $this->email  = $user->email;
        $this->role   = $user->role ?? null;

        $this->modal('user_modal')->show();
    }

    public function save(): void
    {
        if($this->password != null && $this->password !== $this->password_confirmation) {
            $this->addError('password_confirmation', 'تایید گذرواژه مطابقت ندارد.');
            return;
        }
    
        $this->validate();

        User::updateOrCreate(
            ['id' => $this->userId],
            [
                'name'  => $this->name,
                'email' => $this->email,
                //'role'  => $this->role,
                'password' => $this->password ? Hash::make($this->password) : ($this->userId ? User::find($this->userId)->password : null),
            ]
        );

        $msg = $this->userId
            ? 'کاربر با موفقیت بروزرسانی شد!'
            : 'کاربر با موفقیت ایجاد شد!';

        session()->flash('message', $msg);
        $this->modal('user_modal')->close();
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $user = User::findOrFail($id);
        $this->authorize('delete', $user);

        if ($user->id === auth()->id()) {
            session()->flash('message', 'شما نمی‌توانید خودتان را حذف کنید!');
            return;
        }

        $user->delete();
        session()->flash('message', 'کاربر با موفقیت حذف شد!');
    }

    // Password modal methods
    public function openPasswordModal(int $id): void
    {
        $user = User::findOrFail($id);
        $this->authorize('update', $user);
        
        $this->passwordUserId = $id;
        $this->password = '';
        $this->password_confirmation = '';
        $this->modal('password_modal')->show();
    }

    public function closePasswordModal(): void
    {
        $this->modal('password_modal')->close();
        $this->resetPasswordForm();
    }

    public function changePassword(): void
    {
        $this->validate($this->passwordRules());

        $user = User::findOrFail($this->passwordUserId);
        $this->authorize('update', $user);

        $user->update(['password' => Hash::make($this->password)]);

        session()->flash('message', 'گذرواژه کاربر با موفقیت تغییر کرد!');
        $this->closePasswordModal();
    }

    private function resetForm(): void
    {
        $this->reset([
            'userId',
            'name',
            'email',
            'role',
            'password',
            'password_confirmation',
        ]);
    }

    private function resetPasswordForm(): void
    {
        $this->passwordUserId = null;
        $this->password = '';
        $this->password_confirmation = '';
    }
};
?>

<div class="space-y-4" dir="rtl">
    {{-- Header & Search --}}
    <div class="flex flex-col lg:flex-row gap-4 lg:gap-6 items-stretch lg:items-center justify-evenly">
        {{-- New User Button --}}
        <div class="flex-shrink-0">
            <flux:button wire:click="openCreate" variant="primary" size="sm" icon:trailing="plus-circle"
                class="w-full lg:w-auto">
                کاربر جدید
            </flux:button>
        </div>

        {{-- Title --}}
        <div class="lg:flex-1 lg:text-left">
            <h1 class="text-center text-2xl sm:text-2xl font-bold text-neutral-800 dark:text-neutral-100">کاربران</h1>
        </div>

        {{-- Search --}}
        <div class="lg:w-64 flex-shrink-0 order-first lg:order-last">
            <div class="relative">
                <flux:input wire:model.live="search" placeholder="جستجوی کاربران..." class="w-full pr-10"
                    icon:leading="magnifying-glass" />
            </div>
        </div>
    </div>

    @if(session()->has('message'))
        <flux:callout variant="success" icon="check-circle" class="border-green-300 bg-green-50 text-green-800">
            {{ session('message') }}
        </flux:callout>
    @endif

    {{-- Table --}}
    <div class="bg-white dark:bg-neutral-900 rounded-xl shadow-sm border border-neutral-200 dark:border-neutral-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full table-auto">
                <thead class="bg-neutral-50 dark:bg-neutral-800 border-b border-neutral-200 dark:border-neutral-700">
                    <tr class="text-right text-xs sm:text-sm font-medium text-neutral-600 dark:text-neutral-300 uppercase tracking-wider">
                        <th class="px-4 sm:px-6 py-3 rounded-tl-xl">نام</th>
                        <th class="px-4 sm:px-6 py-3">ایمیل</th>
                        <th class="px-4 sm:px-6 py-3">نقش‌ها</th>
                        <th class="px-4 sm:px-6 py-3 rounded-tr-xl">اقدامات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                    @forelse($users as $user)
                        <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/50 transition-colors duration-200">
                            <td class="px-4 sm:px-6 py-4 font-medium text-sm text-neutral-900 dark:text-neutral-100">
                                {{ $user->name }}
                            </td>
                            <td class="px-4 sm:px-6 py-4 text-sm text-neutral-700 dark:text-neutral-300">
                                {{ $user->email }}
                            </td>
                            <td class="px-4 sm:px-6 py-4 text-sm text-neutral-700 dark:text-neutral-300">
                                {{ $user->role ?? ($user->roles->pluck('name')->implode(', ') ?? '—') }}
                            </td>
                            <td class="px-4 sm:px-6 py-4 text-right space-x-1 sm:space-x-2 rtl:space-x-reverse" style="white-space: nowrap;">
                                {{-- Edit --}}
                                <flux:button size="xs" variant="primary" icon:trailing="pencil-square"
                                    wire:click="openEdit({{ $user->id }})" class="px-3 py-1">
                                    ویرایش
                                </flux:button>
                                &ensp;
                                
                                {{-- Delete --}}
                                <flux:button size="xs" variant="danger" icon:trailing="trash"
                                    wire:click="delete({{ $user->id }})" class="px-3 py-1"
                                    wire:confirm="آیا مطمئن هستید که می‌خواهید این کاربر را حذف کنید؟">
                                    حذف
                                </flux:button>
                                &ensp;
                                @can('update', $user)
                                {{-- Password Change --}}
                                <flux:button size="xs" variant="filled" icon:trailing="key"
                                    wire:click="openPasswordModal({{ $user->id }})" class="px-3 py-1">
                                    تغییر گذرواژه
                                </flux:button>
                                @endcan

                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                                <div class="flex flex-col items-center space-y-2">
                                    <flux:icon name="users" class="w-12 h-12 opacity-50 mx-auto" />
                                    <p>هیچ کاربری یافت نشد</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="px-4 sm:px-6 py-4 bg-neutral-50 dark:bg-neutral-800 border-t border-neutral-200 dark:border-neutral-700">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    {{-- User Create/Edit Modal --}}
    <flux:modal name="user_modal" class="w-full max-w-md sm:max-w-lg mx-auto">
        <div class="space-y-4 p-1 sm:p-6">
            <h2 class="text-xl sm:text-2xl font-bold text-neutral-800 dark:text-neutral-100 text-center">
                {{ $userId ? 'ویرایش کاربر' : 'کاربر جدید' }}
            </h2>

            <div class="space-y-4">
                <flux:input wire:model="name" label="نام کامل" placeholder="نام کاربر را وارد کنید..." required size="sm" />
                <flux:input wire:model="email" type="email" label="ایمیل" placeholder="example@email.com" size="sm" />
                <flux:input wire:model='password' type="password" label="گذرواژه" placeholder="حداقل ۴ کاراکتر وارد کنید" size="sm" :required="$userId === null" />
                <flux:input wire:model='password_confirmation' type="password" label="تایید گذرواژه" placeholder="گذرواژه را دوباره وارد کنید" size="sm" :required="$userId === null" />
                
                @can('create', $user)
                    <flux:select wire:model="role" label="نقش" placeholder="نقش را انتخاب کنید" size="sm">
                    <option value="" disabled selected>یک نقش را انتخاب کنید</option>
                    <option value="admin">مدیر</option>
                    <option value="user">کاربر عادی</option>
                </flux:select>
                @endcan

            </div>

            <div class="flex flex-col sm:flex-row justify-end gap-3 pt-6 border-t border-neutral-200 dark:border-neutral-700">
                <flux:button variant="ghost" size="sm" wire:click="cancel" class="w-full sm:w-auto">
                    انصراف
                </flux:button>
                <flux:button variant="primary" size="sm" wire:click="save" class="w-full sm:w-auto">
                    {{ $userId ? 'بروزرسانی' : 'ایجاد' }}
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- NEW Password Change Modal --}}
    <flux:modal name="password_modal" class="w-full max-w-md sm:max-w-lg mx-auto">
        <div class="space-y-4 p-1 sm:p-6">
            <div class="text-center">
                <flux:icon name="key" class="w-12 h-12 text-blue-500 mx-auto mb-4" />
                <h2 class="text-xl sm:text-2xl font-bold text-neutral-800 dark:text-neutral-100">
                    تغییر گذرواژه کاربر
                </h2>
                @if($passwordUserId)
                    <p class="text-sm text-neutral-600 dark:text-neutral-400 mt-1">
                        کاربر: {{ User::find($passwordUserId)?->name ?? 'نامشخص' }}
                    </p>
                @endif
            </div>

            <div class="space-y-4">
                <flux:input 
                    type="password" 
                    wire:model="password" 
                    label="گذرواژه جدید" 
                    placeholder="حداقل ۴ کاراکتر وارد کنید"
                    size="sm"
                    required 
                />
                <flux:input 
                    type="password" 
                    wire:model="password_confirmation" 
                    label="تایید گذرواژه" 
                    placeholder="گذرواژه را دوباره وارد کنید"
                    size="sm"
                    required 
                />
            </div>

            <div class="flex flex-col sm:flex-row justify-end gap-3 pt-6 border-t border-neutral-200 dark:border-neutral-700">
                <flux:button variant="ghost" size="sm" wire:click="closePasswordModal" class="w-full sm:w-auto">
                    انصراف
                </flux:button>
                <flux:button variant="primary" size="sm" wire:click="changePassword" class="w-full sm:w-auto">
                    تغییر گذرواژه
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
