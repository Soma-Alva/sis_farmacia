@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="gf-page-title mb-0">Descuentos otorgados</h4>
        <p class="gf-page-subtitle mb-0">{{ $desde->format('d/m/Y') }} – {{ $hasta->format('d/m/Y') }}</p>
    </div>
    <a href="{{ route('reportes.index') }}" class="gf-btn-soft gf-btn-apagado"><i class="bi bi-arrow-left"></i> Reportes</a>
</div>

@include('reportes._filtro', ['ruta' => 'reportes.descuentos', 'excel' => 'reportes.descuentos.excel'])

@php
    $bruto = (float) $tot->cobrado + (float) $tot->descuento;
    $pct = $bruto > 0 ? ((float) $tot->descuento / $bruto) * 100 : 0;
@endphp

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="gf-rep-kpi"><div class="et">Total descontado</div><div class="val neg">C$ {{ number_format($tot->descuento, 2) }}</div></div></div>
    <div class="col-6 col-lg-3"><div class="gf-rep-kpi"><div class="et">Ventas con descuento</div><div class="val">{{ $tot->ventas }}</div><div class="sub">de {{ $totalVentas }} ventas del periodo</div></div></div>
    <div class="col-6 col-lg-3"><div class="gf-rep-kpi"><div class="et">Cobrado en esas ventas</div><div class="val">C$ {{ number_format($tot->cobrado, 2) }}</div></div></div>
    <div class="col-6 col-lg-3"><div class="gf-rep-kpi"><div class="et">% sobre su valor de lista</div><div class="val">{{ number_format($pct, 1) }}%</div></div></div>
</div>

<div class="gf-card">
    <div class="gf-card-header">Ventas con descuento</div>
    <div class="p-3">
        @if($ventas->total() > 0)
            <div class="table-responsive">
                <table class="gf-table table-hover">
                    <thead>
                        <tr><th>Ticket</th><th>Fecha</th><th>Cliente</th><th>Cajero</th><th>Pago</th><th class="text-end">Descuento</th><th class="text-end">Total cobrado</th><th>Motivo</th></tr>
                    </thead>
                    <tbody>
                        @foreach($ventas as $v)
                            <tr>
                                <td class="fw-semibold"><a href="{{ route('ventas.show', $v->id_venta) }}" style="color:var(--verde-medio);text-decoration:none;">{{ $v->numero_ticket }}</a></td>
                                <td class="gf-page-subtitle">{{ \Carbon\Carbon::parse($v->fecha_venta)->format('d/m/Y H:i') }}</td>
                                <td>{{ $v->cliente_nombre ?: 'Cliente General' }}</td>
                                <td>{{ $v->cajero ?: '—' }}</td>
                                <td><span class="gf-badge gf-badge-neutro">{{ $v->metodo_pago }}</span></td>
                                <td class="text-end" style="color:#B4452F;font-weight:600;">- C$ {{ number_format($v->descuento, 2) }}</td>
                                <td class="text-end">C$ {{ number_format($v->total, 2) }}</td>
                                <td>{{ $v->motivo_descuento ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-2 pt-2">{{ $ventas->links('pagination::bootstrap-5') }}</div>
        @else
            <p class="gf-page-subtitle mb-0">No se dieron descuentos en este periodo</p>
        @endif
    </div>
</div>

@endsection
