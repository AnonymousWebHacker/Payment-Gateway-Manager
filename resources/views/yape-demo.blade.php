<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Pago de prueba · {{ $invoiceNumber }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f3eff9; color: #252033; font: 1rem system-ui, sans-serif; }
        main { width: min(94vw, 42rem); padding: clamp(1rem, 4vw, 2rem); background: white; border: 1px solid #e3d9ec; border-radius: 1.25rem; }
        h1 { margin: .35rem 0; } .amount { font-size: 2rem; font-weight: 700; }
        .steps { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem; }
        h2 { font-size: 1.1rem; } img { display: block; max-width: 100%; height: auto; }
        input, button { font: inherit; min-height: 44px; border-radius: .5rem; padding: .55rem .8rem; }
        input { border: 1px solid #8c819c; width: 100%; margin: .35rem 0 .75rem; }
        button { border: 0; background: #57217a; color: white; cursor: pointer; }
        [role=status] { min-height: 2em; font-weight: 600; }
        @media (max-width: 35rem) { .steps { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<main>
    <small>Simulación · {{ $invoiceNumber }}</small>
    <h1>Pago de prueba con Yape</h1>
    <div class="amount">S/ {{ $amount }}</div>
    @if (! $checkout->payment_id && ! $settled)
        <div class="steps">
            <section>
                <h2>1. Enviar aviso simulado</h2>
                <img src="{{ $qr }}" width="160" height="160" alt="QR ilustrativo de prueba">
                <p>Usa un mensaje de prueba en Telegram. El QR es ilustrativo y no recibe dinero.</p>
            </section>
            <form method="post" action="{{ route('pgm.yape.demo.confirm', ['token' => $checkout->token]) }}">
                @csrf
                <h2>2. Confirmar el aviso</h2>
                <label for="code">Código de tres dígitos de la prueba</label>
                <input id="code" name="code" inputmode="numeric" maxlength="3" pattern="[0-9]{3}" required>
                <button>Comprobar pago</button>
            </form>
        </div>
    @endif
    <p role="status">{{ $checkout->payment_id ? 'Pago simulado confirmado' : ($settled ? 'Factura pagada' : '') }}</p>
</main>
<script>
    const form = document.querySelector('form');
    const status = document.querySelector('[role=status]');
    form?.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('button');
        const data = new FormData(form);
        button.disabled = true;
        status.textContent = 'Comprobando el pago de prueba…';
        for (let attempt = 0; attempt < 12; attempt++) {
            try {
                const response = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error();
                const result = await response.json();
                if (result.status === 'confirmed') {
                    form.hidden = true;
                    status.textContent = 'Pago simulado confirmado';
                    return;
                }
                if (result.status === 'review') {
                    status.textContent = 'El aviso requiere revisión.';
                    return;
                }
                await new Promise(resolve => setTimeout(resolve, 11000));
            } catch {
                status.textContent = 'No pudimos verificar el aviso. Vuelve a intentarlo con el mismo código.';
                button.disabled = false;
                return;
            }
        }
        status.textContent = 'El aviso sigue pendiente. Puedes volver a comprobarlo con el mismo código.';
        button.disabled = false;
    });
</script>
</body>
</html>
