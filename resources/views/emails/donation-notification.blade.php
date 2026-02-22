@component('mail::message')
<div dir="rtl" style="text-align: right; font-weight: bold;">
# اطلاعیه کمک مالی جدید
</div>
<div dir="rtl" style="text-align: right;">
هموطنان عزیز، باز هم یک دوست خدا <strong>{{ $donation->donor->name }}</strong> کمک مالی  به مبلغ <strong>{{ number_format($donation->amount / 100, 2) }}</strong> افغانی را در تاریخ {{ $donation->donated_at->format('Y-m-d') }} کرده است. 
</div> 
<div dir="rtl" style="text-align: right;">
    و چنین،سفارش را هم نمودند <strong>{{ $donation->note }}</strong>
از سخاوتمندی شان سپاسگزاریم. و خداوند به ایشان خیر دنیا و آخرت عطا فرماید.
</div>
<br> <br> 
<div dir="rtl" style="text-align: right;">
از طرف تیم رهبری {{ config('app.name') }}
</div>
@endcomponent
