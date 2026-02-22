<flux:modal name="personal_info" class="md:w-[1100px] lg:w-[1400px] max-h-[95vh] mx-auto">
    <div x-data="{ location: @entangle('location').live }" class="space-y-8 p-6 max-h-[90vh]">
        <!-- Header -->
        <div>
            <flux:heading size="lg">بروز رسانی پروفایل</flux:heading>
            <flux:text class="mt-1">
                در جزئیات شخصی تان تغییرات ایجاد کنید. و دگمه ویرایش را کلیک نماید.
            </flux:text>
        </div>

        <!-- Main Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <flux:input size="sm" wire:model="name" label="اسم" readonly />
            <flux:input size="sm" wire:model="father_name" label="اسم پدر" />
            <flux:input size="sm" wire:model="grand_name" label="ولدیت" />
            <flux:input size="sm" wire:model="dob" label="تاریخ تولد" type="date" />
            <flux:input size="sm" wire:model="phone" label="شماره تماس" />
            <flux:input size="sm" wire:model="whatsapp" label="واتساپ" />
            <flux:select size="sm" wire:model="place" label="محله" required>
                <option value="">انتخاب محله</option>
                <option value="1">خانه های بالا</option>
                <option value="2">چل</option>
                <option value="3">قلعه </option>
                <option value="4">شاه مرزاخیل</option>
            </flux:select>

            <flux:select size="sm" wire:model="location" label="موقعیت فعلی">
                <option value="">انتخاب موقعیت</option>
                <option value="inside">داخل افغانستان</option>
                <option value="outside">خارج افغانستان</option>
            </flux:select>


            <flux:input type="file" size="sm" wire:model="photo" label="تصویر پروفایل" />
        </div>

        <!-- Animated Conditional Section -->
        <div class="space-y-4">
            <!-- OUTSIDE -->
            <div x-show="location === 'outside'" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-2" 
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200" 
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0" 
                 class="grid grid-cols-1 md:grid-cols-2 gap-4">
                
                <flux:select size="sm" wire:model.live="country_id" label="کشور">
                    <option value="">انتخاب کشور</option>
                    @foreach($this->countries as $country)
                    <option value="{{ $country->id }}">{{ $country->name }}</option>
                    @endforeach
                </flux:select>

                {{-- <flux:input size="sm" wire:model="city_id" label="شهر" /> --}}


                <div class="md:col-span-2">
                    <flux:textarea size="sm" wire:model="address" label="آدرس خارج از کشور" rows="2"
                        placeholder="آدرس کامل خود را که در خارج هستید وارد کنید" />
                </div>
            </div>

            <!-- INSIDE -->
            <div x-show="location === 'inside'" x-transition class="grid grid-cols-1">
                <flux:textarea size="sm" wire:model="address" label="آدرس دقیق" rows="2"
                    placeholder="آدرس کامل خود را وارد کنید" />
            </div>
        </div>

        @if ($this->photo)
        <div class="flex justify-center">
            <img src="{{ $this->photo->temporaryUrl() }}" alt="تصویر پروفایل" 
                 class="w-32 h-32 object-cover rounded-full shadow-lg">
        </div>
        @endif

        <!-- Actions -->
        <div class="flex justify-end pt-4 border-t">
            <flux:button wire:click="save" variant="primary" icon:trailing="clipboard-document-check" size="sm">
                ثبت ویرایش
            </flux:button>
        </div>
    </div>
</flux:modal>
