@extends('layouts.app')

@section('content')

<style>
    .gf-rep-kpi{ background:#fff; border-radius:18px; padding:18px 20px; box-shadow:0 2px 10px rgba(47,79,62,0.06); height:100%; }
    .gf-rep-kpi .et{ font-size:12.5px; color:rgba(36,36,32,0.55); }
    .gf-rep-kpi .val{ font-size:22px; font-weight:700; color:var(--carbon); }
    .gf-rep-kpi .val.pos{ color:#2F7A4B; }
    .gf-rep-kpi .sub{ font-size:12px; color:rgba(36,36,32,0.55); margin-top:2px; }
    .gf-cuenta{ width:100%; font-size:14px; }
    .gf-cuenta td{ padding:7px 4px; }
    .gf-cuenta td:last-child{ text-align:right; white-space:nowrap; }
    .gf-cuenta tr.sub-total td{ border-top:1px solid rgba(47,79,62,0.18); font-weight:700; color:var(--verde-oscuro); }
    .gf-cuenta tr.gran td{ border-top:2px solid var(--verde-oscuro); font-weight:800; font-size:15.5px; color:var(--verde-oscuro); }
    .gf-ok{ color:#2F7A4B; font-weight:600; } .gf-mal{ color:#B4452F; font-weight:600; }
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="gf-page-title mb-0">Dinero acumulado</h4>
        <p class="gf-page-subtitle mb-0">
            @if(!$d['vacio']) Supercaja: desde la primera venta ({{ $d['desde']->format('d/m/Y') }}) hasta hoy @else Aún no hay ventas registradas @endif
        </p>
    </div>
    <a href="{{ route('reportes.index') }}" class="gf-btn-soft gf-btn-apagado"><i class="bi bi-arrow-left"></i> Reportes</a>
</div>

@if($d['vacio'])
    <div class="gf-card"><div class="p-3 gf-page-subtitle">Cuando haya ventas con caja abierta, aquí verás el acumulado.</div></div>
@else

@php $c = fn($x) => 'C$ ' . number_format($x, 2); @endphp

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="gf-rep-kpi"><div class="et">Supercaja: debería haber</div><div class="val pos">{{ $c($d['superTotal']) }}</div><div class="sub">todo lo recogido menos lo que salió</div></div></div>
    <div class="col-6 col-lg-3"><div class="gf-rep-kpi"><div class="et">En efectivo</div><div class="val">{{ $c($d['superEfectivo']) }}</div><div class="sub">córdobas + dólares</div></div></div>
    <div class="col-6 col-lg-3"><div class="gf-rep-kpi"><div class="et">En el banco</div><div class="val">{{ $c($d['superBanco']) }}</div><div class="sub">tarjeta + transferencia</div></div></div>
    <div class="col-6 col-lg-3"><div class="gf-rep-kpi"><div class="et">Días con ventas</div><div class="val">{{ $d['diasTrabajados'] }}</div><div class="sub">@if($d['diasSinCerrar'] > 0)<span class="gf-mal">{{ $d['diasSinCerrar'] }} sin cerrar</span>@else todos cerrados @endif</div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="gf-card h-100">
            <div class="gf-card-header">Cuenta de la supercaja</div>
            <div class="p-3">
                <table class="gf-cuenta">
                    <tr><td>Ventas en efectivo</td><td>{{ $c($d['ventas']['EFECTIVO']) }}</td></tr>
                    <tr><td>Ventas en dólares (en C$)</td><td>{{ $c($d['ventas']['DOLARES']) }}</td></tr>
                    <tr><td>Ventas con tarjeta</td><td>{{ $c($d['ventas']['TARJETA']) }}</td></tr>
                    <tr><td>Ventas por transferencia</td><td>{{ $c($d['ventas']['TRANSFERENCIA']) }}</td></tr>
                    <tr class="sub-total"><td>Total de ventas desde la primera</td><td>{{ $c($d['superVentas']) }}</td></tr>
                    <tr><td>+ Otros ingresos</td><td>{{ $c($d['superOtros']) }}</td></tr>
                    <tr><td>− Egresos (lo que salió)</td><td>{{ $c($d['superEgresos']) }}</td></tr>
                    <tr class="gran"><td>Debería haber en la supercaja</td><td>{{ $c($d['superTotal']) }}</td></tr>
                </table>
                <div class="small mt-3" style="color:rgba(36,36,32,0.7);">
                    Las ventas ya traen el descuento restado y no incluyen las anuladas. El fondo con que abre cada caja no se cuenta, porque no es dinero recogido.
                    Compras a proveedores aprobadas: <strong>{{ $c($d['comprasAprobadas']) }}</strong>; solo se restan las pagadas por caja
                    (hasta ahora: <strong>{{ $c($d['egresosPorCompra']) }}</strong>).
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="gf-card h-100">
            <div class="gf-card-header">Lo que se ha restado (egresos)</div>
            <div class="p-3">
                @forelse($d['listaEgresos'] as $e)
                    <div class="d-flex justify-content-between py-1" style="font-size:13.5px;">
                        <span>{{ \Carbon\Carbon::parse($e['fecha'])->format('d/m/Y') }} · {{ $e['detalle'] ?: 'Egreso' }}</span>
                        <strong>− {{ $c($e['monto']) }}</strong>
                    </div>
                @empty
                    <p class="gf-page-subtitle mb-0">Aún no se ha registrado ningún egreso.</p>
                @endforelse
                @if(count($d['listaOtros']) > 0)
                    <hr>
                    <div class="gf-page-subtitle mb-1">Otros ingresos sumados</div>
                    @foreach($d['listaOtros'] as $e)
                        <div class="d-flex justify-content-between py-1" style="font-size:13.5px;">
                            <span>{{ \Carbon\Carbon::parse($e['fecha'])->format('d/m/Y') }} · {{ $e['detalle'] ?: 'Ingreso' }}</span>
                            <strong>+ {{ $c($e['monto']) }}</strong>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
</div>

{{-- CONTAR AHORA --}}
<div class="gf-card mb-3">
    <div class="gf-card-header">Contar la supercaja y comparar</div>
    <div class="p-3">
        <p class="gf-page-subtitle">Cuenta el efectivo que hay en la supercaja (córdobas y dólares; no se guarda nada) y compáralo con lo esperado. El banco no entra en este conteo.</p>
        <div class="row g-2 align-items-end">
            <div class="col-md-3"><label class="gf-pos-label">Córdobas (C$)</label><input type="number" step="0.01" min="0" id="cuCord" class="form-control" placeholder="0.00"></div>
            <div class="col-md-3"><label class="gf-pos-label">Dólares (US$)</label><input type="number" step="0.01" min="0" id="cuDol" class="form-control" placeholder="0.00"></div>
            <div class="col-md-6"><div id="cuRes" class="gf-page-subtitle"></div></div>
        </div>
    </div>
</div>

{{-- VERIFICACIONES --}}
<div class="gf-card mb-3">
    <div class="gf-card-header">Verificaciones</div>
    <div class="p-3">
        @php
            $difCuadre = round((float) $d['cuadre']->mov - (float) $d['cuadre']->ventas, 2);
            $nSin = (int) $d['ventasSinMov']->n;
        @endphp
        <div class="mb-2">
            @if(abs($difCuadre) < 0.01)
                <span class="gf-ok"><i class="bi bi-check-circle"></i> Cuadra:</span> lo registrado en caja por ventas ({{ $c($d['cuadre']->mov) }}) es igual al total de las ventas completadas.
            @else
                <span class="gf-mal"><i class="bi bi-exclamation-triangle"></i> No cuadra:</span> caja registra {{ $c($d['cuadre']->mov) }} por ventas y las ventas suman {{ $c($d['cuadre']->ventas) }} (diferencia {{ $c($difCuadre) }}).
            @endif
        </div>
        <div class="mb-2">
            @if($nSin === 0)
                <span class="gf-ok"><i class="bi bi-check-circle"></i> Todas las ventas completadas tienen su movimiento en caja.</span>
            @else
                <span class="gf-mal"><i class="bi bi-exclamation-triangle"></i> {{ $nSin }} venta(s) por {{ $c($d['ventasSinMov']->total) }} no tienen movimiento de caja</span> (se vendieron sin caja abierta). Ese dinero no está incluido arriba.
            @endif
        </div>
        <div class="mb-2">
            @if($d['diasSinCerrar'] === 0)
                <span class="gf-ok"><i class="bi bi-check-circle"></i> No hay días sin cerrar.</span>
            @else
                <span class="gf-mal"><i class="bi bi-exclamation-triangle"></i> {{ $d['diasSinCerrar'] }} día(s) sin cerrar:</span> su dinero sí está contado, pero no se verificó con un arqueo.
            @endif
        </div>
        @if($d['cajasAbiertas'] > 1)
            <div class="gf-mal"><i class="bi bi-exclamation-triangle"></i> Hay {{ $d['cajasAbiertas'] }} cajas abiertas a la vez. Conviene cerrar las anteriores.</div>
        @endif
    </div>
</div>

{{-- POR DÍA --}}
<div class="gf-card">
    <div class="gf-card-header">Día por día</div>
    <div class="p-3">
        <div class="table-responsive">
            <table class="gf-table table-hover">
                <thead><tr><th>Fecha</th><th class="text-end">Ventas</th><th class="text-end">Otros ingresos</th><th class="text-end">Egresos</th><th class="text-end">Neto del día</th><th class="text-end">Acumulado</th><th>Caja</th></tr></thead>
                <tbody>
                    @foreach(array_reverse($d['dias']) as $f)
                        <tr>
                            <td class="fw-semibold">{{ \Carbon\Carbon::parse($f['fecha'])->format('d/m/Y') }}</td>
                            <td class="text-end">{{ $c($f['ventas']) }}</td>
                            <td class="text-end">{{ $c($f['otros']) }}</td>
                            <td class="text-end">{{ $c($f['egresos']) }}</td>
                            <td class="text-end fw-semibold">{{ $c($f['neto']) }}</td>
                            <td class="text-end">{{ $c($f['acumulado']) }}</td>
                            <td>
                                @if($f['estado'] === 'Cerrada') <span class="gf-badge gf-badge-neutro">Cerrada</span>
                                @elseif($f['estado'] === 'En curso') <span class="gf-badge gf-badge-alerta">En curso</span>
                                @else <span class="gf-badge gf-badge-peligro">Sin cerrar</span> @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="small gf-page-subtitle mt-2">El neto del día suma ventas (ya con descuento, sin anuladas) y otros ingresos, y resta egresos, de todas las formas de pago.</div>
    </div>
</div>

<script>
(function(){
    const esperado = {{ round($d['superEfectivo'], 2) }};
    const tc = {{ $d['tipoCambio'] }};
    const cord = document.getElementById('cuCord'), dol = document.getElementById('cuDol'), res = document.getElementById('cuRes');
    const f = n => 'C$ ' + Math.abs(n).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
    function calc(){
        if (cord.value === '' && dol.value === ''){ res.innerHTML = ''; return; }
        const contado = (parseFloat(cord.value)||0) + (parseFloat(dol.value)||0) * tc;
        const dif = Math.round((contado - esperado) * 100) / 100;
        let t = 'Contado: <strong>' + f(contado) + '</strong> (dólares a C$ ' + tc + ') · Esperado: <strong>' + f(esperado) + '</strong><br>';
        if (Math.abs(dif) < 0.01) t += '<span class="gf-ok">Cuadra exacto.</span>';
        else if (dif > 0) t += '<span class="gf-ok">Sobran ' + f(dif) + '</span>';
        else t += '<span class="gf-mal">Faltan ' + f(dif) + '</span>';
        res.innerHTML = t;
    }
    cord.addEventListener('input', calc); dol.addEventListener('input', calc);
})();
</script>

@endif

@endsection
