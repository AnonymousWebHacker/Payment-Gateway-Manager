<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Pago de factura de prueba</title>
    <style>
        body { font: 1rem system-ui, sans-serif; background: #f1f4f8; color: #17243a; padding: 1rem; }
        main { margin: 8vh auto; max-width: 28rem; background: white; padding: 1.75rem; border-radius: 1rem; }
        label { display: grid; gap: .3rem; margin-bottom: .9rem; }
        input, button { font: inherit; border-radius: .5rem; padding: .7rem; }
        input { border: 1px solid #79859a; }
        button { border: 0; color: white; background: #3933a1; cursor: pointer; }
        .error { color: #a01927; }
    </style>
</head>
<body>
<main>
    <p>Modo de prueba</p>
    <h1>Factura {{ $invoice->invoice_number }}</h1>
    <p>Saldo por pagar <strong>S/ {{ number_format(($checkout['settings']['amount'] ?? $invoice->due_amount) / 100, 2) }}</strong></p>
    @if ($checkout)
        <p>Elige Billeteras móviles en Culqi para abrir el código QR.</p>
        <button id="pay" type="button">Abrir Culqi Checkout</button>
        <p id="checkout-status" role="status"></p>
    @else
        <form method="post" action="{{ $action }}">
            @csrf
            <label>Nombres <input name="first_name" autocomplete="given-name" maxlength="50" value="{{ old('first_name') }}" required></label>
            <label>Apellidos <input name="last_name" autocomplete="family-name" maxlength="50" value="{{ old('last_name') }}" required></label>
            <label>Correo <input name="email" type="email" autocomplete="email" maxlength="100" value="{{ old('email') }}" required></label>
            <label>Celular <input name="phone_number" type="tel" autocomplete="tel-national" inputmode="numeric" pattern="[0-9]{9}" value="{{ old('phone_number') }}" required></label>
            @if ($errors->any())
                <p class="error" role="alert">Revisa los nombres, el correo y el número de celular de nueve dígitos.</p>
            @endif
            <button type="submit">Preparar pago de prueba</button>
        </form>
    @endif
</main>
@if ($checkout)
    <script src="https://js.culqi.com/checkout-js"></script>
    <script>
        const checkout = {{ Illuminate\Support\Js::from($checkout) }};
        const status = document.getElementById('checkout-status');

        document.getElementById('pay').addEventListener('click', () => {
            try {
                const culqi = new CulqiCheckout(checkout.key, {
                    settings: checkout.settings,
                    client: checkout.client,
                    options: {
                        lang: 'es',
                        modal: true,
                        installments: false,
                        paymentMethods: {
                            tarjeta: false, yape: false, billetera: true,
                            bancaMovil: false, agente: false, cuotealo: false,
                        },
                    },
                });
                culqi.culqi = () => {
                    status.textContent = 'El pago se registra cuando Culqi confirma la orden.';
                };
                culqi.open();
            } catch {
                status.textContent = 'No se pudo abrir Culqi Checkout. Vuelve a intentarlo.';
            }
        });
    </script>
@endif
</body>
</html>
