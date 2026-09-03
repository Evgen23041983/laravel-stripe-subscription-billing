<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lumora — Subscribe</title>
    <script src="https://js.stripe.com/v3/"></script>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0f172a;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            padding: 24px;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.35);
        }
        h1 { font-size: 20px; margin: 0 0 4px; color: #0f172a; }
        p.sub { margin: 0 0 24px; color: #64748b; font-size: 14px; }
        #payment-element { margin-bottom: 16px; }
        button {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 8px;
            background: #4f46e5;
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }
        button:disabled { opacity: 0.6; cursor: not-allowed; }
        #message {
            margin-top: 14px;
            font-size: 14px;
            color: #b91c1c;
            min-height: 18px;
        }
        #message.success { color: #15803d; }
        .hidden { display: none; }
        .spinner {
            display: inline-block;
            width: 14px; height: 14px;
            border: 2px solid rgba(255,255,255,0.5);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
            vertical-align: -2px;
            margin-right: 6px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="card">
        <h1>Lumora</h1>
        <p class="sub">$20.00 / month subscription</p>

        @if(!$clientSecret)
            <div id="message">This payment link is invalid or has expired.</div>
        @else
            <form id="payment-form">
                <div id="payment-element"></div>
                <button type="submit" id="payment-submit">Subscribe — $20.00/mo</button>
            </form>

            <div id="message"></div>

            <script>
                const stripe = Stripe(@json($stripeKey));
                const clientSecret = @json($clientSecret);

                const paymentForm = document.getElementById('payment-form');
                const paymentSubmit = document.getElementById('payment-submit');
                const messageEl = document.getElementById('message');

                const elements = stripe.elements({ clientSecret });
                elements.create('payment').mount('#payment-element');

                function showMessage(text, isSuccess = false) {
                    messageEl.textContent = text || '';
                    messageEl.classList.toggle('success', isSuccess);
                }

                function setLoading(loading) {
                    paymentSubmit.disabled = loading;
                    paymentSubmit.innerHTML = loading
                        ? '<span class="spinner"></span>Processing…'
                        : 'Subscribe — $20.00/mo';
                }

                paymentForm.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    showMessage('');
                    setLoading(true);

                    try {
                        const { error: submitError } = await elements.submit();
                        if (submitError) {
                            showMessage(submitError.message || 'Please check your card details.');
                            setLoading(false);
                            return;
                        }

                        const { error, paymentIntent } = await stripe.confirmPayment({
                            elements,
                            redirect: 'if_required',
                            confirmParams: {
                                return_url: window.location.origin + '/pay/return',
                            },
                        });

                        if (error) {
                            showMessage(error.message || 'Payment failed. Please check your card details.');
                            setLoading(false);
                            return;
                        }

                        if (paymentIntent && paymentIntent.status === 'succeeded') {
                            paymentSubmit.disabled = true;
                            paymentSubmit.textContent = 'Paid ✓';
                            showMessage('Payment successful! Check your email for access details.', true);
                        } else {
                            showMessage('Payment is processing…', true);
                            setLoading(false);
                        }
                    } catch (err) {
                        console.error(err);
                        showMessage('Unexpected error. Please try again.');
                        setLoading(false);
                    }
                });
            </script>
        @endif
    </div>
</body>
</html>
