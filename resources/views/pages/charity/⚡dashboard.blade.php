<?php

use Livewire\Component;
use App\Models\Donation;
use App\Models\Distribution;
use App\Models\Expense;
use App\Models\Donor;
use App\Models\User;
use App\Models\Person;
use App\Models\Recipient;

new class extends Component
{
    public function with(): array
    {
        $totalDonations = Donation::sum('amount');
        $totalDistributions = Distribution::sum('amount');
        $totalExpenses = Expense::sum('amount');

        $remaining = $totalDonations - $totalDistributions - $totalExpenses;

        return [
            // 💰 Financial
            'totalDonations' => $totalDonations,
            'totalDistributions' => $totalDistributions,
            'totalExpenses' => $totalExpenses,
            'remaining' => $remaining,
            'donationsCount' => Donation::count(),
            'distributionsCount' => Distribution::count(),
            'expensesCount' => Expense::count(),

            // 👥 General Statistics
            'donorsCount' => Donor::count(),
            'recipientsCount' => Recipient::count(),
            'usersCount' => User::count(),

            // 👤 Gender (assuming gender column exists in people table)
            'maleCount' => Person::where('gender', 'male')->count(),
            'femaleCount' => Person::where('gender', 'female')->count(),

            // 🌍 Location (based on location column: inside / outside)
            'insideCount' => Person::where('location', 'inside')->count(),
            'outsideCount' => Person::where('location', 'outside')->count(),
        ];
    }
};

?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">

    {{-- Header --}}
    <div class="text-center ">
        <h1 class="text-xl font-semibold text-neutral-800 dark:text-neutral-100 ">
            {{-- داشبورد آمار و گزارشات کلی --}}
            لوح آمار و گزارشات کلی
        </h1>
    </div>

    {{-- Cards --}}
    <div class="grid auto-rows-min gap-4 md:grid-cols-4 xl:grid-cols-4">

        {{-- Total Donations --}}
        <div dir="rtl" class="relative overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700
                   bg-white dark:bg-neutral-900 p-5">

            <div class="flex flex-col gap-2">
                <span class="text-sm text-neutral-500 dark:text-neutral-400">
                    کل کمک‌ها
                </span>

                <span class="text-2xl font-bold text-neutral-900 dark:text-white">
                    {{ number_format($totalDonations / 100, 2) }}
                </span>

                <span class="text-xs text-neutral-400">
                    {{ $donationsCount }} رکورد
                </span>
            </div>
        </div>

        {{-- Total Distributions --}}
        <div dir="rtl" class="relative overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700
                   bg-white dark:bg-neutral-900 p-5">

            <div class="flex flex-col gap-2">
                <span class="text-sm text-neutral-500 dark:text-neutral-400">
                    کل توزیع‌ها
                </span>

                <span class="text-2xl font-bold text-neutral-900 dark:text-white">
                    {{ number_format($totalDistributions / 100, 2) }}
                </span>

                <span class="text-xs text-neutral-400">
                    {{ $distributionsCount }} رکورد
                </span>
            </div>
        </div>

        {{-- Total Expenses --}}
        <div dir="rtl" class="relative overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700
                   bg-white dark:bg-neutral-900 p-5">

            <div class="flex flex-col gap-2">
                <span class="text-sm text-neutral-500 dark:text-neutral-400">
                    کل هزینه‌ها
                </span>

                <span class="text-2xl font-bold text-neutral-900 dark:text-white">
                    {{ number_format($totalExpenses / 100, 2) }}
                </span>

                <span class="text-xs text-neutral-400">
                    {{ $expensesCount }} رکورد
                </span>
            </div>
        </div>

        {{-- Remaining Balance --}}
        <div dir="rtl" class="relative overflow-hidden rounded-xl border
                   {{ $remaining < 0
                        ? 'border-red-300 dark:border-red-700 bg-red-50 dark:bg-red-950/40'
                        : 'border-green-300 dark:border-green-700 bg-green-50 dark:bg-green-950/40'
                   }} p-5">

            <div class="flex flex-col gap-2">
                <span class="text-sm text-neutral-600 dark:text-neutral-400">
                    موجودی باقی‌مانده
                </span>

                <span class="text-2xl font-bold
                    {{ $remaining < 0
                        ? 'text-red-600 dark:text-red-400'
                        : 'text-green-600 dark:text-green-400'
                    }}">
                    {{ number_format($remaining / 100, 2) }}
                </span>

                <span class="text-xs
                    {{ $remaining < 0
                        ? 'text-red-500'
                        : 'text-green-600'
                    }}">
                    {{ $remaining < 0 ? '⚠️ موجودی منفی است' : 'وضعیت مالی سالم' }} </span>
            </div>
        </div>

    </div>
    {{-- 👥 General Statistics --}}
    <div class="grid auto-rows-min gap-4 md:grid-cols-3 xl:grid-cols-3">

        {{-- Total Donors --}}
        <div dir="rtl"
            class="rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 p-5">
            <div class="flex flex-col gap-2">
                <span class="text-sm text-neutral-500">تعداد اهدا کنندگان</span>
                <a href="{{ route('donors') }}"
                    class="text-2xl font-bold hover:text-blue-600 hover:underline transition-colors">
                    {{ $donorsCount }}
                {{-- <span class="text-2xl font-bold">{{ $donorsCount }}</span> --}}
            </div>
        </div>

        {{-- Total Recipients --}}
        <div dir="rtl"
            class="rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 p-5">
            <div class="flex flex-col gap-2">
                <span class="text-sm text-neutral-500">تعداد دریافت کنندگان</span>
                <span class="text-2xl font-bold">{{ $recipientsCount }}</span>
            </div>
        </div>

        {{-- Total Users --}}
        <div dir="rtl"
            class="rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 p-5">
            <div class="flex flex-col gap-2">
                <span class="text-sm text-neutral-500">تعداد کاربران سیستم</span>
                <a href="{{ route('users') }}"
                    class="text-2xl font-bold hover:text-blue-600 hover:underline transition-colors">
                    {{ $usersCount }}
                </a>

            </div>
        </div>

    </div>
    {{-- 🌍 Location Statistics --}}{{-- 👤 Gender Statistics --}}
    <div class="grid auto-rows-min gap-4 md:grid-cols-4 xl:grid-cols-4">

        {{-- Inside Afghanistan --}}
        <div dir="rtl"
            class="rounded-xl border border-green-200 dark:border-green-700 bg-green-50 dark:bg-green-950/40 p-5">
            <div class="flex flex-col gap-2">
                <span class="text-sm text-neutral-600">داخل افغانستان</span>
                <span class="text-2xl font-bold text-green-600">{{ $insideCount }}</span>
            </div>
        </div>

        {{-- Outside Afghanistan --}}
        <div dir="rtl"
            class="rounded-xl border border-yellow-200 dark:border-yellow-700 bg-yellow-50 dark:bg-yellow-950/40 p-5">
            <div class="flex flex-col gap-2">
                <span class="text-sm text-neutral-600">خارج از افغانستان</span>
                <span class="text-2xl font-bold text-yellow-600">{{ $outsideCount }}</span>
            </div>
        </div>





        {{-- Male --}}
        <div dir="rtl"
            class="rounded-xl border border-blue-200 dark:border-blue-700 bg-blue-50 dark:bg-blue-950/40 p-5">
            <div class="flex flex-col gap-2">
                <span class="text-sm text-neutral-600">تعداد مردان</span>
                <span class="text-2xl font-bold text-blue-600">{{ $maleCount }}</span>
            </div>
        </div>

        {{-- Female --}}
        <div dir="rtl"
            class="rounded-xl border border-pink-200 dark:border-pink-700 bg-pink-50 dark:bg-pink-950/40 p-5">
            <div class="flex flex-col gap-2">
                <span class="text-sm text-neutral-600">تعداد زنان</span>
                <span class="text-2xl font-bold text-pink-600">{{ $femaleCount }}</span>
            </div>
        </div>

    </div>

</div>