<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public $educations;
    public $school;
    public $degree;
    public $field_of_study;
    public $start_date;
    public $end_date;
    public $grade;
    public $activities;
    public $description;
    public $editId;   

    #[Computed]
    public function education()
    {
         $e =Auth::user()
            ->educations()
            ->get();
            return($e);
    }

    public function save()
    {
        Auth::user()->educations()->updateOrCreate([
            'id' => $this->editId,
        ], [
            'school' => $this->school,
            'degree' => $this->degree,
            'field_of_study' => $this->field_of_study,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'grade' => $this->grade,
            'activities' => $this->activities,
            'description' => $this->description,

        ]);

        // Clear the form fields after saving
        $this->school = '';
        $this->degree = '';
        $this->field_of_study = '';
        $this->start_date = '';
        $this->end_date = '';
        $this->grade = '';
        $this->activities = '';
        $this->description = '';    

        $msg = $this->editId ? 'اطلاعات تحصیلی با موفقیت بروزرسانی شد!' : 'اطلاعات تحصیلی با موفقیت ذخیره شد!';
        session()->flash('message', $msg);
        Flux::modal('education_modal')->close();
    }
    public function edit($id)
    {
        $this->editId = $id;
        $edit=$this->education->where('id', $id)->first();
        $this->fill([
            'school' => $edit->school,
            'degree' => $edit->degree,
            'field_of_study' => $edit->field_of_study,
            'start_date' => $edit->start_date,
            'end_date' => $edit->end_date,
            'grade' => $edit->grade,
            'activities' => $edit->activities,
            'description' => $edit->description,

        ]);
        Flux::modal('education_modal')->show();
    }  
    
};
?>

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
                    تحصیلات
                </h2>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">
                    اطلاعات تحصیلی خود را مشاهده و ویرایش کنید.
                </p>
            </div>
            <!-- left Side (Add Button) -->
            <div class="shrink-0">
                <flux:modal.trigger name="education_modal">
                    <flux:button variant="filled" size="sm" icon:trailing="plus-circle">
                        افزودن تحصیلات
                    </flux:button>
                </flux:modal.trigger>
            </div>
        </div>
        <x-education_form />

        @forelse($this->education as $education)
        <div class="rounded-xl border border-neutral-200 dark:border-neutral-700 p-5 mb-4">
            <div class="grid grid-cols-1 sm:grid-cols-6 gap-2 p-4">
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">دانشگاه</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $education->school }}</p>
                </div>
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">مدرک</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $education->degree }}</p>
                </div>
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">رشته</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $education->field_of_study }}</p>
                </div>
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">تاریخ شروع</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $education->start_date }}</p>
                </div>
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">تاریخ پایان</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $education->end_date }}</p>
                </div>
                <div class="p-2 flex justify-end">
                    <flux:button icon:trailing='pencil-square' wire:click='edit({{ $education->id }})'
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
                اگر شما دارای تحصیلات هستید!. لطفاً برای درج اطلاعات تحصیلی خود، روی دکمه زیر کلیک کنید.
            </p>
            <flux:modal.trigger name="education_modal">
                <flux:button variant="primary" size="sm">
                    درج تحصیلات
                </flux:button>
            </flux:modal.trigger>
        </div>
        @endforelse

    </div>
</div>