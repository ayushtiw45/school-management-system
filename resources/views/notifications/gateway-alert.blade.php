@if($gateway['fast2sms'] ?? false)
    <div class="alert {{ $gateway['credits'] > 50 ? 'alert-light border' : 'alert-warning' }} small d-flex flex-wrap align-items-center gap-2">
        <i class="bi bi-chat-text fs-5"></i>
        <span>SMS credits left: <strong>{{ number_format($gateway['credits']) }}</strong> <span class="text-muted">(1 credit = 1 SMS)</span>
            @if($gateway['credits'] <= 0) — SMS will not go until you buy an SMS pack.@elseif($gateway['credits'] <= 50) — running low.@endif</span>
        @if(auth()->user()->isAdmin())<a href="{{ route('billing') }}#sms" class="btn btn-sm btn-primary ms-auto"><i class="bi bi-cart-plus"></i> Buy SMS pack</a>@endif
    </div>
@elseif(($gateway['sms'] ?? null) !== 'http' && ($gateway['whatsapp'] ?? null) !== 'http')
    <div class="alert alert-warning small">
        <strong>SMS service is not switched on yet.</strong> Messages are saved in the log with status "Not sent" so nothing is lost.
        Meanwhile you can use the free <i class="bi bi-whatsapp text-success"></i> WhatsApp button on the Pending Fees page.
    </div>
@endif
