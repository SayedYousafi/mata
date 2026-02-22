<flux:modal name="education_modal" class="md:w-[1100px] lg:w-[1400px] max-h-[95vh] mx-auto">
    <div x-data="{ location: @entangle('location').live }" class="space-y-8 p-6 max-h-[90vh]">
        <!-- Header -->
        <div>
            <flux:heading size="lg">بروز رسانی تحصیلات</flux:heading>
            <flux:text class="mt-1">
                در جزئیات تحصیلات  تان تغییرات ایجاد کنید. و دگمه ویرایش را کلیک نماید.
            </flux:text>
        </div>

        <!-- Main Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <flux:input size="sm" wire:model="school" label="اسم دانشگاه"  />
            <flux:input size="sm" wire:model="degree" label="مدرک تحصیلی" />
            <flux:input size="sm" wire:model="field_of_study" label="رشته تحصیلی" />
            <flux:input size="sm" wire:model="start_date" label="تاریخ شروع" type="date" />

            <flux:input size="sm" wire:model="end_date" label="تاریخ پایان" type="date" />
            <flux:input size="sm" wire:model="grade" label="درجه علمی" />
            <flux:input size="sm" wire:model="activities" label="فعالیت ها" />
            <flux:input size="sm" wire:model="description" label="توضیحات" />
        </div>  
        <!-- Actions -->
        <div class="flex justify-end pt-4 border-t">
            <flux:button wire:click="save" variant="primary" icon:trailing="clipboard-document-check" size="sm">
                ثبت ویرایش
            </flux:button>
        </div>
    </div>
</flux:modal>
