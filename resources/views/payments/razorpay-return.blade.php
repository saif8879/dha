<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Check payment status | Dhanode</title>
    <style>
        body { font: 1rem/1.5 system-ui, sans-serif; background: #f4f7fc; color: #182744; margin: 0; min-height: 100vh; display: grid; place-items: center }
        main { background: white; border-radius: 1rem; padding: 2rem; max-width: 26rem; margin: 1rem; box-shadow: 0 12px 40px #1232 }
        a { color: #1449a3; font-weight: 600 }
    </style>
</head>
<body>
<main>
    <strong>Dhanode</strong>
    <h1>Check your payment status</h1>
    <p>Return to the Dhanode app or open your orders. Your purchase will appear once Razorpay confirms payment.</p>
    <a href="{{ route('admin.billing-credits.orders') }}">View my orders</a>
</main>
</body>
</html>
