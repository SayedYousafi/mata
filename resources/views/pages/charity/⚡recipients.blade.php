<?php

use Livewire\WithPagination;
use App\Models\Recipient;
use Livewire\Component;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $recipientId = null;
    public string $name = '';
    public ?string $phone = null;
    public ?string $address = null;
    public ?string $notes = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function with(): array
    {
        return [
            'recipients' => Recipient::query()
                ->when($this->search, fn ($q) =>
                    $q->where('name', 'like', "%{$this->search}%")
                )
                ->latest()
                ->paginate(15),
        ];
    }

    public function cancel(): void
    {
        $this->modal('recipient_modal')->close();
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->modal('recipient_modal')->show();
    }

    public function openEdit(int $id): void
    {
        $recipient = Recipient::findOrFail($id);
        $this->authorize('update', $recipient);
        $this->recipientId = $recipient->id;
        $this->name = $recipient->name;
        $this->phone = $recipient->phone;
        $this->address = $recipient->address;
        $this->notes = $recipient->notes;

        $this->modal('recipient_modal')->show();
    }

    public function save(): void
    {
        $this->validate();

        Recipient::updateOrCreate(
            ['id' => $this->recipientId],
            [
                'name' => $this->name,
                'phone' => $this->phone,
                'address' => $this->address,
                'notes' => $this->notes,
            ]
        );

        $msg = $this->recipientId
            ? 'دریافت کننده با موفقیت بروزرسانی شد!'
            : 'دریافت کننده جدید با موفقیت ایجاد شد!';

        session()->flash('message', $msg);

        $this->modal('recipient_modal')->close();
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $recipient = Recipient::findOrFail($id);
        $this->authorize('delete', $recipient);
        $recipient->delete();
        session()->flash('message', 'دریافت کننده با موفقیت حذف شد!');
    }

    private function resetForm(): void
    {
        $this->reset([
            'recipientId',
            'name',
            'phone',
            'address',
            'notes',
        ]);
    }
};
?>

<div class="space-y-6" dir="rtl">

    {{-- Header & Search Combined --}}
    <div class="flex flex-col lg:flex-row gap-4 lg:gap-6 items-stretch lg:items-center justify-evenly">

        {{-- New Recipient Button --}}
        <div class="flex-shrink-0">
            <flux:button wire:click="openCreate" variant="primary" size="sm" icon:trailing="plus-circle"
                class="w-full lg:w-auto">
                دریافت کننده جدید
            </flux:button>
        </div>

        {{-- Title --}}
        <div class="lg:flex-1 lg:text-left">
            <h1 class=" text-center text-2xl sm:text-2xl font-bold text-neutral-800 dark:text-neutral-100">
                دریافت کننده‌گان کمک های مالی
            </h1>
        </div>

        {{-- Search --}}
        <div class="lg:w-64 flex-shrink-0 order-first lg:order-last">
            <flux:input wire:model.live="search" placeholder="جستجوی دریافت کننده..." class="w-full pr-10"
                icon:leading="magnifying-glass" />
        </div>
    </div>

    {{-- Flash Message --}}
    @if(session()->has('message'))
    <flux:callout variant="success" icon="check-circle" class="border-green-300 bg-green-50 text-green-800">
        {{ session('message') }}
    </flux:callout>
    @endif

    {{-- Table --}}
    <div
        class="bg-white dark:bg-neutral-900 rounded-xl shadow-sm border border-neutral-200 dark:border-neutral-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full table-auto">
                <thead class="bg-neutral-50 dark:bg-neutral-800 border-b border-neutral-200 dark:border-neutral-700">
                    <tr
                        class="text-right text-xs sm:text-sm font-medium text-neutral-600 dark:text-neutral-300 uppercase tracking-wider">
                        <th class="px-4 sm:px-6 py-3">نام</th>
                        <th class="px-4 sm:px-6 py-3">شماره تماس</th>
                        <th class="px-4 sm:px-6 py-3">آدرس</th>
                        <th class="px-4 sm:px-6 py-3 rounded-tr-xl">اقدامات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                    @forelse($recipients as $recipient)
                    <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/50 transition-colors duration-200">
                        <td class="px-4 sm:px-6 py-4 font-medium text-sm text-neutral-900 dark:text-neutral-100">
                            {{ $recipient->name }}
                        </td>
                        <td class="px-4 sm:px-6 py-4 text-sm text-neutral-700 dark:text-neutral-300">
                            {{ $recipient->phone }}
                        </td>
                        <td class="px-4 sm:px-6 py-4 text-sm text-neutral-700 dark:text-neutral-300">
                            {{ $recipient->address }}
                        </td>
                        <td class="px-4 sm:px-6 py-4 text-right space-x-1 sm:space-x-2 rtl:space-x-reverse">
                            <flux:button size="xs" variant="primary" icon:trailing="pencil-square"
                                wire:click="openEdit({{ $recipient->id }})" class="px-3 py-1">
                                ویرایش
                            </flux:button>
                            &ensp;
                            <flux:button size="xs" variant="danger" icon:trailing="trash"
                                wire:click="delete({{ $recipient->id }})" class="px-3 py-1"
                                wire:confirm="آیا مطمئن هستید که می‌خواهید این دریافت کننده را حذف کنید؟ این عمل قابل بازگشت نیست!">
                                حذف
                            </flux:button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <div class="flex flex-col items-center space-y-2">
                                <flux:icon name="user-group" class="w-12 h-12 opacity-50 mx-auto" />
                                <p>هیچ دریافت کننده‌ای یافت نشد</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($recipients->hasPages())
        <div
            class="px-4 sm:px-6 py-4 bg-neutral-50 dark:bg-neutral-800 border-t border-neutral-200 dark:border-neutral-700">
            {{ $recipients->links() }}
        </div>
        @endif
    </div>

    {{-- Modal --}}
    <flux:modal name="recipient_modal" class="w-full max-w-md sm:max-w-lg mx-auto">
        <div class="space-y-6 p-4 sm:p-6">

            <h2 class="text-xl sm:text-2xl font-bold text-neutral-800 dark:text-neutral-100 text-center">
                {{ $recipientId ? 'ویرایش دریافت کننده' : 'دریافت کننده جدید' }}
            </h2>

            <div class="space-y-4">

                <flux:input wire:model="name" label="نام کامل" placeholder="نام دریافت کننده را وارد کنید..." required
                    size="sm" />
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <flux:select size="sm" wire:model="place" label="محله">
                        <option value="">انتخاب محله</option>
                        <option value="1">خانه های بالا</option>
                        <option value="2">چل</option>
                        <option value="3">قلعه </option>
                        <option value="4">شاه مرزاخیل</option>
                        <option value="5">خارج از متاه</option>
                    </flux:select>

                    <flux:select size="sm" wire:model="gender" label="جنسیت">
                        <option value="">انتخاب جنسیت</option>
                        <option value="male">مرد</option>
                        <option value="female">زن</option>
                    </flux:select>
                </div>
                <flux:input wire:model="phone" label="شماره تماس" placeholder="09xxxxxxxxx" size="sm" />

                <flux:input wire:model="address" label="آدرس" placeholder="آدرس کامل..." size="sm" />

                <flux:textarea wire:model="notes" label="یادداشت" placeholder="توضیحات اضافی..." rows="2" size="sm" />

            </div>

            <div
                class="flex flex-col sm:flex-row justify-end gap-3 pt-6 border-t border-neutral-200 dark:border-neutral-700">
                <flux:button variant="ghost" size="sm" wire:click="cancel" class="w-full sm:w-auto">
                    انصراف
                </flux:button>

                <flux:button variant="primary" size="sm" wire:click="save" class="w-full sm:w-auto">
                    {{ $recipientId ? 'بروزرسانی' : 'ایجاد' }}
                </flux:button>
            </div>

        </div>
    </flux:modal>

</div>