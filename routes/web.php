<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Middleware\SessionTimeout;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VentaController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\ReporteController;

Route::resource('productos', ProductoController::class)
    ->middleware(['auth']);


Route::middleware(['auth', SessionTimeout::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

Route::get('/', [AuthController::class, 'showLogin'])->name('login');

Route::post('/login', [AuthController::class, 'login'])->name('login.post');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


    Route::middleware(['auth', 'role:ADMINISTRADOR'])->group(function () {
    Route::get('/admin', function () {
        return "Panel Admin";
    });
});

});

Route::resource('clientes', ClienteController::class);

Route::resource('usuarios', UsuarioController::class);
    Route::get(
    '/usuarios/{id}/password',
    [UsuarioController::class, 'passwordForm']
    )->name('usuarios.password');

    Route::put(
        '/usuarios/{id}/password',
        [UsuarioController::class, 'updatePassword']
    )->name('usuarios.password.update');

Route::resource('productos', ProductoController::class);

Route::get('/ventas', [VentaController::class, 'index'])
    ->name('ventas.index')
    ->middleware('auth');

Route::post('/ventas', [VentaController::class, 'procesar'])
    ->name('ventas.procesar')
    ->middleware('auth');

Route::get('/ventas/historial', [VentaController::class, 'historial'])
    ->name('ventas.historial')
    ->middleware('auth');

Route::get('/ventas/{id}/ticket', [VentaController::class, 'ticket'])
    ->name('ventas.ticket')
    ->middleware('auth');

Route::get('/ventas/{id}', [VentaController::class, 'show'])
    ->name('ventas.show')
    ->middleware('auth');

Route::put('/ventas/{id}/anular', [VentaController::class, 'anular'])
    ->name('ventas.anular')
    ->middleware('auth');

Route::middleware('auth')->group(function () {

    Route::get('/caja', [CajaController::class,'index'])
        ->name('caja.index');

    Route::post('/caja/abrir', [CajaController::class,'abrir'])
        ->name('caja.abrir');

    Route::put('/caja/tipo-cambio', [CajaController::class,'actualizarTipoCambio'])
        ->name('caja.tipoCambio.actualizar');

});

//Route::get('/compras', [CompraController::class, 'index']);
Route::resource('compras', CompraController::class);
Route::post('/compras/{id}/aprobar', [CompraController::class, 'aprobar'])->name('compras.aprobar');

Route::get('/lotes', [LoteController::class, 'index'])->name('lotes.index');
Route::get('/lotes/{id}', [LoteController::class, 'show'])->name('lotes.show');
Route::post('/lotes/{id}/dar-de-baja', [LoteController::class, 'darDeBaja'])->name('lotes.darDeBaja');

Route::resource('proveedores', ProveedorController::class)
    ->parameters(['proveedores' => 'proveedor'])
    ->except('show')
    ->middleware('auth');

Route::resource('categorias', CategoriaController::class)
    ->parameters(['categorias' => 'categoria'])
    ->except('show')
    ->middleware('auth');

//Caja
    Route::get('/caja/ingreso', [CajaController::class,'ingreso'])
        ->name('caja.ingreso');

        Route::post('/caja/ingreso', [CajaController::class,'guardarIngreso'])
            ->name('caja.ingreso.guardar');

    Route::get('/caja/egreso', [CajaController::class, 'egreso'])
        ->name('caja.egreso');

        Route::post('/caja/egreso', [CajaController::class, 'guardarEgreso'])
            ->name('caja.egreso.guardar');

    Route::get('/caja/movimientos', [CajaController::class, 'movimientos'])
        ->name('caja.movimientos');
        Route::get('/caja/arqueo', [CajaController::class,'arqueo'])
    ->name('caja.arqueo');

    Route::post('/caja/arqueo', [CajaController::class,'guardarArqueo'])
        ->name('caja.arqueo.guardar');

    Route::get('/caja/conciliacion', [CajaController::class, 'conciliacion'])
        ->name('caja.conciliacion');

    Route::post('/caja/conciliacion', [CajaController::class, 'guardarConciliacion'])
        ->name('caja.conciliacion.guardar');

    Route::post('/caja/cerrar', [CajaController::class, 'cerrarCaja'])
        ->name('caja.cerrar');

    Route::middleware('auth')->group(function () {
        Route::get('/backups', [BackupController::class, 'index'])
            ->name('backups.index');

        Route::post('/backups/create', [BackupController::class, 'create'])
            ->name('backups.create');

        Route::post('/backups/restore', [BackupController::class, 'restore'])
            ->name('backups.restore');

        Route::get('/backups/download/{file}', [BackupController::class, 'download'])
            ->name('backups.download');
    });

// Reportes (solo administrador: incluyen costos y utilidades)
Route::middleware(['auth', 'role:ADMINISTRADOR'])->prefix('reportes')->group(function () {
    Route::get('/', [ReporteController::class, 'index'])->name('reportes.index');

    Route::get('/ingresos-egresos', [ReporteController::class, 'ingresosEgresos'])->name('reportes.ingresos-egresos');
    Route::get('/ingresos-egresos/excel', [ReporteController::class, 'ingresosEgresosExcel'])->name('reportes.ingresos-egresos.excel');

    Route::get('/balance', [ReporteController::class, 'balance'])->name('reportes.balance');
    Route::get('/balance/excel', [ReporteController::class, 'balanceExcel'])->name('reportes.balance.excel');

    Route::get('/ventas', [ReporteController::class, 'ventas'])->name('reportes.ventas');
    Route::get('/ventas/excel', [ReporteController::class, 'ventasExcel'])->name('reportes.ventas.excel');

    Route::get('/acumulado', [ReporteController::class, 'acumulado'])->name('reportes.acumulado');

    Route::get('/descuentos', [ReporteController::class, 'descuentos'])->name('reportes.descuentos');
    Route::get('/descuentos/excel', [ReporteController::class, 'descuentosExcel'])->name('reportes.descuentos.excel');

    Route::get('/cierres', [ReporteController::class, 'cierres'])->name('reportes.cierres');
    Route::get('/cierres/excel', [ReporteController::class, 'cierresExcel'])->name('reportes.cierres.excel');
    Route::get('/cierres/{id}', [ReporteController::class, 'cierreDetalle'])->whereNumber('id')->name('reportes.cierres.show');
    Route::get('/cierres/{id}/excel', [ReporteController::class, 'cierreDetalleExcel'])->whereNumber('id')->name('reportes.cierres.show.excel');

    Route::get('/kardex', [ReporteController::class, 'kardex'])->name('reportes.kardex');
    Route::get('/kardex/excel', [ReporteController::class, 'kardexExcel'])->name('reportes.kardex.excel');

    Route::get('/lotes', [ReporteController::class, 'lotes'])->name('reportes.lotes');
    Route::get('/lotes/excel', [ReporteController::class, 'lotesExcel'])->name('reportes.lotes.excel');
});
