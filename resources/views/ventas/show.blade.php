@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="gf-page-title mb-0">Detalle de Venta</h4>
    <a href="{{ route('ventas.ticket', $venta->id_venta) }}" target="_blank" class="gf-btn-primario">
        <i class="bi bi-printer"></i> Imprimir Ticket
    </a>
</div>

<div class="gf-card mb-3">
    <div class="p-3 row">
        <div class="col-md-4 mb-2">
            <div class="gf-page-subtitle">Ticket</div>
            <div class="fw-semibold">{{ $venta->numero_ticket }}</div>
        </div>
        <div class="col-md-4 mb-2">
            <div class="gf-page-subtitle">Fecha</div>
            <div class="fw-semibold">{{ $venta->fecha_venta }}</div>
        </div>
        <div class="col-md-4 mb-2">
            <div class="gf-page-subtitle">Cliente</div>
            <div class="fw-semibold">{{ $venta->cliente_nombre ?? '—' }}</div>
        </div>
        <div class="col-md-4">
            <div class="gf-page-subtitle">DNI</div>
            <div class="fw-semibold">{{ $venta->cliente_dni ?? '—' }}</div>
        </div>
        <div class="col-md-4">
            <div class="gf-page-subtitle">Método de Pago</div>
            <div class="fw-semibold">{{ $venta->metodo_pago }}</div>
        </div>
        <div class="col-md-4">
            <div class="gf-page-subtitle">Total</div>
            <div class="fw-semibold">C$ {{ number_format($venta->total,2) }}</div>
            @if((float) $venta->descuento > 0)
                <small class="text-muted">Incluye descuento de C$ {{ number_format($venta->descuento,2) }}@if($venta->motivo_descuento) ({{ $venta->motivo_descuento }})@endif</small>
            @endif
        </div>
    </div>
</div>

<div class="gf-card">
    <div class="p-3">
        <div class="table-responsive">
            <table class="gf-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio</th>
                        <th>Subtotal</th>
                        <th>Lote</th>
                        <th>Vencimiento</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($detalle as $item)
                    <tr>
                        <td class="fw-semibold">{{ $item->nombre }}@if($item->presentacion) <small class="text-muted">({{ $item->presentacion }})</small>@endif</td>
                        <td>{{ $item->cantidad }}</td>
                        <td>C$ @dinero($item->precio_unitario)</td>
                        <td>C$ {{ number_format($item->subtotal + ($item->descuento ?? 0),2) }}</td>
                        <td>{{ $item->numero_lote ?? '—' }}</td>
                        <td>{{ $item->fecha_vencimiento ?? '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<a href="{{ route('ventas.historial') }}" class="gf-btn-soft gf-btn-apagado mt-3 d-inline-block">
    Volver
</a>

@endsection
