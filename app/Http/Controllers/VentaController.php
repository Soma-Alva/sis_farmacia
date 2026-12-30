<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Producto;
use App\Models\Lote;


class VentaController extends Controller
{
    // Mostrar POS
    public function index()
    {

        $caja = DB::table('caja')
        ->where('estado', 'ABIERTA')
        ->first();

        if (!$caja) {
            return redirect()
                ->route('caja.index')
                ->with('error', 'Debe abrir una caja antes de realizar ventas.');
        }

        $productos = Producto::with('presentaciones')->where('activo', 1)->get();

        // Para cada producto, adjuntamos el lote que se consumiría primero
        // bajo FEFO (el que vence más pronto), solo como vista previa en
        // el carrito. El consumo real se decide igual, en procesar().
        $proximosLotes = Lote::where('estado', 'ACTIVO')
            ->where('cantidad_actual', '>', 0)
            ->where(function ($q) {
                $q->whereNull('fecha_vencimiento')
                  ->orWhereDate('fecha_vencimiento', '>=', now()->toDateString());
            })
            ->orderByRaw('fecha_vencimiento IS NULL, fecha_vencimiento ASC')
            ->get()
            ->groupBy('id_producto');

        $productos->each(function ($producto) use ($proximosLotes) {
            $lote = optional($proximosLotes->get($producto->id_producto))->first();
            $producto->proximo_lote = $lote->numero_lote ?? null;
            $producto->proximo_vencimiento = $lote && $lote->fecha_vencimiento
                ? $lote->fecha_vencimiento->format('d/m/Y')
                : null;
        });

        // Código único de ESTA pantalla de venta: el servidor solo lo acepta
        // una vez, así una venta no se puede registrar dos veces.
        $tokenEnvio = (string) \Illuminate\Support\Str::uuid();

        return view('ventas.index', compact('productos', 'caja', 'tokenEnvio'));
    }

    public function historial(Request $request)
    {
        $query = DB::table('ventas');

        // Buscar por ticket
        if ($request->filled('ticket')) {
            $query->where('numero_ticket', 'like', '%' . $request->ticket . '%');
        }

        // Buscar por cliente
        if ($request->filled('cliente')) {
            $query->where('cliente_nombre', 'like', '%' . $request->cliente . '%');
        }

        // Buscar por fecha
        if ($request->filled('fecha')) {
            $query->whereDate('fecha_venta', $request->fecha);
        }

        $ventas = $query
            ->orderBy('fecha_venta', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('ventas.historial', compact('ventas'));
    }

    public function show($id)
    {
        $venta = DB::table('ventas')
        ->where('id_venta', $id)
        ->first();

        $detalle = DB::table('detalle_ventas')
        ->join(
            'productos',
            'detalle_ventas.id_producto',
            '=',
            'productos.id_producto'
        )
        ->leftJoin(
            'lotes',
            'detalle_ventas.id_lote',
            '=',
            'lotes.id_lote'
        )
        ->where('detalle_ventas.id_venta', $id)
        ->select(
            'productos.nombre',
            'detalle_ventas.cantidad',
            'detalle_ventas.precio_unitario',
            'detalle_ventas.subtotal',
            'detalle_ventas.descuento',
            'detalle_ventas.presentacion',
            'lotes.numero_lote',
            'lotes.fecha_vencimiento'
        )
        ->get();

        return view('ventas.show', compact(
            'venta',
            'detalle'
        ));
    }

    /**
     * Ticket imprimible de una venta, pensado para la impresora
     * térmica (rollo angosto, sin el layout normal de la app). Reutiliza
     * la misma consulta que show(), solo que aquí sí mandamos el código
     * de barras para que aparezca en el detalle del ticket.
     */
    public function ticket($id)
    {
        $venta = DB::table('ventas')
            ->leftJoin('usuarios', 'ventas.id_usuario', '=', 'usuarios.id_usuario')
            ->where('ventas.id_venta', $id)
            ->select('ventas.*', 'usuarios.nombre_completo as cajero')
            ->first();

        if (!$venta) {
            abort(404);
        }

        $detalle = DB::table('detalle_ventas')
            ->join(
                'productos',
                'detalle_ventas.id_producto',
                '=',
                'productos.id_producto'
            )
            ->where('detalle_ventas.id_venta', $id)
            ->select(
                'productos.nombre',
                'productos.codigo_barra',
                'detalle_ventas.cantidad',
                'detalle_ventas.precio_unitario',
                'detalle_ventas.subtotal',
                'detalle_ventas.presentacion'
            )
            ->get();

        return view('ventas.ticket', compact('venta', 'detalle'));
    }

    public function anular($id)
    {
        DB::beginTransaction();

        try {

            $venta = DB::table('ventas')->where('id_venta', $id)->first();

            if (!$venta) {
                throw new \Exception('Venta no encontrada.');
            }

            if ($venta->estado === 'ANULADA') {
                throw new \Exception('Esta venta ya fue anulada anteriormente.');
            }

            $detalle = DB::table('detalle_ventas')
                ->where('id_venta', $id)
                ->get();

            foreach ($detalle as $item) {

                // Devolver la cantidad al lote específico del que salió.
                // Ventas anteriores a la migración de lotes no tienen
                // id_lote (quedó NULL); en ese caso solo se restaura
                // el stock general del producto, como funcionaba antes.
                if ($item->id_lote) {

                    $lote = Lote::where('id_lote', $item->id_lote)
                        ->lockForUpdate()
                        ->first();

                    if ($lote) {
                        $lote->cantidad_actual += $item->cantidad;
                        if ($lote->estado === 'AGOTADO' && $lote->cantidad_actual > 0) {
                            $lote->estado = 'ACTIVO';
                        }
                        $lote->save();
                    }
                }

                DB::table('productos')
                    ->where('id_producto', $item->id_producto)
                    ->increment(
                        'stock_actual',
                        $item->cantidad
                    );

                DB::table('movimientos_inventario')->insert([
                    'id_producto'    => $item->id_producto,
                    'id_lote'        => $item->id_lote,
                    'tipo_movimiento'=> 'ENTRADA',
                    'cantidad'       => $item->cantidad,
                    'descripcion'    => 'Devolución por anulación de venta ' . $venta->numero_ticket,
                    'motivo'         => 'Anulación de venta',
                    'id_usuario'     => auth()->user()->id_usuario,
                    'creado_en'      => now(),
                ]);

            }

            DB::table('ventas')
                ->where('id_venta', $id)
                ->update([
                    'estado' => 'ANULADA'
                ]);

            DB::commit();

            // Obtener el movimiento de caja de esa venta
            $movimiento = DB::table('movimientos_caja')
                ->where('id_venta', $id)
                ->first();

            if ($movimiento) {

                // Restar el monto de la caja
                DB::table('caja')
                    ->where('id_caja', $movimiento->id_caja)
                    ->decrement('saldo_final', $movimiento->monto);

                // Marcar el movimiento como anulado
                DB::table('movimientos_caja')
                    ->where('id_movimiento', $movimiento->id_movimiento)
                    ->update([
                        'descripcion' => 'VENTA ANULADA',
                        'monto' => 0
                    ]);
            }
            return redirect()
                ->route('ventas.historial')
                ->with(
                    'success',
                    'Venta anulada correctamente.'
                );

        } catch (\Exception $e) {

            DB::rollBack();

            return back()->with(
                'error',
                'No fue posible anular la venta: ' . $e->getMessage()
            );

        }
    }


    /**
     * Descuenta `$cantidadRequerida` unidades del producto `$idProducto`
     * usando FEFO (First Expired, First Out): toma primero del lote
     * activo que vence más pronto, y si no alcanza, sigue con el
     * siguiente lote hasta completar la cantidad pedida.
     *
     * Bloquea las filas de `lotes` involucradas (lockForUpdate) dentro
     * de la transacción de la venta, así que si dos cajas venden el
     * mismo producto al mismo tiempo, la segunda espera a que la
     * primera termine en vez de vender stock que ya no existe.
     *
     * Devuelve un array de consumos: [['id_lote' => x, 'cantidad' => y], ...]
     * (puede ser más de un lote si uno solo no alcanza).
     *
     * @throws \Exception si no hay stock suficiente en ningún lote.
     */
    private function consumirLotesFefo(int $idProducto, int $cantidadRequerida): array
    {
        $lotes = Lote::disponiblesFefo($idProducto)
            ->lockForUpdate()
            ->get();

        $totalDisponible = $lotes->sum('cantidad_actual');

        if ($totalDisponible < $cantidadRequerida) {

            $nombreProducto = Producto::where('id_producto', $idProducto)
                ->value('nombre') ?? "producto #{$idProducto}";

            throw new \Exception(
                "Stock insuficiente para {$nombreProducto}. " .
                "Disponible: {$totalDisponible}, solicitado: {$cantidadRequerida}."
            );
        }

        $restante = $cantidadRequerida;
        $consumos = [];

        foreach ($lotes as $lote) {

            if ($restante <= 0) {
                break;
            }

            $tomar = min($lote->cantidad_actual, $restante);

            if ($tomar <= 0) {
                continue;
            }

            $lote->cantidad_actual -= $tomar;

            if ($lote->cantidad_actual <= 0) {
                $lote->cantidad_actual = 0;
                $lote->estado = 'AGOTADO';
            }

            $lote->save();

            $consumos[] = [
                'id_lote'  => $lote->id_lote,
                'cantidad' => $tomar,
            ];

            $restante -= $tomar;
        }

        return $consumos;
    }


    /**
     * Calcula la venta COMPLETA en el servidor a partir de la base de
     * datos: precios, subtotal, descuento y total. Lo que mande el
     * navegador (precios, total) nunca se usa para cobrar, solo se
     * compara al final para detectar que la pantalla estaba desactualizada.
     *
     * Todo se trabaja en CENTAVOS enteros para que no haya errores de
     * redondeo: la suma de las filas siempre es exactamente el total.
     *
     * @throws \Exception con un mensaje claro si algo no es válido.
     */
    private function calcularVenta(array $productos, $descuentoSolicitado): array
    {
        if (empty($productos)) {
            throw new \Exception('Debe agregar al menos un producto.');
        }

        $lineas = [];
        $brutoCentavos = 0;

        foreach ($productos as $item) {
            $cantidad = (int) ($item['cantidad'] ?? 0);

            if ($cantidad < 1) {
                throw new \Exception('La cantidad de cada producto debe ser al menos 1.');
            }

            $producto = DB::table('productos')
                ->where('id_producto', $item['id'] ?? 0)
                ->where('activo', 1)
                ->first();

            if (!$producto) {
                throw new \Exception('Uno de los productos ya no está disponible.');
            }

            $unidadesPorPieza = 1;
            $precioPieza = (float) $producto->precio_venta;
            $nombrePresentacion = null;

            if (!empty($item['id_presentacion'])) {
                $pres = DB::table('producto_presentaciones')
                    ->where('id_presentacion', $item['id_presentacion'])
                    ->where('id_producto', $producto->id_producto)
                    ->where('activo', 1)
                    ->first();

                if (!$pres) {
                    throw new \Exception('La presentación seleccionada ya no está disponible.');
                }

                $unidadesPorPieza = (int) $pres->unidades;
                $precioPieza = (float) $pres->precio_venta;
                $nombrePresentacion = $pres->nombre;
            }

            $lineaCentavos = (int) round($cantidad * $precioPieza * 100);
            $brutoCentavos += $lineaCentavos;

            $lineas[] = [
                'id_producto'        => $producto->id_producto,
                'cantidad_piezas'    => $cantidad,
                'unidades_vendidas'  => $cantidad * $unidadesPorPieza,
                'precio_unidad'      => $precioPieza / $unidadesPorPieza,
                'presentacion'       => $nombrePresentacion,
                'bruto_centavos'     => $lineaCentavos,
                'descuento_centavos' => 0,
            ];
        }

        // ---- Descuento a toda la venta ----
        $descuentoCentavos = 0;

        if ($descuentoSolicitado !== null && $descuentoSolicitado !== '') {

            if (!is_numeric($descuentoSolicitado)) {
                throw new \Exception('El descuento debe ser un número.');
            }

            $descuentoCentavos = (int) round(((float) $descuentoSolicitado) * 100);

            // Máximo 2 decimales (es dinero que se cobra en caja).
            if (abs(((float) $descuentoSolicitado) * 100 - $descuentoCentavos) > 0.0001) {
                throw new \Exception('El descuento no puede tener más de 2 decimales.');
            }

            if ($descuentoCentavos < 0) {
                throw new \Exception('El descuento no puede ser negativo.');
            }

            if ($descuentoCentavos > 0 && $descuentoCentavos >= $brutoCentavos) {
                throw new \Exception(
                    'El descuento debe ser menor al subtotal de la venta (C$ '
                    . number_format($brutoCentavos / 100, 2) . ').'
                );
            }
        }

        // Prorrateo del descuento entre las líneas, en centavos, con el
        // método del mayor resto: la suma de las partes es EXACTAMENTE
        // el descuento.
        if ($descuentoCentavos > 0) {
            $restos = [];
            $asignado = 0;

            foreach ($lineas as $i => $l) {
                $exacto = $descuentoCentavos * $l['bruto_centavos'] / $brutoCentavos;
                $parte = (int) floor($exacto);
                $lineas[$i]['descuento_centavos'] = $parte;
                $asignado += $parte;
                $restos[$i] = $exacto - $parte;
            }

            arsort($restos);
            foreach (array_keys($restos) as $i) {
                if ($asignado >= $descuentoCentavos) break;
                $lineas[$i]['descuento_centavos']++;
                $asignado++;
            }
        }

        return [
            'lineas'    => $lineas,
            'subtotal'  => $brutoCentavos / 100,
            'descuento' => $descuentoCentavos / 100,
            'total'     => ($brutoCentavos - $descuentoCentavos) / 100,
        ];
    }

    /**
     * Reparte un monto (2 decimales) entre las filas de una línea según
     * las unidades de cada una, a 4 decimales. La última fila se lleva
     * el resto, así la suma es EXACTAMENTE el monto de la línea.
     */
    private function repartirPorUnidades(float $monto, array $unidadesPorFila): array
    {
        $totalUnidades = array_sum($unidadesPorFila);
        $partes = [];
        $acumulado = 0.0;
        $ultima = count($unidadesPorFila) - 1;

        foreach ($unidadesPorFila as $k => $u) {
            if ($k === $ultima) {
                $partes[] = round($monto - $acumulado, 4);
            } else {
                $p = round($monto * $u / $totalUnidades, 4);
                $partes[] = $p;
                $acumulado += $p;
            }
        }

        return $partes;
    }

    // Procesar venta
    public function procesar(Request $request)
    {
        // ---- Protección contra envíos duplicados ----
        $token = trim((string) $request->input('token_envio'));

        if ($token === '' || strlen($token) > 64) {
            return back()->with('error',
                'La pantalla de ventas estaba desactualizada. Se recargó: revise el carrito e intente de nuevo.');
        }

        // Si ese envío ya se registró, no se cobra otra vez.
        if ($ya = $this->ventaDeEnvio($token)) {
            return $this->respuestaDuplicada($ya);
        }

        $request->validate([
            'descuento'        => 'nullable|numeric|min:0',
            'motivo_descuento' => 'nullable|string|max:255',
        ]);

        //  Convertir JSON a array
        $productos = json_decode($request->productos, true) ?? [];

        // El servidor calcula TODO (precios desde la base de datos,
        // descuento validado y total). El navegador solo manda qué se
        // vende, en qué cantidad y el descuento pedido.
        try {
            $calculo = $this->calcularVenta($productos, $request->descuento);
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $totalVenta = $calculo['total'];
        $descuentoVenta = $calculo['descuento'];

        // Si la pantalla mostraba otro total (por ejemplo, un precio que
        // se cambió mientras tanto), no se cobra a ciegas.
        if (abs((float) $request->total - $totalVenta) > 0.01) {
            return back()->withInput()->with('error',
                'Los precios o el descuento cambiaron. Revise el carrito (total actual: C$ '
                . number_format($totalVenta, 2) . ') y vuelva a intentarlo.');
        }

        $montoPagado = 0;

        if ($request->metodo_pago == 'EFECTIVO') {

            $montoPagado = (float) $request->monto_pagado;

        } elseif ($request->metodo_pago == 'DOLARES') {

            $tipoCambio = DB::table('caja')
                ->where('estado', 'ABIERTA')
                ->value('tipo_cambio');

            $montoPagado = (float) $request->monto_pagado * $tipoCambio;

        } else {

            // TARJETA y TRANSFERENCIA: se asume que paga exactamente el total
            $montoPagado = $totalVenta;
        }

        if ($montoPagado <= 0) {
            return back()->with('error', 'Debe ingresar un monto válido.');
        }

        // Tolerancia de medio centavo por la conversión de dólares
        if ($montoPagado + 0.005 < $totalVenta) {
            return back()->with('error', 'El monto pagado es insuficiente.');
        }

        DB::beginTransaction();

        try {

            //  Generar ticket
            $ticket = 'TICKET-' . now()->format('YmdHis') . '-' . strtoupper(\Illuminate\Support\Str::random(4));

            //  La caja abierta decide si esta venta lleva IVA y a qué
            //  tasa (en Nicaragua los medicamentos están exentos por
            //  el Art. 114 de la Constitución, así que muchas cajas
            //  de farmacia van a tener esto desmarcado).
            //  lockForUpdate: dos ventas a la vez se atienden una tras otra,
            //  así el saldo de caja nunca se pisa.
            $cajaAbierta = DB::table('caja')
                ->where('estado', 'ABIERTA')
                ->lockForUpdate()
                ->first();

            if ($cajaAbierta && $cajaAbierta->aplica_iva) {
                $factor = 1 + ($cajaAbierta->iva_porcentaje / 100);
                $subtotal = $totalVenta / $factor;
                $igv = $totalVenta - $subtotal;
            } else {
                $subtotal = $totalVenta;
                $igv = 0;
            }

            $cambio = max(0, $montoPagado - $totalVenta);

            //  Insertar venta completa
            $ventaId = DB::table('ventas')->insertGetId([
                'numero_ticket' => $ticket,
                'token_envio' => $token,
                'id_usuario' => auth()->user()->id_usuario,
                'fecha_venta' => now(),

                'subtotal' => $subtotal,
                'igv' => $igv,
                'total' => $totalVenta,
                'descuento' => $descuentoVenta,
                'motivo_descuento' => $descuentoVenta > 0 ? ($request->motivo_descuento ?: null) : null,

                'metodo_pago' => $request->metodo_pago ?? 'EFECTIVO',
                'monto_pagado' => $montoPagado,
                'cambio' => $cambio,

                'cliente_nombre' => $request->cliente_nombre,
                'cliente_dni' => $request->cliente_dni,
                'observaciones' => $request->observaciones,

                'estado' => 'COMPLETADA'
            ]);


            foreach ($calculo['lineas'] as $linea) {

                // Descontar el stock usando FEFO: puede tomar de más
                // de un lote si el primero que vence no alcanza solo.
                $consumos = $this->consumirLotesFefo(
                    (int) $linea['id_producto'],
                    $linea['unidades_vendidas']
                );

                // Lo cobrado y el precio de lista de esta línea, repartidos
                // entre las filas (lotes) para que la suma sea exacta.
                $lista = $linea['bruto_centavos'] / 100;
                $neto = ($linea['bruto_centavos'] - $linea['descuento_centavos']) / 100;
                $unidadesFilas = array_column($consumos, 'cantidad');
                $listaFilas = $this->repartirPorUnidades($lista, $unidadesFilas);
                $netoFilas = $this->repartirPorUnidades($neto, $unidadesFilas);

                foreach ($consumos as $k => $consumo) {

                    DB::table('detalle_ventas')->insert([
                        'id_venta'        => $ventaId,
                        'id_producto'     => $linea['id_producto'],
                        'id_lote'         => $consumo['id_lote'],
                        'cantidad'        => $consumo['cantidad'],
                        'precio_unitario' => round($linea['precio_unidad'], 4),
                        // subtotal = lo realmente cobrado por esta fila
                        'subtotal'        => $netoFilas[$k],
                        'descuento'       => round($listaFilas[$k] - $netoFilas[$k], 4),
                        'presentacion'    => $linea['presentacion'],
                    ]);

                    DB::table('movimientos_inventario')->insert([
                        'id_producto'    => $linea['id_producto'],
                        'id_lote'        => $consumo['id_lote'],
                        'tipo_movimiento'=> 'SALIDA',
                        'cantidad'       => $consumo['cantidad'],
                        'descripcion'    => 'Venta ' . $ticket,
                        'motivo'         => 'Venta',
                        'id_usuario'     => auth()->user()->id_usuario,
                        'creado_en'      => now(),
                    ]);
                }

                //  Sincronizar el caché de stock en productos
                DB::table('productos')
                    ->where('id_producto', $linea['id_producto'])
                    ->decrement('stock_actual', $linea['unidades_vendidas']);
            }

            // Registrar movimiento de caja por la venta (lo realmente
            // cobrado, ya con el descuento)
            // (reutilizamos $cajaAbierta, ya consultada arriba para el IVA)
            $caja = $cajaAbierta;

            if ($caja) {

                $saldoAnterior = $caja->saldo_final;

                $saldoActual = $saldoAnterior + $totalVenta;

                DB::table('movimientos_caja')->insert([

                    'id_caja' => $caja->id_caja,

                    'id_venta' => $ventaId,

                    'id_compra' => null,

                    'tipo_movimiento' => 'INGRESO',

                    'forma_pago' => $request->metodo_pago,

                    'monto' => $totalVenta,

                    'descripcion' => 'Venta ' . $ticket,

                    'motivo' => 'Venta',

                    'saldo_anterior' => $saldoAnterior,

                    'saldo_actual' => $saldoActual,

                    'id_usuario' => auth()->user()->id_usuario,

                    'creado_en' => now()

                ]);

                DB::table('caja')
                    ->where('id_caja', $caja->id_caja)
                    ->update([

                        'saldo_final' => $saldoActual

                    ]);
            }

            //  Auditoría
            DB::table('auditoria')->insert([
                'id_usuario' => auth()->user()->id_usuario,
                'tabla_afectada' => 'ventas',
                'accion' => 'INSERT',
                'registro_id' => $ventaId,
                'datos_nuevos' => json_encode([
                    'subtotal' => $calculo['subtotal'],
                    'descuento' => $descuentoVenta,
                    'total' => $totalVenta,
                ]),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent()
            ]);

            DB::commit();

            // Se queda en el mismo POS (no navega a otra pantalla) para
            // no interrumpir la fila de clientes; solo le avisamos cuál
            // fue el id de la venta que acaba de completar, para que la
            // vista pueda ofrecer "Imprimir ticket" de esa venta.
            return redirect()->route('ventas.index')
                ->with('success', 'Venta realizada correctamente')
                ->with('venta_completada', $ventaId);

        } catch (\Illuminate\Database\QueryException $e) {

            DB::rollback();

            // Otro envío igual ganó la carrera: el índice único del
            // código lo rechazó. Se responde con la venta ya registrada.
            if ($ya = $this->ventaDeEnvio($token)) {
                return $this->respuestaDuplicada($ya);
            }

            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            DB::rollback();

            return back()->with('error', $e->getMessage());

        }
    }

    private function ventaDeEnvio(string $token)
    {
        return DB::table('ventas')->where('token_envio', $token)->first();
    }

    private function respuestaDuplicada($venta)
    {
        return redirect()->route('ventas.index')
            ->with('success', 'Esta venta ya estaba registrada (' . $venta->numero_ticket . '). No se cobró dos veces.')
            ->with('venta_completada', $venta->id_venta);
    }
}
