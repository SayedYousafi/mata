<x-layouts::auth>
    <div dir="rtl" class="flex flex-col gap-6">

        <x-auth-header :title="__('ایجاد حساب کاربری')" :description="__('برای عضویت و ایجاد حساب تان جزئیات خود را در زیر وارد کنید')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6">
            @csrf
            <!-- Name -->
            <flux:input
                size='sm'
                name="name"
                :label="__('نام')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('اسم مکمل')"
            />

            <!-- Email Address -->
            <flux:input
                name="email"
                size='sm'
                :label="__('آدرس ایمیل')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <flux:input
                name="password"
                size='sm'
                :label="__('رمز')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('شفر ')"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                size='sm'
                :label="__('تایدی رمز')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('تایدی شفر')"
                viewable
            />

            <div class="flex items-center justify-end">
                <flux:button icon:trailing='plus-circle' type="submit" variant="primary" class="w-full" data-test="register-user-button">
                    {{ __('ایجاد حساب') }}
                </flux:button>
            </div>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-600 dark:text-zinc-400">
            <span>{{ __(' آیا از قبل یک حساب داشتید ؟') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('از اینجا وارد سیستم شوید') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
