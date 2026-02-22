<?php

use Livewire\Component;

new class extends Component {
    //
}; ?>

<div dir="rtl">
<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('تنظیمات ظاهری صفحه') }}</flux:heading>

    <x-pages::settings.layout :heading="__('تنظیمات ظاهری صفحه')" :subheading="__('تنظیمات ظاهری حساب تان را به روز کنید')">
        <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
            <flux:radio value="light" icon="sun">{{ __('روشن') }}</flux:radio>
            <flux:radio value="dark" icon="moon">{{ __('سیاه') }}</flux:radio>
            <flux:radio value="system" icon="computer-desktop">{{ __('سیستم') }}</flux:radio>
        </flux:radio.group>
    </x-pages::settings.layout>
</section>
</div>
