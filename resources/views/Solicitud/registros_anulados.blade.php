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
                    <svg version="1.1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24">
                        <path style="fill:#00B894;" d="M6 2h9l5 5v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z"></path>
                        <path style="fill:#DFF9F3;" d="M14 2v5h5z"></path>
                        <rect x="8" y="12" width="8" height="1.5" style="fill:#FFFFFF;"></rect>
                        <rect x="8" y="15" width="8" height="1.5" style="fill:#FFFFFF;"></rect>
                        <rect x="8" y="18" width="5" height="1.5" style="fill:#FFFFFF;"></rect>
                    </svg>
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
                    <button type="submit" class="btn btn-sm" style="background-color: #00FF9C; color: #000; font-weight: bold;">FILTRAR</button>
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
                                        <span class="badge bg-danger" style="font-weight:600;">ANULADO</span>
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
