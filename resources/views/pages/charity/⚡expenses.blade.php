<?php

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Expense;
use App\Models\Donation;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $expenseId = null;
    public ?int $donation_id = null;
    public string $amount = '';
    public string $description = '';
    public ?string $spent_at = null;

    protected function rules(): array
    {
        return [
            'donation_id' => ['required', 'exists:donations,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string'],
            'spent_at' => ['required', 'date'],
        ];
    }

    public function with(): array
    {
        return [
            'expenses' => Expense::query()
                ->with('donation.donor')
                ->when($this->search, fn($q) =>
                    $q->where('description', 'like', "%{$this->search}%")
                )
                ->latest()
                ->paginate(15),

            'donations' => Donation::withSum('distributions', 'amount')
                ->withSum('expenses', 'amount')
                ->get()
                ->map(function ($d) {
                    $distributed = $d->distributions_sum_amount ?? 0;
                    $spent = $d->expenses_sum_amount ?? 0;
                    $remaining = $d->amount - $distributed - $spent;

                    return [
                        'id' => $d->id,
                        'label' => $d->donor->name . ' — باقی‌مانده: ' .
                            number_format($remaining / 100, 2),
                        'remaining' => $remaining,
                    ];
                }),
        ];
    }

    public function openCreate(): void
    {
        $this->authorize('create', Expense::class);
        $this->resetForm();
        $this->spent_at = now()->format('Y-m-d');
        $this->modal('expense_modal')->show();
    }

    public function openEdit(int $id): void
    {
        $e = Expense::findOrFail($id);
        $this->authorize('update', $e);
        $this->expenseId = $e->id;
        $this->donation_id = $e->donation_id;
        $this->amount = number_format($e->amount / 100, 2, '.', '');
        $this->description = $e->description;
        $this->spent_at = $e->spent_at->format('Y-m-d');

        $this->modal('expense_modal')->show();
    }

    public function save(): void
    {
        $this->validate();

        $amountInCents = (int) round($this->amount * 100);
        $policy = config('charity.overspending_policy');

        DB::transaction(function () use ($amountInCents, $policy) {

            $donation = Donation::lockForUpdate()
                ->withSum('distributions', 'amount')
                ->withSum('expenses', 'amount')
                ->findOrFail($this->donation_id);

            $distributed = $donation->distributions_sum_amount ?? 0;
            $spent = $donation->expenses_sum_amount ?? 0;

            if ($this->expenseId) {
                $current = Expense::find($this->expenseId);
                $spent -= $current->amount;
            }

            $remaining = $donation->amount - $distributed - $spent;

            if ($amountInCents > $remaining && $policy === 'block') {
                throw new \Exception('مبلغ هزینه بیشتر از موجودی باقی‌مانده است.');
            }

            Expense::updateOrCreate(
                ['id' => $this->expenseId],
                [
                    'donation_id' => $this->donation_id,
                    'amount' => $amountInCents,
                    'description' => $this->description,
                    'spent_at' => $this->spent_at,
                ]
            );
        });

        session()->flash('message',
            $this->expenseId
                ? 'هزینه بروزرسانی شد'
                : 'هزینه جدید ثبت شد'
        );

        $this->modal('expense_modal')->close();
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $e = Expense::findOrFail($id);
        $this->authorize('delete', $e);
        $e->delete();
        session()->flash('message', 'هزینه حذف شد');
    }

    public function cancel(): void
    {
        $this->modal('expense_modal')->close();
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset([
            'expenseId',
            'donation_id',
            'amount',
            'description',
            'spent_at',
        ]);
    }
};
?>

<div class="space-y-6" dir="rtl">

{{-- Header & Search --}}
<div class="flex flex-col lg:flex-row gap-4 lg:gap-6 items-stretch lg:items-center justify-evenly">

    <div class="flex-shrink-0">
        <flux:button wire:click="openCreate"
                     variant="primary"
                     size="sm"
                     icon:trailing="plus-circle"
                     class="w-full lg:w-auto">
            هزینه جدید
        </flux:button>
    </div>

    <div class="lg:flex-1 lg:text-left">
        <h1 class="text-center text-2xl font-bold text-neutral-800 dark:text-neutral-100">
            مدیریت هزینه‌ها
        </h1>
    </div>

    <div class="lg:w-64 flex-shrink-0 order-first lg:order-last">
        <flux:input
             size='sm' wire:model.live="search"
            placeholder="جستجوی توضیحات..."
            icon:leading="magnifying-glass"
        />
    </div>
</div>

@if(session()->has('message'))
    <flux:callout variant="success" icon="check-circle">
        {{ session('message') }}
    </flux:callout>
@endif

{{-- Table --}}
<div class="bg-white dark:bg-neutral-900 rounded-xl shadow-sm border border-neutral-200 dark:border-neutral-700 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full table-auto">
            <thead class="bg-neutral-50 dark:bg-neutral-800 border-b border-neutral-200 dark:border-neutral-700">
                <tr class="text-right text-xs sm:text-sm font-medium text-neutral-600 dark:text-neutral-300 uppercase">
                    <th class="px-6 py-3"> منبع کمک مالی</th>
                    <th class="px-6 py-3">مبلغ</th>
                    <th class="px-6 py-3">توضیح</th>
                    <th class="px-6 py-3">تاریخ</th>
                    <th class="px-6 py-3">اقدامات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse($expenses as $expense)
                    <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/50 transition">
                        <td class="px-6 py-4">
                            {{ $expense->donation->donor->name }}
                        </td>
                        <td class="px-6 py-4">
                            {{ number_format($expense->amount / 100, 2) }}
                        </td>
                        <td class="px-6 py-4" title="{{ $expense->description }}">
                            {{ $expense->description }}
                        </td>
                        <td class="px-6 py-4">
                            {{ $expense->spent_at->format('Y-m-d') }}
                        </td>
                        <td class="px-6 py-4 space-x-2 rtl:space-x-reverse" style="white-space: nowrap;">
                            <flux:button size="xs"
                            icon:trailing="pencil-square"
                                         variant="primary"
                                         wire:click="openEdit({{ $expense->id }})">
                                ویرایش
                            </flux:button>

                            <flux:button size="xs"
                            icon:trailing="trash"
                                         variant="danger"
                                         wire:click="delete({{ $expense->id }})"
                                         wire:confirm="آیا مطمئن هستید؟">
                                حذف
                            </flux:button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-neutral-500">
                            هیچ هزینه‌ای ثبت نشده است
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($expenses->hasPages())
        <div class="px-6 py-4 bg-neutral-50 dark:bg-neutral-800 border-t border-neutral-200 dark:border-neutral-700">
            {{ $expenses->links() }}
        </div>
    @endif
</div>

{{-- Modal --}}
<flux:modal name="expense_modal" class="max-w-lg">
    <div class="p-4 space-y-4">

        <h2 class="text-xl font-bold text-center">
            {{ $expenseId ? 'ویرایش هزینه' : 'هزینه جدید' }}
        </h2>

        <flux:select  size='sm' wire:model="donation_id" label="منبع کمک مالی">
            <option value="">انتخاب کمک...</option>
            @foreach($donations as $d)
                <option value="{{ $d['id'] }}">
                    {{ $d['label'] }}
                </option>
            @endforeach
        </flux:select>

        <flux:input  size='sm' wire:model="amount" type="number" step="0.01" label="مبلغ" />
        <flux:input  size='sm' wire:model="spent_at" type="date" label="تاریخ هزینه" />
        <flux:textarea  size='sm' wire:model="description" label="توضیح هزینه"  rows="2"/>

        <div class="flex justify-end gap-3 pt-4 border-t border-neutral-200 dark:border-neutral-700">
            <flux:button variant="ghost" wire:click="cancel">انصراف</flux:button>
            <flux:button variant="primary" wire:click="save">ذخیره</flux:button>
        </div>
    </div>
</flux:modal>

</div>
