<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{{ ($paid ?? false) ? 'Payment received' : 'Check payment status' }} | Dhanode</title>
    <style>
        body { font: 1rem/1.5 system-ui, sans-serif; background: #f4f7fc; color: #182744; margin: 0; min-height: 100vh; display: grid; place-items: center }
        main { background: white; border-radius: 1rem; padding: 2rem; max-width: 26rem; margin: 1rem; box-shadow: 0 12px 40px #1232 }
        a { color: #1449a3; font-weight: 600 }
    </style>
</head>
<body>
<main>
    <img src="{{ asset('assets/images/logo-full.png') }}" alt="Dhanode - Click. Connect. Continue." width="132" height="137" style="display:block;margin:0 auto 22px">
    @if($paid ?? false)
        <h1>Payment received</h1>
        @if($forCredits ?? false)
            <p>Thank you. The credits are already in your wallet. You can use them now.</p>
            <a href="{{ route('admin.billing-credits.credit-wallet') }}">Open my wallet</a>
        @else
            <p>Thank you. Your purchase is active now.</p>
            <a href="{{ route('admin.billing-credits.current-plan') }}">Open My Plan</a>
        @endif
    @else
        <h1>Check your payment status</h1>
        <p>Return to the Dhanode app or open your orders. Your purchase will appear once Razorpay confirms payment, usually within a minute.</p>
        <a href="{{ route('admin.billing-credits.orders') }}">View my orders</a>
    @endif
</main>
</body>
</html>
