<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div>
    <h1 class="text-center text-xl font-bold text-neutral-800 dark:text-neutral-100">گزارشات و بیلانس</h1>
    <p class="text-center text-sm text-neutral-600 dark:text-neutral-400">در اینجا می توانید گزارشات مالی و بیلانس کلی  شوراه مردمی متاه را مشاهده کنید.</p>
    <ul>
        <li>
            <a href="{{ route('reports') }}" class="block px-4 py-2 rounded-lg bg-blue-600 text-white text-center hover:bg-blue-700 transition">
                مشاهده گزارشات مالی
            </a>    
        </li>
        <li>
            <a href="{{ route('reports') }}" class="block px-4 py-2 rounded-lg bg-green-600 text-white text-center hover:bg-green-700 transition mt-4">
                مشاهده بیلانس کلی
            </a>

        </li>
        <li>
            <a href="{{ route('reports') }}" class="block px-4 py-2 rounded-lg bg-yellow-600 text-white text-center hover:bg-yellow-700 transition mt-4">
                گزارشات مصارفات
            </a>
        </li>
        <li>
            <a href="{{ route('reports') }}" class="block px-4 py-2 rounded-lg bg-purple-600 text-white text-center hover:bg-purple-700 transition mt-4">
                گزارشات توزیع پول/صدقه
            </a>
        </li>
        <li>
            <a href="{{ route('reports') }}" class="block px-4 py-2 rounded-lg bg-red-600 text-white text-center hover:bg-red-700 transition mt-4">
                گزارشات جمع آوری پول/صدقه
            </a>    
        </li>
        <li>
            <a href="{{ route('reports') }}" class="block px-4 py-2 rounded-lg bg-indigo-600 text-white text-center hover:bg-indigo-700 transition mt-4">
                گزارشات دریافت کنندگان
            </a>
        </li>
        <li>
            <a href="{{ route('reports') }}" class="block px-4 py-2 rounded-lg bg-teal-600 text-white text-center hover:bg-teal-700 transition mt-4">
                گزارشات اهدا کنندگان
            </a>
        </li>
        <li>
            <a href="{{ route('users') }}" class="block px-4 py-2 rounded-lg bg-gray-600 text-white text-center hover:bg-gray-700 transition mt-4">
                گزارشات کاربران
            </a>
        </li>
        <li>
            <a href="{{ route('reports') }}" class="block px-4 py-2 rounded-lg bg-pink-600 text-white text-center hover:bg-pink-700 transition mt-4">
                گزارشات مالیاتی
            </a>
        </li>
        <li>
            <a href="{{ route('dashboard') }}" class="block px-4 py-2 rounded-lg bg-gray-600 text-white text-center hover:bg-gray-700 transition mt-4">
                بازگشت به داشبورد
            </a>
        </li>
    </ul>
</div>