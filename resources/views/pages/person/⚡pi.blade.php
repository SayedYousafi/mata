<?php
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;
use Livewire\Component;
use App\Models\Country;
use App\Models\Person;
use App\Models\User;
use App\Models\City;

new class extends Component
{
    use WithFileUploads;

    #[Validate('nullable|image|max:1024')] // Changed to nullable!
    public $photo;
    
    public $name, $dob, $father_name, $grand_name, $editId;
    public $location, $place;
    public $countries = [];
    public $cities = []; 
    public $address;
    public $phone;
    public $gender;
    public $whatsapp;
    public $country_id;
    public $city_id;
    public $existing_photo; // NEW: Store existing photo path

    #[Computed]
    public function person()
    {
        return Auth::user()
            ->person()
            ->with(['country', 'city'])
            ->first();
    }

    public function mount()
    {
        $this->name = Auth::user()->name;
        $this->countries = Country::orderBy('name')->get();
    }

    public function edit()
    {
        $edit = $this->person;

        // Store existing photo path BEFORE filling form
        $this->existing_photo = $edit->photo;

        $this->fill([
            'name' => $edit->user->name,
            'father_name' => $edit->father_name,
            'grand_name' => $edit->grand_name,
            'dob' => $edit->dob,
            'location' => $edit->location,
            'place' => $edit->place,
            'gender' => $edit->gender,
            'phone' => $edit->phone,
            'whatsapp' => $edit->whatsapp,
            'country_id' => $edit->country_id,
            'city_id' => $edit->city_id,
            'address' => $edit->address,
        ]);

        Flux::modal('personal_info')->show();
    }

    public function save()
    {
        if($this->location === 'inside') {
            $this->country_id = 1;
            $this->city_id = 1;
        }

        $path = null;

        // ✅ CRITICAL: Only update photo if NEW file is uploaded
        if ($this->photo) {
            $path = $this->photo->store('photos', 'public');
        } else {
            // Keep existing photo path
            $path = $this->existing_photo;
        }

        $validated = $this->validate([
            'father_name' => ['required', 'string', 'max:255'],
            'grand_name'  => ['required', 'string', 'max:255'],
            'place'       => ['required', Rule::in(['1', '2', '3', '4'])],
            'location'    => ['required', Rule::in(['inside', 'outside'])],
        ]);

        Auth::user()->person()->updateOrCreate(
            ['user_id' => Auth::id()],
            array_merge($validated, [
                'location' => $this->location,
                'place' => $this->place,
                'gender' => $this->gender,
                'phone' => $this->phone,
                'whatsapp' => $this->whatsapp,
                'dob' => $this->dob,
                'country_id' => $this->country_id,
                'city_id' => $this->city_id,
                'address' => $this->address,
                'photo' => $path, // Now retains existing OR uses new
            ])
        );
        
        session()->flash('success', 'اطلاعات شخصی شما با موفقیت ذخیره شد.');
        Flux::modal('personal_info')->close();
    }

    #[Computed]
    public function personPlace(): ?string
    {
        return match ((int) $this->person?->place) {
            1 => 'خانه های بالا',
            2 => 'چل',
            3 => 'قلعه',
            4 => 'شاه مرزاخیل',
            default => null,
        };
    }

};
?>


<div dir="rtl" class="min-h-screen bg-white dark:bg-neutral-900 py-5 px-2">
    <div class="max-w-3xl mx-auto space-y-10">
        @if(session()->has('success'))
        <flux:callout variant="success" icon="check-circle" class="border-green-300 bg-green-50 text-green-800">
            {{ session('success') }}
        </flux:callout>
        @endif
        <div class="flex items-center justify-between">
            <!-- right Side (Title) -->
            <div class="text-right">
                <h2 class="text-2xl font-semibold text-neutral-800 dark:text-neutral-100">
                    مشخصات شخصی
                </h2>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">
                    اطلاعات شخصی خود را مشاهده و ویرایش کنید.
                </p>
            </div>
            <!-- left Side (Avatar) -->
            <div class="shrink-0">
                @if($this->person?->photo)
                <img src="{{ asset('storage/' . $this->person->photo) }}" alt="Profile Photo" class="w-20 h-20 rounded-full object-cover 
                     border border-neutral-200 dark:border-neutral-700">
                @else
                <div class="w-20 h-20 rounded-full 
                            bg-neutral-200 dark:bg-neutral-700 
                            flex items-center justify-center 
                            text-neutral-600 dark:text-neutral-300 
                            text-2xl font-semibold">
                    {{ strtoupper(substr(Auth::user()->name,0,1)) }}
                </div>
                @endif
            </div>
        </div>

        <x-personal_info />

        @unless($this->person)
        <div class="rounded-xl border border-neutral-200 dark:border-neutral-700 p-5">
            <p class="text-sm text-neutral-600 dark:text-neutral-400 mb-4">
                پروفایل شما هنوز تکمیل نشده است. لطفاً برای درج اطلاعات شخصی خود، روی دکمه زیر کلیک کنید.
            </p>
            <flux:modal.trigger name="personal_info">
                <flux:button variant="primary" size="sm">
                    درج معلومات
                </flux:button>
            </flux:modal.trigger>
        </div>
        @else
        <div
            class="rounded-xl border border-neutral-200 dark:border-neutral-700 divide-y divide-neutral-200 dark:divide-neutral-700">
            <div class="grid grid-cols-1 sm:grid-cols-5 gap-6 p-6">
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">نام</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $this->person->user->name }}</p>
                </div>
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">نام پدر</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $this->person->father_name }}</p>
                </div>
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">نام پدرکلان</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $this->person->grand_name }}</p>
                </div>
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">شماره تماس</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $this->person->phone }}</p>
                </div>
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">واتساپ</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $this->person->whatsapp }}</p>
                </div>
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">موقعیت</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">
                        {{ $this->person->location === 'inside' ? 'داخل افغانستان' : 'خارج افغانستان' }}
                    </p>
                </div>
                @if($this->person?->dob)
                <div class="sm:col-span-2">
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">تاریخ تولد</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $this->person->dob }}</p>
                </div>
                @endif
                @if($this->person?->country)
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">کشور</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $this->person->country->name }}
                    </p>
                </div>
                @endif
                @if($this->person?->city)
                <div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">شهر</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $this->person->city->name }}</p>
                </div>
                @endif
                @if($this->person?->address)
                <div class="sm:col-span-1">
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">آدرس</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $this->person->address }}</p>
                </div>
                @endif
                @if($this->person?->place)
                <div class="sm:col-span-1">
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">محل</p>
                    <p class="mt-1 text-sm text-neutral-800 dark:text-neutral-100">{{ $this->personPlace }}</p>
                </div>
                @else
                {{-- Optional: Show placeholder if no place --}}
                <div class="sm:col-span-1">
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">محل</p>
                    <p class="mt-1 text-sm text-neutral-400">نامشخص</p>
                </div>
                @endif

            </div>

            <div class="p-2 flex justify-end">
                <flux:button icon:trailing='pencil-square' wire:click='edit' wire:loading.attr="disabled"
                    wire:loading.class="opacity-50 cursor-not-allowed" variant="primary" size="sm">
                    ویرایش
                </flux:button>
            </div>
        </div>
        @endunless
    </div>
</div>