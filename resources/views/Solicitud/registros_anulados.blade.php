<x-header />
<style>
    .celdas {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        color: #656C82;
    }
    #example th:nth-child(1),
    #example td:nth-child(1) {
        position: sticky;
        left: 0;
        z-index: 10 !important;
        background-clip: padding-box;
    }
    #example thead th:nth-child(1) {
        background-color: #212529 !important;
        z-index: 11 !important;
    }
    #example tbody tr:nth-of-type(odd) td:nth-child(1) {
        background-color: #f2f2f2 !important;
    }
    #example tbody tr:nth-of-type(even) td:nth-child(1) {
        background-color: #ffffff !important;
    }
</style>

<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center m-2">
                <div class="d-flex align-items-center">
                    <svg version="1.1" id="Layer_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 512 512" width="24" height="24" xml:space="preserve" fill="#000000"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"><path style="fill:#45F0DF;" d="M256.002,503.671c136.785,0,247.671-110.886,247.671-247.672S392.786,8.329,256.002,8.329 S8.33,119.215,8.33,256.001S119.216,503.671,256.002,503.671z"></path><path style="opacity:0.1;enable-background:new ;" d="M74.962,256.001c0-125.485,93.327-229.158,214.355-245.434 c-10.899-1.466-22.016-2.238-33.316-2.238C119.216,8.329,8.33,119.215,8.33,256.001s110.886,247.672,247.671,247.672 c11.3,0,22.417-0.772,33.316-2.238C168.289,485.159,74.962,381.486,74.962,256.001z"></path><path style="fill:#FFFFFF;" d="M311.525,256.001l65.206-65.206c4.74-4.74,4.74-12.425,0-17.163l-38.36-38.36 c-4.74-4.74-12.425-4.74-17.164,0l-65.206,65.206l-65.206-65.206c-4.74-4.74-12.425-4.74-17.163,0l-38.36,38.36 c-4.74,4.74-4.74,12.425,0,17.163l65.206,65.206l-65.206,65.206c-4.74,4.74-4.74,12.425,0,17.164l38.36,38.36 c4.74,4.74,12.425,4.74,17.163,0l65.206-65.206l65.206,65.206c4.74,4.74,12.425,4.74,17.164,0l38.36-38.36 c4.74-4.74,4.74-12.425,0-17.164L311.525,256.001z"></path><path d="M388.614,182.213c0-5.467-2.129-10.607-5.995-14.471l-38.36-38.36c-3.865-3.865-9.004-5.994-14.471-5.994 s-10.605,2.129-14.471,5.994l-59.316,59.316l-59.316-59.316c-3.865-3.865-9.004-5.994-14.471-5.994 c-5.467,0-10.606,2.129-14.471,5.994l-38.36,38.36c-7.979,7.979-7.979,20.962,0,28.943l59.316,59.316l-59.316,59.316 c-7.979,7.979-7.979,20.962,0,28.943l38.36,38.36c3.865,3.865,9.004,5.993,14.471,5.993c5.467,0,10.606-2.129,14.471-5.993 l59.316-59.316l59.316,59.316c3.865,3.865,9.004,5.993,14.471,5.993s10.605-2.129,14.471-5.993l38.36-38.36 c3.866-3.865,5.995-9.004,5.995-14.471c0-5.467-2.129-10.607-5.995-14.471l-59.315-59.316l59.315-59.315 C386.485,192.818,388.614,187.68,388.614,182.213z M370.84,184.905l-65.204,65.206c-3.253,3.253-3.253,8.527,0,11.778l65.204,65.207 c0.971,0.971,1.115,2.103,1.115,2.692c0,0.589-0.144,1.721-1.115,2.692l-38.36,38.36c-0.971,0.971-2.103,1.115-2.692,1.115 c-0.589,0-1.722-0.144-2.692-1.115l-65.206-65.206c-1.626-1.626-3.758-2.44-5.889-2.44c-2.131,0-4.263,0.813-5.889,2.44 l-65.206,65.206c-0.971,0.971-2.103,1.115-2.692,1.115c-0.59,0-1.722-0.144-2.693-1.115l-38.36-38.36 c-1.484-1.485-1.484-3.9,0-5.385l65.206-65.206c3.253-3.253,3.253-8.527,0-11.778l-65.206-65.206c-1.484-1.485-1.484-3.9,0-5.385 l38.359-38.36c0.971-0.971,2.104-1.115,2.693-1.115s1.722,0.144,2.692,1.115l65.206,65.206c3.253,3.253,8.527,3.253,11.778,0 l65.206-65.206c0.971-0.971,2.103-1.115,2.692-1.115c0.589,0,1.722,0.144,2.692,1.115l38.36,38.36 c0.971,0.971,1.115,2.103,1.115,2.692S371.811,183.934,370.84,184.905z"></path><path d="M423.9,73.756c-3.229,3.276-3.191,8.55,0.086,11.778c46.016,45.349,71.358,105.89,71.358,170.466 c0,63.931-24.896,124.035-70.102,169.241s-105.31,70.102-169.241,70.102c-35.385,0-69.471-7.555-101.311-22.455 c-4.166-1.95-9.124-0.153-11.074,4.013c-1.95,4.166-0.153,9.124,4.013,11.074C181.695,503.917,218.156,512,255.999,512 c68.381,0,132.668-26.629,181.019-74.982c48.352-48.352,74.98-112.64,74.98-181.019c0-69.072-27.106-133.825-76.323-182.331 C432.401,70.44,427.128,70.478,423.9,73.756z"></path><path d="M116.34,470.563c1.405,0.916,2.982,1.354,4.542,1.354c2.72,0,5.387-1.332,6.984-3.78c2.513-3.852,1.427-9.013-2.426-11.526 c-68.115-44.424-108.78-119.419-108.78-200.611c0-63.931,24.896-124.035,70.102-169.24c45.206-45.206,105.31-70.102,169.241-70.102 c52.234,0,101.864,16.528,143.525,47.796c3.679,2.761,8.9,2.017,11.66-1.662c2.761-3.679,2.017-8.9-1.662-11.661 C364.958,17.681,311.87,0,256.002,0c-68.38,0-132.668,26.629-181.019,74.98C26.63,123.333,0.001,187.62,0.001,255.999 C0.001,342.841,43.493,423.051,116.34,470.563z"></path></g></svg>
                    <h4 class="card-title" style="margin-left: 10px;">REGISTROS ANULADOS</h4>
                </div>

                <form method="GET" action="{{ route('solicitud.anulados') }}" class="d-flex align-items-center">
                    <select name="year" class="form-select me-2" style="width: 100px; font-size: 12px;">
                        @foreach ($years as $y)
                            <option value="{{ $y }}" {{ (int) $year === (int) $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                    <select name="month" class="form-select me-2" style="width: 130px; font-size: 12px;">
                        @foreach ($mesesNombre as $m => $nombreMes)
                            <option value="{{ $m }}" {{ (int) $month === (int) $m ? 'selected' : '' }}>{{ $nombreMes }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm" style="background-color: #45F0DF; color: #000; font-weight: bold;">FILTRAR</button>
                </form>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table id="example" class="table table-striped mb-0">
                        <thead class="table-dark" style="font-size: 11px;">
                            <tr>
                                <th class="celdas" style="color: #CAF4FF;border: 1px solid #0c213a;">MANIFIESTO</th>
                                <th class="celdas" style="color: #CAF4FF;border: 1px solid #0c213a;">FECHA CARGUE</th>
                                <th class="celdas" style="color: #CAF4FF;border: 1px solid #0c213a;">FACTURA</th>
                                <th class="celdas" style="color: #CAF4FF;border: 1px solid #0c213a;">CONDICION DE PAGO</th>
                                <th class="celdas" style="color: #CAF4FF;border: 1px solid #0c213a;">ESTADO</th>
                                <th class="celdas" style="color: #CAF4FF;border: 1px solid #0c213a;">NOTAS</th>
                                <th class="celdas" style="color: #CAF4FF;border: 1px solid #0c213a;">CLIENTE</th>
                                <th class="celdas" style="color: #CAF4FF;border: 1px solid #0c213a;">ORIGEN</th>
                                <th class="celdas" style="color: #CAF4FF;border: 1px solid #0c213a;">DESTINO</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">PLACA</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">CONDUCTOR</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">PAGAR ANTICIPO A</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">CEDULA ANTICIPO</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">PAGAR SALDO A</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">CEDULA SALDO</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">PAGAR CONTADO A</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">CEDULA CONTADO</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">FACT ELECTRONICA</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">TIPO VEHICULO</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">PAGO COMPLETO</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">TIPO LEGALIZACION</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">CENTRO DE COSTO</th>
                                <th class="celdas" style="color: #FFDB00;border: 1px solid #0c213a;">COSTO</th>
                                <th class="celdas" style="color: #FFDB00;border: 1px solid #0c213a;">VALOR ANTICIPO</th>
                                <th class="celdas" style="color: #FFDB00;border: 1px solid #0c213a;">EXTRA</th>
                                <th class="celdas" style="color: #FFDB00;border: 1px solid #0c213a;">VALOR A PAGAR</th>
                                <th class="celdas" style="color: #FFDB00;border: 1px solid #0c213a;">RETEFUENTE</th>
                                <th class="celdas" style="color: #FFDB00;border: 1px solid #0c213a;">RETEICA</th>
                                <th class="celdas" style="color: #FFDB00;border: 1px solid #0c213a;">FOPAT</th>
                                <th class="celdas" style="color: #FFDB00;border: 1px solid #0c213a;">SEGURO</th>
                                <th class="celdas" style="color: #FFDB00;border: 1px solid #0c213a;">VALOR SALDO</th>
                                <th class="celdas" style="color: #FFDB00;border: 1px solid #0c213a;">OTROS</th>
                                <th class="celdas" style="color: #00FF9C;border: 1px solid #0c213a;">NOVEDADES</th>
                                <th class="celdas" style="color: #00FF9C;border: 1px solid #0c213a;">DETALLE</th>
                                <th class="celdas" style="color: #FFDB00;border: 1px solid #0c213a;">SALDO TOTAL</th>
                                <th class="celdas" style="color: #F3F8FF;border: 1px solid #0c213a;">ESTADO ANTICIPO</th>
                                <th class="celdas" style="color: #F3F8FF;border: 1px solid #0c213a;">ESTADO SALDO</th>
                                <th class="celdas" style="color: #F3F8FF;border: 1px solid #0c213a;">RECIBIDO CUMPLIDO</th>
                                <th class="celdas" style="color: #F3F8FF;border: 1px solid #0c213a;">TIPO PAGO</th>
                                <th class="celdas" style="color: #F3F8FF;border: 1px solid #0c213a;">FECHA ENVIO CUMPLIDO</th>
                                <th class="celdas" style="color: #F3F8FF;border: 1px solid #0c213a;">FECHA TENTATIVA</th>
                                <th class="celdas" style="color: #F3F8FF;border: 1px solid #0c213a;">NOTAS DEDUCCIONES</th>
                                <th class="celdas" style="color: #45f0df;border: 1px solid #0c213a;">NOTA ANULACION</th>
                                <th class="celdas" style="color: #45f0df;border: 1px solid #0c213a;">FECHA ANULACION</th>
                                <th class="celdas" style="color: #45f0df;border: 1px solid #0c213a;">USUARIO ANULACION</th>
                            </tr>
                        </thead>
                        <tbody style="font-size: 12px;font-family: Titillium Web;">
                            @foreach ($diarias as $diario)
                                <tr style="text-align: center;">
                                    <td class="celdas fw-bold"
                                        style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;color: #021526;">
                                        {{ $diario->razon }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->fecha_cargue }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->factura }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">
                                        @php
                                            $estadoClase = '';
                                            switch ($diario->paytype) {
                                                case 'AM. ANTICIPAR': $estadoClase = 'badge badge-outline-info'; break;
                                                case 'PM. ANTICIPAR': $estadoClase = 'badge badge-outline-primary'; break;
                                                case 'ANTICIPO NOCHE': $estadoClase = 'badge badge-outline-dark'; break;
                                                case 'CONTADO': $estadoClase = 'badge badge-outline-success'; break;
                                                case 'CONTADO AM.': $estadoClase = 'badge badge-outline-success'; break;
                                                case 'CONTADO PM.': $estadoClase = 'badge badge-outline-success'; break;
                                                default: $estadoClase = 'badge badge-outline-light';
                                            }
                                        @endphp
                                        <span class="{{ $estadoClase }}">{{ $diario->paytype }}</span>
                                    </td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">
                                        <span class="badge" style="background-color: #45F0DF; color: #000; font-weight:600;">ANULADO</span>
                                    </td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->antnote }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->cliente }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ strToUpper($diario->origen) }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ strToUpper($diario->destino) }}</td>
                                    <td class="celdas fw-bold" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;color: #021526;">
                                        @if ($diario->placa)
                                            <span style="border: 2px solid #e9af00; padding: 2px 6px; display: inline-block;">{{ $diario->placa }}</span>
                                        @else
                                            {{ $diario->placa }}
                                        @endif
                                    </td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ strToUpper($diario->conductor) }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->pagant }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->cpagant }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->pagsal }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->cpagsal }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->pagcon }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->cpagcon }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->facele }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->tipo_vehiculo }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">
                                        @php
                                            $estadoClase = '';
                                            if ($diario->pago_completo == 'SI') { $estadoClase = 'badge bg-info'; }
                                            if ($diario->pago_completo == 'NO') { $estadoClase = 'badge bg-danger'; }
                                        @endphp
                                        <span class="{{ $estadoClase }}">{{ $diario->pago_completo }}</span>
                                    </td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->tipo_legalizacion }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->centro_costo }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ number_format($diario->costo, 0, ',', '.') }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ number_format($diario->anticipo, 0, ',', '.') }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ number_format($diario->costo_tiposerv, 0, ',', '.') }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ number_format($diario->valor_a_pagar, 0, ',', '.') }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ number_format($diario->retefuente, 0, ',', '.') }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ number_format($diario->reteica, 0, ',', '.') }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ number_format($diario->fopat, 0, ',', '.') }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ number_format($diario->seguro, 0, ',', '.') }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ number_format($diario->valor_saldo, 0, ',', '.') }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ number_format($diario->deducciones, 0, ',', '.') }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ number_format($diario->total_novedades, 0, ',', '.') }}</td>
                                    <td class="celdas text-center" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">
                                        <button type="button" class="btn btn-sm btn-detalle-novedad"
                                            style="background-color: #00FF9C; color: #000; font-size: 14px; width: 30px; height: 30px; padding: 0;"
                                            data-manifiesto="{{ $diario->razon }}">
                                            👁
                                        </button>
                                    </td>
                                    <td class="celdas fw-bold" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ number_format($diario->saldo_total, 0, ',', '.') }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">
                                        @php
                                            $estadoClase = '';
                                            if ($diario->estado_anticipo == 'CONFIRMADO') { $estadoClase = 'badge bg-success'; }
                                            if ($diario->estado_anticipo == 'PENDIENTE POR APLICAR') { $estadoClase = 'badge bg-warning'; }
                                        @endphp
                                        <span class="{{ $estadoClase }}" style="font-weight:600;">{{ $diario->estado_anticipo }}</span>
                                    </td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">
                                        <span class="badge {{ $diario->pagado ? 'bg-info' : 'bg-orange' }}" style="font-weight:600;">
                                            {{ $diario->pagado ? 'PAGADO' : 'PENDIENTE POR PAGAR' }}
                                        </span>
                                    </td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->recibido_cumplido }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">
                                        @php
                                            $estadoClase = '';
                                            if ($diario->tipo_pago == 'CUENTA DE COBRO') { $estadoClase = 'badge bg-secondary'; }
                                            if ($diario->tipo_pago == 'FACTURA') { $estadoClase = 'badge bg-dark'; }
                                        @endphp
                                        <span class="{{ $estadoClase }}">{{ $diario->tipo_pago }}</span>
                                    </td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->fenv_cumplido }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $diario->fecha_tentativa }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ strtoupper($diario->notasded) }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;color: #021526;font-weight:600;">{{ $diario->anulnote }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;color: #021526;font-weight:600;">
                                        {{ $diario->anuldate ? \Carbon\Carbon::parse($diario->anuldate)->format('d/m/Y H:i') : '' }}
                                    </td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;color: #021526;font-weight:600;">{{ $diario->anuluser }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalDetalleNovedad" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title" style="color: white;">Detalle novedades - <span id="detalleManifiesto" style="color: #00FF9C; font-weight: bold;"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-striped table-sm mb-0">
                        <thead class="table-dark" style="font-size: 11px;">
                            <tr>
                                <th style="color: #00FF9C;">MANIFIESTO</th>
                                <th style="color: #00FF9C;">TIPO</th>
                                <th style="color: #00FF9C;">CLASE</th>
                                <th style="color: #00FF9C;">VALOR</th>
                                <th style="color: #00FF9C;">NOTA</th>
                                <th style="color: #00FF9C;">SOPORTE</th>
                                <th style="color: #00FF9C;">USUARIO</th>
                                <th style="color: #00FF9C;">FECHA</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyDetalleNovedad" style="font-size: 11px;">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('.btn-detalle-novedad').click(function() {
            var manifiesto = $(this).data('manifiesto');
            $('#detalleManifiesto').text(manifiesto);
            $('#tbodyDetalleNovedad').html('<tr><td colspan="8" class="text-center">Cargando...</td></tr>');
            abrirModalSeguro('modalDetalleNovedad');

            $.get('/solicitud/novedad/detalle/' + encodeURIComponent(manifiesto), function(data) {
                var html = '';
                if (data.length === 0) {
                    html = '<tr><td colspan="8" class="text-center">Sin novedades</td></tr>';
                } else {
                    data.forEach(function(n) {
                        var soporteHtml = n.soporte
                            ? '<a href="#" class="ver-soporte" data-soporte="' + n.soporte + '" data-tipo="' + n.soporte_tipo + '" title="Ver soporte">📄</a>'
                            : '';
                        var manifiestoMostrar = n.es_traslado
                            ? (n.manifiesto_origen + ' → ' + n.manifiesto)
                            : (n.manifiesto || '');
                        html += '<tr>' +
                            '<td>' + manifiestoMostrar + '</td>' +
                            '<td>' + n.tipo_novedad + '</td>' +
                            '<td>' + (n.clase_novedad || '') + '</td>' +
                            '<td style="text-align: right;">' + parseInt(n.valor).toLocaleString('es-CO') + '</td>' +
                            '<td>' + (n.nota || '') + '</td>' +
                            '<td class="text-center">' + soporteHtml + '</td>' +
                            '<td>' + n.update_user + '</td>' +
                            '<td>' + n.created_at + '</td>' +
                            '</tr>';
                    });
                }
                $('#tbodyDetalleNovedad').html(html);

                $('.ver-soporte').click(function(e) {
                    e.preventDefault();
                    var base64 = $(this).data('soporte');
                    var tipo = $(this).data('tipo');
                    var win = window.open('', '_blank');
                    if (tipo === 'application/pdf') {
                        win.document.write('<iframe src="data:application/pdf;base64,' + base64 + '" width="100%" height="100%" frameborder="0"></iframe>');
                    } else {
                        win.document.write('<img src="data:' + tipo + ';base64,' + base64 + '" style="max-width:100%; height:auto;">');
                    }
                });
            }).fail(function() {
                $('#tbodyDetalleNovedad').html('<tr><td colspan="8" class="text-center text-danger">Error al cargar</td></tr>');
            });
        });
    });
</script>

<x-footer />
