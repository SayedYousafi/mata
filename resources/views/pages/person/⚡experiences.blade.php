<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public $company_name;
    public $position;
    public $start_date;
    public $end_date;
    public $editId;
    public $experiences;

    #[Computed]
    public function experience()
    {
        $e= Auth::user()->experiences()->get();
        //dd($e);
        return($e);
    }

    public function save()
    {
        Auth::user()->experiences()->updateOrCreate([
            'id' => $this->editId,
        ], [
            'company_name' => $this->company_name,
            'position' => $this->position,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
        ]);

        $msg = $this->editId ? 'اطلاعات شغلی با موفقیت بروزرسانی شد!' : 'اطلاعات شغلی با موفقیت ذخیره شد!';
        session()->flash('message', $msg);
        Flux::modal('experience_modal')->close();
        $this->reset('company_name', 'position', 'start_date', 'end_date', 'editId');
    }   

    public function edit($id)
    {
        $this->editId = $id;
        //dd($this->editId);
        $edit = $this->experience->where('id', $id)->first();
        $this->fill([
            'company_name' => $edit->company_name,
            'position' => $edit->position,
            'start_date' => $edit->start_date,
            'end_date' => $edit->end_date,
        ]);
            Flux::modal('experience_modal')->show();
    }
};
?>

<
<div dir="rtl" class="min-h-screen bg-white dark:bg-neutral-900 py-5 px-2">
    <div class="max-w-3xl mx-auto space-y-10">
        @if(session()->has('message'))
        <flux:callout variant="success" icon="check-circle" class="border-green-300 bg-green-50 text-green-800">
            {{ session('message') }}
        </flux:callout>
        @endif
        <div class="flex items-center justify-between">
            <!-- right Side (Title) -->
            <div class="text-right">
                <h2 class="text-2xl font-semibold text-neutral-800 dark:text-neutral-100">
                    تجارب شغلی
                </h2>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">
                    اطلاعات تجربه شغلی خود را مشاهده و ویرایش کنید.
                </p>
            </div>
            <!-- left Side (Add Button) -->
            <div class="shrink-0">
                <flux:modal.trigger name="experience_modal">
                    <flux:button variant="filled" size="sm" icon:trailing="plus-circle">
                        افزودن تجربه شغلی
                    </flux:button>
                </flux:modal.trigger>
            </div>
        </div>
        <x-experience_form />

        @forelse($this->experience as $experience)
        <div class="rounded-xl border border-neutral-200 dark:border-neutral-700 p-5 mb-4">
            <div class="grid grid-cols-1 sm:grid-cols-6 gap-2 p-4">
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">محل کار</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $experience->company_name }}</p>
                </div>
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">موقف</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $experience->position }}</p>
                </div>

                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">تاریخ شروع</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $experience->start_date }}</p>
                </div>
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">تاریخ پایان</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $experience->end_date }}</p>
                </div>
                <div class="p-2 flex justify-end">
                    <flux:button icon:trailing='pencil-square' wire:click='edit({{ $experience->id }})'
                        wire:loading.attr="disabled" wire:loading.class="opacity-50 cursor-not-allowed"
                        variant="primary" size="sm">
                        ویرایش
                    </flux:button>
                </div>
            </div>
        </div>
        @empty
        <div class="rounded-xl border border-neutral-200 dark:border-neutral-700 p-5">
            <p class="text-sm text-neutral-600 dark:text-neutral-400 mb-4">
                اگر شما دارای تجربه شغلی هستید!. لطفاً برای درج اطلاعات تجربه شغلی خود، روی دکمه زیر کلیک کنید.
            </p>
            <flux:modal.trigger name="experience_modal">
                <flux:button variant="primary" size="sm">
                    درج تجربه شغلی
                </flux:button>
            </flux:modal.trigger>
        </div>
        @endforelse

    </div>
</div>