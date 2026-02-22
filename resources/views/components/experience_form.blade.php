<flux:modal name="experience_modal" class="md:w-[1100px] lg:w-[1400px] max-h-[95vh] mx-auto">
    <div x-data="{ location: @entangle('location').live }" class="space-y-8 p-6 max-h-[90vh]">
        <!-- Header -->
        <div>
            <flux:heading size="lg">بروز رسانی تجربه شغلی</flux:heading>
            <flux:text class="mt-1">
                در جزئیات تجربه شغلی خود تغییرات ایجاد کنید. و دگمه ویرایش را کلیک نماید.
            </flux:text>
        </div>

        <!-- Main Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <flux:input size="sm" wire:model="company_name" label="محل کار"  />
            <flux:input size="sm" wire:model="position" label="موقف" />
            
            <flux:input size="sm" wire:model="start_date" label="تاریخ شروع" type="date" />

            <flux:input size="sm" wire:model="end_date" label="تاریخ پایان" type="date" />

        </div>  
        <!-- Actions -->
        <div class="flex justify-end pt-4 border-t">
            <flux:button wire:click="save" variant="primary" icon:trailing="clipboard-document-check" size="sm">
                ثبت ویرایش
            </flux:button>
        </div>
    </div>
</flux:modal>
