<?php

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Distribution;
use App\Models\Donation;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $distributionId = null;
    public ?int $recipient_id = null;
    public ?int $donation_id = null;
    public string $amount = '';
    public ?string $note = null;
    public ?string $distributed_at = null;

    public ?string $policyWarning = null;

    protected function rules(): array
    {
        return [
            'donation_id'   => ['required', 'exists:donations,id'],
            'recipient_id'  => ['required', 'exists:recipients,id'],
            'amount'        => ['required', 'numeric', 'min:0.01'],
            'distributed_at'=> ['required', 'date'],
            'note'          => ['nullable', 'string'],
        ];
    }

    public function with(): array
    {
        return [
            'distributions' => Distribution::query()
                ->with(['donation.donor', 'recipient'])
                ->when($this->search, function ($q) {
                    $q->whereHas('recipient', fn($r) => 
                        $r->where('name', 'like', "%{$this->search}%")
                    );
                })
                ->latest()
                ->paginate(15),

                'donations' => Donation::withSum('distributions', 'amount')
                    ->withSum('expenses', 'amount')
                    ->latest()
                    ->get()
                    ->map(function ($d) {
                        $distributed = $d->distributions_sum_amount ?? 0;
                        $spent = $d->expenses_sum_amount ?? 0;
                        $real_remaining = $d->amount - $distributed - $spent;

                        return [
                            'id'       => $d->id,
                            'label'    => $d->donor->name . ' — باقی‌مانده: ' .
                                        number_format($real_remaining / 100, 2),
                            'remaining'=> $real_remaining,   // ← optional, but useful if you use it elsewhere
                        ];
                    }),

            'recipients' => \App\Models\Recipient::orderBy('name')->get(),
        ];
    }

    public function openCreate(): void
    {
        $this->authorize('create', Distribution::class);   
        $this->resetForm();
        $this->distributed_at = now()->format('Y-m-d');
        $this->modal('distribution_modal')->show();
    }

    public function openEdit(int $id): void
    {
        $d = Distribution::findOrFail($id);
        $this->authorize('update', $d);
        $this->distributionId  = $d->id;
        $this->donation_id     = $d->donation_id;
        $this->recipient_id    = $d->recipient_id;
        $this->amount          = number_format($d->amount / 100, 2, '.', '');
        $this->note            = $d->note;
        $this->distributed_at  = $d->distributed_at->format('Y-m-d');

        $this->modal('distribution_modal')->show();
    }

public function save(): void
{
    $this->validate();
    $this->policyWarning = null;

    $amountInCents = (int) round($this->amount * 100);
    $policy = config('charity.overspending_policy');

    DB::transaction(function () use ($amountInCents, $policy) {

        $donation = Donation::lockForUpdate()
            ->withSum('distributions', 'amount')
            ->withSum('expenses', 'amount')
            ->findOrFail($this->donation_id);

        $alreadyDistributed = $donation->distributions_sum_amount ?? 0;
        $alreadySpent       = $donation->expenses_sum_amount     ?? 0;

        if ($this->distributionId) {
            $current = Distribution::find($this->distributionId);
            $alreadyDistributed -= $current->amount;
        }

        // ────────────────────────────────────────────────
        //   The important line that was missing:
        $remaining = $donation->amount - $alreadyDistributed - $alreadySpent;
        // ────────────────────────────────────────────────

        if ($amountInCents > $remaining) {

            if ($policy === 'block') {
                throw new \Exception('مبلغ وارد شده بیشتر از موجودی باقی‌مانده است.');
            }

            if ($policy === 'warn') {
                $this->policyWarning = '⚠️ این توزیع باعث منفی شدن موجودی کمک مالی می‌شود.';
            }

            // Optional: you can also stop saving on warn if you prefer strict behavior
            // if ($policy === 'warn') {
            //     return; // or throw exception — depending on your policy
            // }
        }

        Distribution::updateOrCreate(
            ['id' => $this->distributionId],
            [
                'donation_id'    => $this->donation_id,
                'recipient_id'   => $this->recipient_id,
                'amount'         => $amountInCents,
                'note'           => $this->note,
                'distributed_at' => $this->distributed_at,
                'recorded_by'    => Auth::id(),
            ]
        );
    });

    session()->flash(
        'message',
        $this->distributionId ? 'توزیع با موفقیت بروزرسانی شد' : 'توزیع جدید با موفقیت ثبت شد'
    );

    $this->modal('distribution_modal')->close();
    $this->resetForm();
}
    public function delete(int $id): void
    {
        $d = Distribution::findOrFail($id);
        $this->authorize('delete', $d);
        $d->delete();
        session()->flash('message', 'توزیع با موفقیت حذف شد');
    }

    public function cancel(): void
    {
        $this->modal('distribution_modal')->close();
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset([
            'distributionId', 'donation_id', 'recipient_id',
            'amount', 'note', 'distributed_at', 'policyWarning'
        ]);
    }
};
?>

<div class="space-y-4" dir="rtl">

    <!-- Header + Search + Button -->
    <div class="flex flex-col lg:flex-row gap-4 lg:gap-6 items-stretch lg:items-center justify-evenly">

        <div class="flex-shrink-0">
            <flux:button wire:click="openCreate"
                         variant="primary"
                         size="sm"
                         icon:trailing="plus-circle"
                         class="w-full lg:w-auto">
                ثبت توزیع جدید
            </flux:button>
        </div>

        <div class="lg:flex-1 lg:text-left">
            <h1 class="text-center text-2xl font-bold text-neutral-800 dark:text-neutral-100">
                توزیع کمک‌ها
            </h1>
        </div>

        <div class="lg:w-64 flex-shrink-0 order-first lg:order-last">
            <flux:input
                wire:model.live="search"
                placeholder="جستجو بر اساس دریافت‌کننده..."
                icon:leading="magnifying-glass"
            />
        </div>
    </div>

    <!-- Flash -->
    @if(session()->has('message'))
    <flux:callout variant="success" icon="check-circle" class="border-green-300 bg-green-50 text-green-800">
        {{ session('message') }}
    </flux:callout>
    @endif

    <!-- Table -->
    <div class="bg-white dark:bg-neutral-900 rounded-xl shadow-sm border border-neutral-200 dark:border-neutral-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full table-auto">
                <thead class="bg-neutral-50 dark:bg-neutral-800 border-b border-neutral-200 dark:border-neutral-700">
                    <tr class="text-right text-xs sm:text-sm font-medium text-neutral-600 dark:text-neutral-300 uppercase tracking-wider">
                        <th class="px-6 py-3">دریافت‌کننده</th>
                        <th class="px-6 py-3">اهدا کننده</th>
                        <th class="px-6 py-3">مبلغ</th>
                        <th class="px-6 py-3">تاریخ</th>
                        <th class="px-6 py-3 rounded-tr-xl">اقدامات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                    @forelse($distributions as $d)
                        <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium">
                                {{ $d->recipient->name ?? '—' }}
                            </td>
                            <td class="px-6 py-4">
                                {{ $d->donation->donor->name ?? '—' }}
                            </td>
                            <td class="px-6 py-4">
                                {{ number_format($d->amount / 100, 2) }}
                            </td>
                            <td class="px-6 py-4">
                                {{ $d->distributed_at->format('Y-m-d') }}
                            </td>
                            <td class="px-6 py-4 space-x-2 rtl:space-x-reverse">
                                <flux:button size="xs" variant="primary" icon:trailing="pencil-square"
                                             wire:click="openEdit({{ $d->id }})">
                                    ویرایش
                                </flux:button>
                                <flux:button size="xs" variant="danger" icon:trailing="trash"
                                             wire:click="delete({{ $d->id }})"
                                             wire:confirm="حذف این توزیع؟">
                                    حذف
                                </flux:button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-neutral-500">
                                هیچ توزیعی ثبت نشده است
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($distributions->hasPages())
            <div class="px-6 py-4 bg-neutral-50 dark:bg-neutral-800 border-t">
                {{ $distributions->links() }}
            </div>
        @endif
    </div>

    <!-- Modal -->
    <flux:modal name="distribution_modal" class="w-full max-w-md sm:max-w-lg mx-auto">
        <div class="space-y-4 p-4">

            <h2 class="text-xl font-bold text-center">
                {{ $distributionId ? 'ویرایش توزیع' : 'ثبت توزیع جدید' }}
            </h2>

            @if($policyWarning)
                <flux:callout variant="warning">
                    {{ $policyWarning }}
                </flux:callout>
            @endif

            <div class="space-y-4">

                <flux:select wire:model="donation_id" label="کمک مالی" required>
                    <option value="">انتخاب کمک مالی...</option>
                    @foreach($donations as $d)
                        <option value="{{ $d['id'] }}">{{ $d['label'] }}</option>
                    @endforeach
                </flux:select>

                <flux:select wire:model="recipient_id" label="دریافت کننده" required>
                    <option value="">انتخاب دریافت کننده...</option>
                    @foreach($recipients as $r)
                        <option value="{{ $r->id }}">{{ $r->name }}</option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="amount" type="number" step="0.01" label="مبلغ"
                            placeholder="مثال: 250000" required size="sm" />

                <flux:input wire:model="distributed_at" type="date" label="تاریخ" required size="sm" />

                <flux:textarea wire:model="note" label="یادداشت" placeholder="توضیحات اضافی..." rows="2" size="sm" />

            </div>

            <div class="flex justify-end gap-3 pt-6 border-t">
                <flux:button variant="ghost" size="sm" wire:click="cancel">
                    انصراف
                </flux:button>
                <flux:button variant="primary" size="sm" wire:click="save">
                    {{ $distributionId ? 'بروزرسانی' : 'ثبت' }}
                </flux:button>
            </div>

        </div>
    </flux:modal>

</div>