<?php

use App\Models\Person;
use Livewire\Component;

new class extends Component
{
    public ?int $rootId = null;
    public int $maxGenerations = 5;
    public array $expandedNodes = [];

    public function mount($rootId = null): void
    {
        $this->rootId = $rootId;

        if ($rootId) {
            $this->expandedNodes = [$rootId];
        }
    }

    public function toggleNode(int $nodeId): void
    {
        if (in_array($nodeId, $this->expandedNodes)) {
            $this->expandedNodes = array_values(
                array_diff($this->expandedNodes, [$nodeId])
            );
        } else {
            $this->expandedNodes[] = $nodeId;
        }
    }

    public function expandAll(): void
    {
        $this->expandedNodes = Person::forUser(auth()->id())
            ->pluck('id')
            ->toArray();
    }

    public function collapseAll(): void
    {
        $this->expandedNodes = $this->rootId ? [$this->rootId] : [];
    }

    public function setRoot(int $personId): void
    {
        $this->rootId = $personId;
        $this->expandedNodes = [$personId];
    }

    public function render(): array
    {
        $userId = auth()->id();

        if ($this->rootId) {
            $rootPerson = Person::with([
                    'childrenAsFather.childrenAsFather',
                    'childrenAsMother.childrenAsMother'
                ])
                ->forUser($userId)
                ->find($this->rootId);
        } else {
            $rootPerson = Person::with([
                    'childrenAsFather.childrenAsFather',
                    'childrenAsMother.childrenAsMother'
                ])
                ->forUser($userId)
                ->whereNull('father_id')
                ->whereNull('mother_id')
                ->first();
        }

        $allPeople = Person::forUser($userId)
            ->select('id', 'first_name', 'father_name', 'family_name')
            ->orderBy('family_name')
            ->orderBy('first_name')
            ->get();

        return [
            'rootPerson' => $rootPerson,
            'allPeople' => $allPeople,
            'generations' => $this->countGenerations($rootPerson),
        ];
    }

    private function countGenerations(?Person $person, int $level = 1): int
    {
        if (!$person || $level >= $this->maxGenerations) {
            return $level - 1;
        }

        $maxLevel = $level;

        $children = $person->childrenAsFather
            ->merge($person->childrenAsMother);

        foreach ($children as $child) {
            $childLevel = $this->countGenerations($child, $level + 1);
            $maxLevel = max($maxLevel, $childLevel);
        }

        return $maxLevel;
    }
};
?>


<div class="p-6" dir="rtl">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-neutral-900 dark:text-neutral-100">اعضای خانواده</h2>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">مدیریت اطلاعات اقوام و خانواده</p>
        </div>
        
        <div class="flex gap-2">
            <flux:button wire:click="create" variant="primary">
                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                افزودن شخص
            </flux:button>
            
            <flux:button :href="route('genealogy.tree')" variant="outline">
                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11.5V14m0-2.5v-6a1.5 1.5 0 113 0m-3 6a1.5 1.5 0 00-3 0v2a7.5 7.5 0 0015 0v-5a1.5 1.5 0 00-3 0m-6-3V11m0-5.5v-1a1.5 1.5 0 013 0v1m0 0V11"></path>
                </svg>
                نمایش شجره
            </flux:button>
        </div>
    </div>

    <!-- Search & Filters -->
    <div class="bg-white dark:bg-neutral-900 rounded-xl shadow-sm border border-neutral-200 dark:border-neutral-700 p-4 mb-6">
        <div class="flex flex-col sm:flex-row gap-4">
            <div class="flex-1">
                <flux:input 
                    wire:model.live.debounce.300ms="search" 
                    placeholder="جستجو بر اساس نام، تلفن یا محل..."
                    icon="magnifying-glass"
                />
            </div>
            
            <div class="flex gap-2">
                <flux:select wire:model.live="sortField" class="w-40">
                    <option value="created_at">تاریخ ثبت</option>
                    <option value="first_name">نام</option>
                    <option value="dob">تاریخ تولد</option>
                    <option value="family_name">نام خانوادگی</option>
                </flux:select>
                
                <flux:button wire:click="toggleSortDirection" variant="outline" size="sm" class="px-3">
                    {{ $sortDirection === 'asc' ? '↑' : '↓' }}
                </flux:button>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-neutral-900 rounded-xl shadow-sm border border-neutral-200 dark:border-neutral-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full table-auto">
                <thead class="bg-neutral-50 dark:bg-neutral-800 border-b border-neutral-200 dark:border-neutral-700">
                    <tr class="text-right text-xs sm:text-sm font-medium text-neutral-600 dark:text-neutral-300 uppercase tracking-wider">
                        <th class="px-4 sm:px-6 py-3 rounded-tl-xl">نام و تصویر</th>
                        <th class="px-4 sm:px-6 py-3">جنسیت</th>
                        <th class="px-4 sm:px-6 py-3">والدین</th>
                        <th class="px-4 sm:px-6 py-3">همسر</th>
                        <th class="px-4 sm:px-6 py-3">تاریخ تولد</th>
                        <th class="px-4 sm:px-6 py-3">تماس</th>
                        <th class="px-4 sm:px-6 py-3">محل</th>
                        <th class="px-4 sm:px-6 py-3 rounded-tr-xl">اقدامات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                    @forelse($people as $person)
                        <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/50 transition-colors duration-200">
                            <td class="px-4 sm:px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if($person->photo)
                                        <img src="{{ Storage::url($person->photo) }}" class="w-10 h-10 rounded-full object-cover border border-neutral-200 dark:border-neutral-600">
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-white text-sm font-bold">
                                            {{ mb_substr($person->first_name, 0, 1) }}
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-medium text-neutral-900 dark:text-neutral-100 text-sm">{{ $person->full_name }}</div>
                                        <div class="text-xs text-neutral-500">{{ $person->location ?? 'بدون موقعیت' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $person->gender === 'male' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200' : ($person->gender === 'female' ? 'bg-pink-100 text-pink-800 dark:bg-pink-900 dark:text-pink-200' : 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200') }}">
                                    {{ $person->gender === 'male' ? 'مرد' : ($person->gender === 'female' ? 'زن' : 'دیگر') }}
                                </span>
                            </td>
                            <td class="px-4 sm:px-6 py-4 text-sm text-neutral-600 dark:text-neutral-300">
                                @if($person->father || $person->mother)
                                    <div class="text-xs space-y-0.5">
                                        <div>پ: {{ $person->father?->short_name ?? 'نامشخص' }}</div>
                                        <div>م: {{ $person->mother?->short_name ?? 'نامشخص' }}</div>
                                    </div>
                                @else
                                    <span class="text-neutral-400 text-xs">-</span>
                                @endif
                            </td>
                            <td class="px-4 sm:px-6 py-4 text-sm text-neutral-600 dark:text-neutral-300">
                                {{ $person->spouse?->short_name ?? '-' }}
                            </td>
                            <td class="px-4 sm:px-6 py-4 text-sm text-neutral-600 dark:text-neutral-300">
                                <div>{{ $person->dob ? $person->dob->format('Y/m/d') : 'نامشخص' }}</div>
                                @if($person->dod)
                                    <div class="text-red-500 text-xs mt-0.5">† {{ $person->dod->format('Y') }}</div>
                                @endif
                            </td>
                            <td class="px-4 sm:px-6 py-4 text-sm text-neutral-600 dark:text-neutral-300">
                                @if($person->phone)
                                    <div class="flex items-center gap-1">
                                        <svg class="w-3 h-3 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                                        </svg>
                                        {{ $person->phone }}
                                    </div>
                                @endif
                                @if($person->whatsapp)
                                    <div class="text-green-600 text-xs mt-0.5 flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                                        </svg>
                                        {{ $person->whatsapp }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 sm:px-6 py-4 text-sm text-neutral-600 dark:text-neutral-300">
                                {{ $person->place ?? '-' }}
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <flux:button wire:click="edit({{ $person->id }})" variant="ghost" size="sm" icon="pencil-square" tooltip="ویرایش" />
                                    <flux:button wire:click="delete({{ $person->id }})" wire:confirm="آیا از حذف این شخص اطمینان دارید؟" variant="ghost" size="sm" icon="trash" class="text-red-600 hover:text-red-700" tooltip="حذف" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 sm:px-6 py-12 text-center text-neutral-500">
                                <svg class="w-12 h-12 mx-auto mb-3 text-neutral-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                                <p class="text-lg font-medium mb-1">هیچ عضوی یافت نشد</p>
                                <p class="text-sm">با کلیک روی «افزودن شخص» شروع کنید</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="px-4 sm:px-6 py-4 border-t border-neutral-200 dark:border-neutral-700">
            {{ $people->links() }}
        </div>
    </div>

    <!-- Modal -->
    @if($showModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-neutral-500 bg-opacity-75 transition-opacity" wire:click="closeModal"></div>
                
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                
                <div class="inline-block align-bottom bg-white dark:bg-neutral-900 rounded-xl text-right overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-neutral-200 dark:border-neutral-700">
                    <div class="bg-neutral-50 dark:bg-neutral-800 px-4 py-3 sm:px-6 flex justify-between items-center border-b border-neutral-200 dark:border-neutral-700">
                        <h3 class="text-lg font-medium text-neutral-900 dark:text-neutral-100">
                            {{ $editingId ? 'ویرایش شخص' : 'افزودن شخص جدید' }}
                        </h3>
                        <button wire:click="closeModal" class="text-neutral-400 hover:text-neutral-500">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    
                    <form wire:submit="save" class="px-4 py-5 sm:p-6 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <flux:input wire:model="form.first_name" label="نام *" required />
                            <flux:input wire:model="form.father_name" label="نام پدر *" required />
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <flux:input wire:model="form.grand_name" label="نام پدرکلان" />
                            <flux:input wire:model="form.family_name" label="نام خانوادگی" />
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <flux:select wire:model="form.gender" label="جنسیت">
                                <option value="">انتخاب کنید</option>
                                <option value="male">مرد</option>
                                <option value="female">زن</option>
                                <option value="other">دیگر</option>
                            </flux:select>
                            
                            <flux:input type="date" wire:model="form.dob" label="تاریخ تولد" />
                            <flux:input type="date" wire:model="form.dod" label="تاریخ وفات (در صورت فوت)" />
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <flux:select wire:model="form.father_id" label="پدر">
                                <option value="">انتخاب پدر</option>
                                @foreach($potentialFathers as $father)
                                    <option value="{{ $father->id }}">{{ $father->short_name }}</option>
                                @endforeach
                            </flux:select>
                            
                            <flux:select wire:model="form.mother_id" label="مادر">
                                <option value="">انتخاب مادر</option>
                                @foreach($potentialMothers as $mother)
                                    <option value="{{ $mother->id }}">{{ $mother->short_name }}</option>
                                @endforeach
                            </flux:select>
                            
                            <flux:select wire:model="form.spouse_id" label="همسر">
                                <option value="">انتخاب همسر</option>
                                @foreach($potentialSpouses as $spouse)
                                    @if($spouse->id !== $editingId)
                                        <option value="{{ $spouse->id }}">{{ $spouse->short_name }}</option>
                                    @endif
                                @endforeach
                            </flux:select>
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <flux:input wire:model="form.phone" label="تلفن" dir="ltr" />
                            <flux:input wire:model="form.whatsapp" label="واتساپ" dir="ltr" />
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <flux:input wire:model="form.location" label="موقعیت فعلی" />
                            <flux:input wire:model="form.place" label="محل تولد" />
                        </div>
                        
                        <flux:textarea wire:model="form.address" label="آدرس" rows="2" />
                        <flux:textarea wire:model="form.bio" label="توضیحات / بیوگرافی" rows="3" />
                        
                        <div class="pt-4 border-t border-neutral-200 dark:border-neutral-700 flex justify-end gap-3">
                            <flux:button type="button" wire:click="closeModal" variant="outline">
                                انصراف
                            </flux:button>
                            <flux:button type="submit" variant="primary">
                                {{ $editingId ? 'به‌روزرسانی' : 'ذخیره' }}
                            </flux:button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>