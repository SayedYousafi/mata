<?php

use Livewire\WithPagination;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Illuminate\Support\Collection;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $donorId = null;
    public ?int $user_id = null;
    public string $name = '';
    public ?string $email = null;
    public ?string $phone = null;
    public ?string $place = null;
    public ?string $gender = null;

    public Collection $users;

    public function with(): array
    {
        return [
            'donors' => Donor::query()
                ->with('user')
                ->when($this->search, fn ($q) =>
                    $q->where('name', 'like', "%{$this->search}%")
                )
                ->latest()
                ->paginate(15),
        ];
    }

    protected function rules(): array
    {
        return [
            'user_id' => ['nullable', 'exists:users,id'],
            'name'    => ['required', 'string', 'max:255'],
            'email'   => ['nullable', 'email', 'max:255'],
            'phone'   => ['nullable', 'string', 'max:20'],
            'place'   => ['nullable', 'string', 'max:100'],
            'gender'  => ['nullable', 'in:male,female'],
        ];
    }

    public function mount(): void
    {
        $this->users = User::orderBy('name')
            ->with('person')
            ->where('id', auth()->id())                    // eager load person relation
            ->get(['id', 'name', 'email']);
    }

    public function updatedUserId($value): void
    {
        if ($value) {
            $user = $this->users->firstWhere('id', $value);

            if ($user) {
                $this->name  = $user->name ?? '';
                $this->email = $user->email ?? null;

                // Load from related Person model
                $person = $user->person;
                if ($person) {
                    $this->phone  = $person->phone  ?? null;
                    $this->gender = $person->gender ?? null;
                    $this->place  = $person->place  ?? null;
                }
            }
        } else {
            // Clear all when no user selected
            $this->name  = '';
            $this->email = null;
            $this->phone = null;
            $this->gender = null;
            $this->place  = null;
        }
    }

    public function cancel(): void
    {
        $this->modal('donor_modal')->close();
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->modal('donor_modal')->show();
    }

    public function openEdit(int $id): void
    {
        $donor = Donor::findOrFail($id);
        $this->authorize('update', $donor);

        $this->donorId = $donor->id;
        $this->user_id = $donor->user_id;
        $this->name    = $donor->name;
        $this->email   = $donor->email;
        $this->phone   = $donor->phone;
        $this->place   = $donor->place;
        $this->gender  = $donor->gender;

        // Re-apply auto-fill logic based on loaded user_id
        $this->updatedUserId($this->user_id);

        $this->modal('donor_modal')->show();
    }

    public function save(): void
    {
        $this->validate();

        // Safety: if user is selected → force values from User + Person
        if ($this->user_id) {
            $user = User::with('person')->find($this->user_id);
            if ($user) {
                $this->name  = $user->name;
                $this->email = $user->email;

                $person = $user->person;
                if ($person) {
                    $this->phone  = $person->phone;
                    $this->gender = $person->gender;
                    $this->place  = $person->place;
                }
            }
        }

        Donor::updateOrCreate(
            ['id' => $this->donorId],
            [
                'user_id' => $this->user_id,
                'name'    => $this->name,
                'email'   => $this->email,
                'phone'   => $this->phone,
                'place'   => $this->place,
                'gender'  => $this->gender,
            ]
        );

        $msg = $this->donorId
            ? 'اهدا کننده با موفقیت بروزرسانی شد!'
            : 'اهدا کننده با موفقیت ایجاد شد!';

        session()->flash('message', $msg);

        $this->modal('donor_modal')->close();
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $donor = Donor::findOrFail($id);
        $this->authorize('delete', $donor);
        $donor->delete();
        session()->flash('message', 'اهدا کننده با موفقیت حذف شد!');
    }

    private function resetForm(): void
    {
        $this->reset([
            'donorId',
            'user_id',
            'name',
            'email',
            'phone',
            'place',
            'gender',
        ]);
    }
};
?>

<div class="space-y-4" dir="rtl">

    {{-- Header & Search --}}
    <div class="flex flex-col lg:flex-row gap-4 lg:gap-6 items-stretch lg:items-center justify-evenly">
        <div class="flex-shrink-0">
            <flux:button wire:click="openCreate" variant="primary" size="sm" icon:trailing="plus-circle"
                class="w-full lg:w-auto">
                اهدا کننده جدید
            </flux:button>
        </div>

        <div class="lg:flex-1 lg:text-left">
            <h1 class="text-center text-2xl sm:text-2xl font-bold text-neutral-800 dark:text-neutral-100">
                اهدا کنندگان مالی
            </h1>
        </div>

        <div class="lg:w-64 flex-shrink-0 order-first lg:order-last">
            <flux:input wire:model.live="search" placeholder="جستجوی اهدا کنندگان..." class="w-full pr-10"
                icon:leading="magnifying-glass" />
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
                        <th class="px-4 sm:px-6 py-3">تلفن</th>
                        <th class="px-4 sm:px-6 py-3">محله</th>
                        <th class="px-4 sm:px-6 py-3">جنسیت</th>
                        <th class="px-4 sm:px-6 py-3">صدقه دهنده</th>
                        <th class="px-4 sm:px-6 py-3 rounded-tr-xl">اقدامات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                    @forelse($donors as $donor)
                    <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/50 transition-colors duration-200">
                        <td class="px-4 sm:px-6 py-4 font-medium text-sm">{{ $donor->name }}</td>
                        <td class="px-4 sm:px-6 py-4 text-sm">{{ $donor->email ?? '—' }}</td>
                        <td class="px-4 sm:px-6 py-4 text-sm">{{ $donor->phone ?? '—' }}</td>
                        <td class="px-4 sm:px-6 py-4 text-sm">{{ $donor->place ?? '—' }}</td>
                        <td class="px-4 sm:px-6 py-4 text-sm">{{ $donor->gender ? ($donor->gender === 'male' ? 'مرد' : 'زن') : '—' }}</td>
                        <td class="px-4 sm:px-6 py-4 text-sm">
                            <span class="text-neutral-900 dark:text-neutral-100">
                                {{ $donor->user?->name ?? 'غیرکاربر' }}
                            </span>
                        </td>
                        <td class="px-4 sm:px-6 py-4 text-right space-x-1 sm:space-x-2 rtl:space-x-reverse" style="white-space: nowrap;">
                            <flux:button size="xs" variant="primary" icon:trailing="pencil-square"
                                wire:click="openEdit({{ $donor->id }})" class="px-3 py-1">
                                ویرایش
                            </flux:button>
                            <flux:button size="xs" variant="danger" icon:trailing="trash"
                                wire:click="delete({{ $donor->id }})" class="px-3 py-1"
                                wire:confirm="آیا مطمئن هستید که می‌خواهید این اهدا کننده را حذف کنید؟">
                                حذف
                            </flux:button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <div class="flex flex-col items-center space-y-2">
                                <flux:icon name="users" class="w-12 h-12 opacity-50 mx-auto" />
                                <p>هیچ اهدا کننده مالی یافت نشد</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($donors->hasPages())
        <div class="px-4 sm:px-6 py-4 bg-neutral-50 dark:bg-neutral-800 border-t">
            {{ $donors->links() }}
        </div>
        @endif
    </div>

    {{-- Modal --}}
    <flux:modal name="donor_modal" class="w-full max-w-md sm:max-w-lg mx-auto">
        <div class="space-y-4 p-1 sm:p-6">
            <h2 class="text-xl sm:text-2xl font-bold text-neutral-800 dark:text-neutral-100 text-center">
                {{ $donorId ? 'ویرایش اهدا کننده' : 'اهدا کننده جدید' }}
            </h2>

            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <flux:select size="sm" wire:model.live="user_id" label="کاربر مرتبط">
                        <option value="">-- شخص بدون کاربر --</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </flux:select>

                    <flux:select size="sm" wire:model="place" label="محله">
                        <option value="">انتخاب محله</option>
                        <option value="1">خانه های بالا</option>
                        <option value="2">چل</option>
                        <option value="3">قلعه ته</option>
                        <option value="4">شاه مرزاخیل</option>
                        <option value="5">خارج از متاه</option>
                    </flux:select>

                    <flux:select size="sm" wire:model="gender" label="جنسیت">
                        <option value="">انتخاب جنسیت</option>
                        <option value="male">مرد</option>
                        <option value="female">زن</option>
                    </flux:select>
                </div>

                <flux:input wire:model="name" label="نام کامل" placeholder="نام اهدا کننده..." required size="sm"
                    :readonly="$user_id ? 'readonly' : false" />

                <flux:input wire:model="email" type="email" label="ایمیل" placeholder="example@email.com" size="sm"
                    :readonly="$user_id ? 'readonly' : false" />

                <flux:input wire:model="phone" label="شماره تماس" placeholder="079xxxxxxxx" size="sm"/>
            </div>

            <div class="flex flex-col sm:flex-row justify-end gap-3 pt-6 border-t border-neutral-200 dark:border-neutral-700">
                <flux:button variant="ghost" size="sm" wire:click="cancel" class="w-full sm:w-auto">
                    انصراف
                </flux:button>

                <flux:button variant="primary" size="sm" wire:click="save" class="w-full sm:w-auto">
                    {{ $donorId ? 'بروزرسانی' : 'ایجاد' }}
                </flux:button>
            </div>
        </div>
    </flux:modal>

</div>