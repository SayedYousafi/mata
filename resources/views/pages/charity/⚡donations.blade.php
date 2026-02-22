<?php

use Livewire\WithPagination;
use App\Models\Donation;
use App\Models\Donor;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use App\Models\User;
use App\Mail\DonationNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http; // ← ADD for API calls

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $donationId = null;
    public ?int $donor_id = null;
    public ?string $original_amount = null;
    public string $amount = ''; // Auto-filled with AFN conversion
    public ?string $note = null;
    public ?string $donated_at = null;
    public string $currency = '';
    public ?float $exchange_rate = null; // ← ADD to store rate

    // Available currencies list
    public array $currencies = [
        'USD' => 'دالر امریکایی',
        'EUR' => 'یورو',
        'GBP' => 'پوند انگلیس',
        'CAD' => 'دالر کانادا',
        'AUD' => 'دالر استرالیا',
        'PKR' => 'روپیه پاکستان',
        'IRR' => 'ریال ایران',
        'AFN' => 'افغانی',
    ];

    protected function rules(): array
    {
        return [
            'donor_id' => ['required', 'exists:donors,id'],
            'currency' => ['required', 'in:' . implode(',', array_keys($this->currencies))],
            'original_amount' => ['required', 'numeric', 'min:0.01'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'donated_at' => ['required', 'date'],
            'note' => ['nullable', 'string'],
        ];
    }

    public function with(): array
    {
        return [
            'donations' => Donation::query()
                ->with('donor')
                ->when($this->search, fn ($q) =>
                    $q->whereHas('donor', fn ($d) =>
                        $d->where('name', 'like', "%{$this->search}%")
                    )
                )
                ->latest()
                ->paginate(15),

            'donors' => Donor::orderBy('name')->get(),
        ];
    }

    // ← ADD: Auto-convert when original_amount changes
    public function updatedOriginalAmount($value): void
    {
        $this->convertToAFN();
    }

    // ← ADD: Auto-convert when currency changes
    public function updatedCurrency($value): void
    {
        $this->convertToAFN();
    }

    // ← ADD: Conversion logic
    private function convertToAFN(): void
    {
        if (empty($this->original_amount) || empty($this->currency)) {
            $this->amount = '';
            $this->exchange_rate = null;
            return;
        }

        // If currency is already AFN, no conversion needed
        if ($this->currency === 'AFN') {
            $this->amount = $this->original_amount;
            $this->exchange_rate = 1.0;
            return;
        }

        try {
            // Fetch exchange rate from API (cached for 24 hours)
            $rate = $this->getExchangeRate($this->currency, 'AFN');
            $this->exchange_rate = $rate;
            
            // Calculate AFN amount
            $converted = (float) $this->original_amount * $rate;
            $this->amount = number_format($converted, 2, '.', '');
            
        } catch (\Exception $e) {
            // Fallback: show error or use cached rate
            $this->addError('currency', 'خطا در دریافت نرخ ارز. لطفاً دوباره تلاش کنید.');
        }
    }

    // ← ADD: Get exchange rate with caching
    private function getExchangeRate(string $from, string $to): float
    {
        $cacheKey = "exchange_rate_{$from}_{$to}";
        
        return \Cache::remember($cacheKey, now()->addHours(24), function () use ($from, $to) {
            // Using free ExchangeRate-API (no key required for basic tier)
            $response = Http::get("https://open.er-api.com/v6/latest/{$from}");
            
            if ($response->successful() && isset($response->json()['rates'][$to])) {
                return (float) $response->json()['rates'][$to];
            }
            
            throw new \Exception('Failed to fetch exchange rate');
        });
    }

    public function cancel(): void
    {
        $this->modal('donation_modal')->close();
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->donated_at = now()->format('Y-m-d');
        $this->modal('donation_modal')->show();
    }

    public function openEdit(int $id): void
    {
        $donation = Donation::findOrFail($id);
        $this->authorize('update', $donation);
        
        $this->donationId = $donation->id;
        $this->donor_id = $donation->donor_id;
        
        // ← MODIFIED: Load original values if they exist
        $this->currency = $donation->original_currency ?? 'AFN';
        $this->original_amount = $donation->original_amount 
            ? number_format($donation->original_amount / 100, 2, '.', '')
            : number_format($donation->amount / 100, 2, '.', '');
        $this->exchange_rate = $donation->exchange_rate;
        
        $this->amount = number_format($donation->amount / 100, 2, '.', '');
        $this->note = $donation->note;
        $this->donated_at = $donation->donated_at->format('Y-m-d');

        $this->modal('donation_modal')->show();
    }

    public function save(): void
    {
        $this->validate();

        $amountInCents = (int) round($this->amount * 100);
        $originalAmountInCents = $this->original_amount 
            ? (int) round($this->original_amount * 100) 
            : $amountInCents;

        $donation = Donation::updateOrCreate(
            ['id' => $this->donationId],
            [
                'donor_id' => $this->donor_id,
                'recorded_by' => Auth::id(),
                'amount' => $amountInCents, // AFN converted amount
                'original_amount' => $originalAmountInCents, // User's input amount
                'original_currency' => $this->currency,
                'exchange_rate' => $this->exchange_rate ?? 1.0,
                'note' => $this->note,
                'donated_at' => $this->donated_at,
            ]
        );

        if (!$this->donationId) {
            $this->notifyAllUsers($donation);
        }

        $msg = $this->donationId
            ? 'کمک مالی با موفقیت بروزرسانی شد!'
            : 'کمک مالی جدید با موفقیت ثبت شد!';

        session()->flash('message', $msg);

        $this->modal('donation_modal')->close();
        $this->resetForm();
    }

    private function notifyAllUsers(Donation $donation): void
    {
        $users = User::where('role', '!=', 'admin')->get();
        
        foreach ($users as $user) {
            Mail::to($user)->queue(new DonationNotification($donation));
        }
    }

    public function delete(int $id): void
    {
        $d = Donation::findOrFail($id);
        $this->authorize('delete', $d);
        $d->delete();
        session()->flash('message', 'کمک مالی با موفقیت حذف شد!');
    }

    private function resetForm(): void
    {
        $this->reset([
            'donationId',
            'donor_id',
            'original_amount',
            'amount',
            'note',
            'donated_at',
            'currency',
            'exchange_rate',
        ]);
    }
};
?>

<div class="space-y-4" dir="rtl">

    {{-- Header & Search Combined --}}
    <div class="flex flex-col lg:flex-row gap-4 lg:gap-6 items-stretch lg:items-center justify-evenly">

        {{-- New Donation Button --}}
        <div class="flex-shrink-0">
            <flux:button wire:click="openCreate"
                         variant="primary"
                         size="sm"
                         icon:trailing="plus-circle"
                         class="w-full lg:w-auto">
                ثبت کمک مالی جدید
            </flux:button>
        </div>

        {{-- Title --}}
        <div class="lg:flex-1 lg:text-left">
            <h1 class="text-center text-2xl font-bold text-neutral-800 dark:text-neutral-100">
                جمع آوری کمک های مالی
            </h1>
        </div>

        {{-- Search --}}
        <div class="lg:w-64 flex-shrink-0 order-first lg:order-last">
            <flux:input
                wire:model.live="search"
                placeholder="جستجو بر اساس اهدا کننده..."
                icon:leading="magnifying-glass"
            />
        </div>
    </div>

    {{-- Flash Message --}}
    @if(session()->has('message'))
        <flux:callout variant="success"
                      icon="check-circle"
                      class="border-green-300 bg-green-50 text-green-800">
            {{ session('message') }}
        </flux:callout>
    @endif

    {{-- Table --}}
    <div class="bg-white dark:bg-neutral-900 rounded-xl shadow-sm border border-neutral-200 dark:border-neutral-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full table-auto">
                <thead class="bg-neutral-50 dark:bg-neutral-800 border-b border-neutral-200 dark:border-neutral-700">
                    <tr class="text-right text-xs sm:text-sm font-medium text-neutral-600 dark:text-neutral-300 uppercase tracking-wider">
                        <th class="px-6 py-3">اهدا کننده</th>
                        <th class="px-6 py-3">مبلغ</th>
                        <th class="px-6 py-3">تاریخ</th>
                        <th class="px-6 py-3 rounded-tr-xl">اقدامات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                    @forelse($donations as $donation)
                        <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium">
                                {{ $donation->donor->name }}
                            </td>
                            <td class="px-6 py-4">
                                {{ number_format($donation->amount / 100, 2) }}
                            </td>
                            <td class="px-6 py-4">
                                {{ $donation->donated_at->format('Y-m-d') }}
                            </td>
                            <td class="px-6 py-4 space-x-2 rtl:space-x-reverse">
                                <flux:button size="xs"
                                             variant="primary"
                                             icon:trailing="pencil-square"
                                             wire:click="openEdit({{ $donation->id }})">
                                    ویرایش
                                </flux:button>

                                <flux:button size="xs"
                                             variant="danger"
                                             icon:trailing="trash"
                                             wire:click="delete({{ $donation->id }})"
                                             wire:confirm="آیا مطمئن هستید که می‌خواهید این کمک مالی را حذف کنید؟">
                                    حذف
                                </flux:button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-neutral-500">
                                هیچ کمک مالی ثبت نشده است
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($donations->hasPages())
            <div class="px-6 py-4 bg-neutral-50 dark:bg-neutral-800 border-t">
                {{ $donations->links() }}
            </div>
        @endif
    </div>

    {{-- Modal --}}
    <flux:modal name="donation_modal" class="w-full max-w-md sm:max-w-lg mx-auto">
        <div class="space-y-4 p-4">

            <h2 class="text-xl font-bold text-right">
                {{ $donationId ? 'ویرایش کمک مالی' : 'ثبت کمک مالی جدید' }}
            </h2>

            <div class="space-y-4">

                <flux:select wire:model="donor_id"
                             label="اهدا کننده"
                             required>
                    <option value="">انتخاب اهدا کننده...</option>

                    @foreach($donors as $donor)
                        <option value="{{ $donor->id }}">
                            {{ $donor->name }}
                        </option>
                    @endforeach
                </flux:select>
                
                {{-- Currency Selection --}}
                <flux:select wire:model.live="currency"
                            label="واحد پول"
                            required>
                    <option value="">انتخاب واحد پول...</option>
                    @foreach ($currencies as $code => $name)
                        <option value="{{ $code }}">{{ $name }}</option>
                    @endforeach
                </flux:select>

                {{-- Original Amount Input --}}
                <flux:input
                    wire:model.live="original_amount"
                    type="number"
                    step="0.01"
                    label="مبلغ ({{ $currency ? $currencies[$currency] : 'واحد انتخاب شده' }})"
                    placeholder="مثال: 100.00"
                    required
                    size="sm"
                />

                {{-- Exchange Rate Display (optional, for transparency) --}}
                @if($exchange_rate && $currency !== 'AFN')
                    <div class="text-sm text-neutral-500 text-right">
                        نرخ تبادله: 1 {{ $currency }} = {{ number_format($exchange_rate, 4) }} AFN
                    </div>
                @endif

                {{-- AFN Amount (Read-only, auto-filled) --}}
                <flux:input
                    wire:model="amount"
                    type="number"
                    step="0.01"
                    label="مبلغ (افغانی - AFN)"
                    placeholder="به صورت خودکار محاسبه می‌شود..."
                    required
                    size="sm"
                    readonly
                    class="bg-neutral-100 dark:bg-neutral-800"
                />
                <flux:input
                    wire:model="donated_at"
                    type="date"
                    label="تاریخ"
                    required
                    size="sm"
                />

                <flux:textarea
                    wire:model="note"
                    label="یادداشت"
                    placeholder="توضیحات اضافی..."
                    rows="2"
                    size="sm"   
                />

            </div>

            <div class="flex justify-end gap-3 pt-6 border-t">
                <flux:button variant="ghost"
                             size="sm"
                             wire:click="cancel">
                    انصراف
                </flux:button>

                <flux:button variant="primary"
                             size="sm"
                             wire:click="save">
                    {{ $donationId ? 'بروزرسانی' : 'ثبت' }}
                </flux:button>
            </div>

        </div>
    </flux:modal>

</div>
