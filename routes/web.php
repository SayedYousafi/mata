<?php

use App\Livewire\Genealogy\PeopleTable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Route::view('dashboard', 'dashboard')
//     ->middleware(['auth', 'verified'])
//     ->name('dashboard');

Route::livewire('/pi', 'pages::person.pi')->name('pi');
Route::livewire('/educations', 'pages::person.educations')->name('educations');
Route::livewire('/experiences', 'pages::person.experiences')->name('experiences');
Route::livewire('/donors', 'pages::charity.donors')->name('donors');
Route::livewire('/recipients', 'pages::charity.recipients')->name('recipients');
Route::livewire('/donations', 'pages::charity.donations')->name('donations');
Route::livewire('/distributions', 'pages::charity.distributions')->name('distributions');
Route::livewire('/expenses', 'pages::charity.expenses')->name('expenses');
Route::livewire('/reports', 'pages::charity.reports')->name('reports');
Route::livewire('/users', 'pages::person.users')->name('users')->middleware(['auth', 'verified']);
Route::livewire('/dashboard', 'pages::charity.dashboard')->middleware(['auth', 'verified'])->name('dashboard');

Route::view("shura", "shura")->name('shura');


Route::livewire('/genealogy','pages::person.people')->name('genealogy');
Route::livewire('family-tree/tree', 'pages::person.family-tree')->name('family-tree');
Route::livewire('family-tree/tree/{rootId}', 'pages::person.family-tree')->name('family-tree.root');


require __DIR__.'/settings.php';