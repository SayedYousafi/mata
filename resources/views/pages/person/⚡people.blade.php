<?php

namespace App\Livewire\Genealogy;

use App\Models\Person;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Database\Eloquent\Builder;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';
    public ?int $editingId = null;
    public bool $showModal = false;
    
    // Form fields
    public array $form = [
        'first_name' => '',
        'father_name' => '',
        'grand_name' => '',
        'family_name' => '',
        'gender' => '',
        'phone' => '',
        'whatsapp' => '',
        'email' => '',
        'dob' => '',
        'dod' => '',
        'father_id' => null,
        'mother_id' => null,
        'spouse_id' => null,
        'location' => '',
        'place' => '',
        'country_id' => null,
        'city_id' => null,
        'address' => '',
        'bio' => '',
    ];

    protected $queryString = [
        'search' => ['except' => ''],
        'sortField' => ['except' => 'created_at'],
        'sortDirection' => ['except' => 'desc'],
    ];

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->editingId = null;
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $person = Person::findOrFail($id);
        $this->editingId = $id;
        $this->form = [
            'first_name' => $person->first_name,
            'father_name' => $person->father_name,
            'grand_name' => $person->grand_name,
            'family_name' => $person->family_name,
            'gender' => $person->gender,
            'phone' => $person->phone,
            'whatsapp' => $person->whatsapp,
            'email' => $person->email,
            'dob' => $person->dob?->format('Y-m-d'),
            'dod' => $person->dod?->format('Y-m-d'),
            'father_id' => $person->father_id,
            'mother_id' => $person->mother_id,
            'spouse_id' => $person->spouse_id,
            'location' => $person->location,
            'place' => $person->place,
            'country_id' => $person->country_id,
            'city_id' => $person->city_id,
            'address' => $person->address,
            'bio' => $person->bio,
        ];
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate([
            'form.first_name' => 'required|string|max:255',
            'form.father_name' => 'required|string|max:255',
            'form.grand_name' => 'nullable|string|max:255',
            'form.family_name' => 'nullable|string|max:255',
            'form.gender' => 'nullable|in:male,female,other',
            'form.dob' => 'nullable|date',
            'form.father_id' => 'nullable|exists:people,id',
            'form.mother_id' => 'nullable|exists:people,id',
            'form.spouse_id' => 'nullable|exists:people,id',
        ]);

        $data = array_merge($this->form, ['user_id' => auth()->id()]);

        if ($this->editingId) {
            Person::findOrFail($this->editingId)->update($data);
            $this->dispatch('notify', type: 'success', message: 'Person updated successfully');
        } else {
            Person::create($data);
            $this->dispatch('notify', type: 'success', message: 'Person added successfully');
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        Person::findOrFail($id)->delete();
        $this->dispatch('notify', type: 'success', message: 'Person deleted successfully');
    }

    public function resetForm(): void
    {
        $this->reset();
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

public function with()
{
    $people = Person::forUser(auth()->id())
        ->with(['father', 'mother', 'spouse'])
        ->when($this->search, function (Builder $query) {
            $query->where(function ($q) {
                $q->where('first_name', 'like', '%' . $this->search . '%')
                  ->orWhere('father_name', 'like', '%' . $this->search . '%')
                  ->orWhere('grand_name', 'like', '%' . $this->search . '%')
                  ->orWhere('family_name', 'like', '%' . $this->search . '%')
                  ->orWhere('phone', 'like', '%' . $this->search . '%');
            });
        })
        ->orderBy($this->sortField, $this->sortDirection)
        ->paginate(10);

    $potentialFathers = Person::forUser(auth()->id())
        ->where('gender', 'male')
        ->get();

    $potentialMothers = Person::forUser(auth()->id())
        ->where('gender', 'female')
        ->get();

    $potentialSpouses = Person::forUser(auth()->id())->get();

    return [
        'people' => $people,
        'potentialFathers' => $potentialFathers,
        'potentialMothers' => $potentialMothers,
        'potentialSpouses' => $potentialSpouses,
    ];
}

};
?>

<div dir="rtl" class="bg-white dark:bg-neutral-900 rounded-xl shadow-sm border border-neutral-200 dark:border-neutral-700 overflow-hidden">
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">

    <div>
        <h2 class="text-xl sm:text-2xl font-bold text-neutral-900 dark:text-neutral-100">
            اعضای خانواده
        </h2>
        <p class="text-sm text-neutral-500 dark:text-neutral-400">
            مدیریت و ثبت اعضای شجره‌نامه
        </p>
    </div>

    <flux:button
        variant="primary"
        icon:trailing="plus"
        wire:click="create">
        افزودن عضو جدید
    </flux:button>

</div>
    <div class="overflow-x-auto">
        <table class="w-full table-auto">
            <thead class="bg-neutral-50 dark:bg-neutral-800 border-b border-neutral-200 dark:border-neutral-700">
                <tr class="text-right text-xs sm:text-sm font-medium text-neutral-600 dark:text-neutral-300 uppercase tracking-wider">
                    
                    <th wire:click="sortBy('first_name')" class="px-4 sm:px-6 py-3 cursor-pointer">
                        نام
                        @if($sortField === 'first_name')
                            {{ $sortDirection === 'asc' ? '↑' : '↓' }}
                        @endif
                    </th>

                    <th wire:click="sortBy('gender')" class="px-4 sm:px-6 py-3 cursor-pointer">
                        جنسیت
                        @if($sortField === 'gender')
                            {{ $sortDirection === 'asc' ? '↑' : '↓' }}
                        @endif
                    </th>

                    <th class="px-4 sm:px-6 py-3">
                        والدین
                    </th>

                    <th class="px-4 sm:px-6 py-3">
                        همسر
                    </th>

                    <th wire:click="sortBy('dob')" class="px-4 sm:px-6 py-3 cursor-pointer">
                        تاریخ تولد
                        @if($sortField === 'dob')
                            {{ $sortDirection === 'asc' ? '↑' : '↓' }}
                        @endif
                    </th>

                    <th class="px-4 sm:px-6 py-3">
                        تماس
                    </th>

                    <th class="px-4 sm:px-6 py-3 rounded-tl-xl">
                        اقدامات
                    </th>

                </tr>
            </thead>

            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">

                @forelse($people as $person)
                <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/50 transition-colors duration-200">

                    <!-- نام -->
                    <td class="px-4 sm:px-6 py-4 text-sm font-medium">
                        <div class="flex items-center gap-3">
                            @if($person->photo)
                                <img src="{{ Storage::url($person->photo) }}"
                                     class="w-10 h-10 rounded-full object-cover">
                            @else
                                <div class="w-10 h-10 rounded-full bg-neutral-300 dark:bg-neutral-700 flex items-center justify-center text-sm font-bold">
                                    {{ strtoupper(substr($person->first_name, 0, 1)) }}
                                </div>
                            @endif

                            <div>
                                <div class="text-neutral-900 dark:text-neutral-100">
                                    {{ $person->full_name }}
                                </div>
                                <div class="text-xs text-neutral-500">
                                    {{ $person->location ?? 'بدون محل سکونت' }}
                                </div>
                            </div>
                        </div>
                    </td>

                    <!-- جنسیت -->
                    <td class="px-4 sm:px-6 py-4 text-sm">
                        @if($person->gender === 'male')
                            <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300">
                                مرد
                            </span>
                        @elseif($person->gender === 'female')
                            <span class="px-2 py-1 text-xs rounded-full bg-pink-100 text-pink-800 dark:bg-pink-900 dark:text-pink-300">
                                زن
                            </span>
                        @else
                            <span class="px-2 py-1 text-xs rounded-full bg-neutral-200 dark:bg-neutral-700">
                                نامشخص
                            </span>
                        @endif
                    </td>

                    <!-- والدین -->
                    <td class="px-4 sm:px-6 py-4 text-sm">
                        @if($person->father || $person->mother)
                            <div>پدر: {{ $person->father?->short_name ?? 'نامشخص' }}</div>
                            <div>مادر: {{ $person->mother?->short_name ?? 'نامشخص' }}</div>
                        @else
                            —
                        @endif
                    </td>

                    <!-- همسر -->
                    <td class="px-4 sm:px-6 py-4 text-sm">
                        {{ $person->spouse?->short_name ?? '—' }}
                    </td>

                    <!-- تاریخ تولد -->
                    <td class="px-4 sm:px-6 py-4 text-sm">
                        {{ $person->dob?->format('Y-m-d') ?? 'نامشخص' }}

                        @if($person->dod)
                            <div class="text-red-500 text-xs">
                                † {{ $person->dod->format('Y') }}
                            </div>
                        @endif
                    </td>

                    <!-- تماس -->
                    <td class="px-4 sm:px-6 py-4 text-sm">
                        @if($person->phone)
                            <div>{{ $person->phone }}</div>
                        @endif

                        @if($person->whatsapp)
                            <div class="text-green-600 text-xs">
                                واتساپ: {{ $person->whatsapp }}
                            </div>
                        @endif
                    </td>

                    <!-- اقدامات -->
                    <td class="px-4 sm:px-6 py-4 text-right space-x-1 sm:space-x-2 rtl:space-x-reverse whitespace-nowrap">

                        <flux:button
                            size="xs"
                            variant="primary"
                            icon:trailing="pencil-square"
                            wire:click="edit('{{ $person->id }}')">
                            ویرایش
                        </flux:button>

                        <flux:button
                            size="xs"
                            variant="danger"
                            icon:trailing="trash"
                            wire:click="delete({{ $person->id }})"
                            wire:confirm="آیا مطمئن هستید که می‌خواهید این عضو خانواده حذف شود؟">
                            حذف
                        </flux:button>

                    </td>

                </tr>

                @empty
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                        <div class="flex flex-col items-center space-y-2">
                            <flux:icon name="users" class="w-12 h-12 opacity-50 mx-auto" />
                            <p>هیچ عضو خانواده ثبت نشده است</p>
                        </div>
                    </td>
                </tr>
                @endforelse

            </tbody>
        </table>
    </div>

    @if($people->hasPages())
    <div class="px-4 sm:px-6 py-4 bg-neutral-50 dark:bg-neutral-800 border-t border-neutral-200 dark:border-neutral-700">
        {{ $people->links() }}
    </div>
    @endif

</div>