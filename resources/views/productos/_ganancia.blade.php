{{-- Calculadora de precio de venta por % de ganancia sobre el costo.
     Va justo debajo del campo "Precio Venta". No guarda nada extra: solo
     calcula el precio de venta; lo que se guarda sigue siendo el precio. --}}
<div class="mb-3 p-3" id="gananciaBox" style="border:1px solid rgba(47,79,62,0.15); border-radius:12px; background:#F7FAF8;">
    <div class="form-check form-switch mb-0">
        <input class="form-check-input" type="checkbox" role="switch" id="usarPorcentaje">
        <label class="form-check-label" for="usarPorcentaje">
            <strong>Calcular el precio de venta con un % de ganancia</strong>
        </label>
    </div>

    <div id="gananciaCampos" style="display:none;" class="mt-3">
        <label for="porcentajeGanancia" class="mb-1">Porcentaje de ganancia sobre el precio de compra</label>
        <div class="input-group" style="max-width:260px;">
            <input type="number" id="porcentajeGanancia" class="form-control" min="0" step="0.01" placeholder="Ej. 30">
            <span class="input-group-text">%</span>
        </div>

        <div class="mt-2 d-flex flex-wrap gap-2">
            @foreach([10, 15, 20, 25, 30, 40, 50] as $pct)
                <button type="button" class="btn btn-sm btn-outline-success gf-pct-rapido" data-pct="{{ $pct }}">{{ $pct }}%</button>
            @endforeach
        </div>

        <div class="text-muted small mt-2">
            El precio de venta se calcula como: precio de compra + el porcentaje, redondeado a centavos.
            Mientras esta opción esté activa, el precio de venta no se escribe a mano.
        </div>
    </div>

    <div class="small mt-3" id="gananciaResumen" style="color:#2F5D3E;"></div>
</div>

<script>
    (function () {
        const compra = document.querySelector('[name="precio_compra"]');
        const venta = document.querySelector('[name="precio_venta"]');
        const chk = document.getElementById('usarPorcentaje');
        const campos = document.getElementById('gananciaCampos');
        const pct = document.getElementById('porcentajeGanancia');
        const resumen = document.getElementById('gananciaResumen');

        const aCentavos = n => Math.round((n + Number.EPSILON) * 100) / 100;
        const txt = n => (Math.round(n * 10000) / 10000).toFixed(4).replace(/0+$/, '').replace(/\.$/, '');
        const fmt2 = n => n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 4 });

        function recalcularVenta() {
            if (!chk.checked) return;

            const c = parseFloat(compra.value);
            const p = parseFloat(pct.value);

            if (!isNaN(c) && !isNaN(p) && p >= 0) {
                venta.value = aCentavos(c * (1 + p / 100)).toFixed(2);
            }
            actualizarResumen();
        }

        function actualizarResumen() {
            const c = parseFloat(compra.value);
            const v = parseFloat(venta.value);

            if (isNaN(c) || isNaN(v) || c <= 0) {
                resumen.textContent = '';
                return;
            }

            const ganancia = v - c;
            const porcentaje = (ganancia / c) * 100;
            resumen.textContent = 'Ganancia por unidad: C$ ' + fmt2(Math.round(ganancia * 10000) / 10000)
                + '  ·  ' + txt(Math.round(porcentaje * 100) / 100) + '% sobre el costo';
        }

        function aplicarModo() {
            campos.style.display = chk.checked ? 'block' : 'none';
            venta.readOnly = chk.checked;
            venta.style.backgroundColor = chk.checked ? '#EEF3EF' : '';
            if (chk.checked) recalcularVenta();
        }

        chk.addEventListener('change', aplicarModo);
        pct.addEventListener('input', recalcularVenta);
        compra.addEventListener('input', function () { recalcularVenta(); actualizarResumen(); });
        venta.addEventListener('input', actualizarResumen);

        document.querySelectorAll('.gf-pct-rapido').forEach(function (b) {
            b.addEventListener('click', function () {
                pct.value = this.dataset.pct;
                recalcularVenta();
            });
        });

        actualizarResumen();
    })();
</script>
