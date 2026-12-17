<x-header />
<style>
    .celdas {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        color: #656C82;
    }
    .btn-icono-tabla {
        background-color: transparent;
        border: none;
        padding: 0 2px;
        font-size: 16px;
        cursor: pointer;
        text-decoration: none;
    }
</style>

<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center m-2">
                <div class="d-flex">
                    <svg version="1.1" id="Layer_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 512 512" width="24" height="24" xml:space="preserve" fill="#000000"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"><path style="fill:#ECF0F1;" d="M460.889,422.957H28.661c-9.681,0-17.53-7.849-17.53-17.53V110.28 c0-11.729,9.508-21.237,21.237-21.237h386.048c11.729,0,21.237,9.508,21.237,21.237V401.72 C439.652,413.451,449.158,422.957,460.889,422.957z"></path><path style="fill:#E0E0E0;" d="M500.87,143.672V401.72c0,11.732-9.505,21.237-21.237,21.237h-18.744 c-11.731,0-21.237-9.505-21.237-21.237V122.435h39.981C491.364,122.435,500.87,131.94,500.87,143.672z"></path><rect x="133.61" y="137.461" style="fill:#2196F3;" width="189.217" height="47.861"></rect><rect x="71.001" y="274.643" style="fill:#fe252d;" width="99.851" height="99.617"></rect><g><path style="fill:#231F20;" d="M479.633,111.304h-28.85v-1.024c0-17.848-14.52-32.367-32.367-32.367H32.367 C14.52,77.913,0,92.433,0,110.28v295.146c0,15.804,12.857,28.661,28.661,28.661h450.972c17.848,0,32.367-14.52,32.367-32.367 V143.672C512,125.824,497.48,111.304,479.633,111.304z M28.661,411.826c-3.528,0-6.4-2.872-6.4-6.4V110.28 c0-5.573,4.533-10.106,10.106-10.106h386.048c5.573,0,10.106,4.533,10.106,10.106V401.72c0,3.527,0.568,6.925,1.615,10.106 L28.661,411.826L28.661,411.826z M489.739,401.72c0,5.573-4.533,10.106-10.106,10.106h-18.744c-5.573,0-10.106-4.533-10.106-10.106 V133.565h28.85c5.573,0,10.106,4.533,10.106,10.106L489.739,401.72L489.739,401.72z"></path><path style="fill:#231F20;" d="M385.436,218.713H71.001c-6.147,0-11.13,4.983-11.13,11.13c0,6.147,4.983,11.13,11.13,11.13h314.435 c6.147,0,11.13-4.983,11.13-11.13C396.566,223.696,391.583,218.713,385.436,218.713z"></path><path style="fill:#231F20;" d="M133.61,196.452h189.217c6.147,0,11.13-4.983,11.13-11.13v-47.861c0-6.147-4.983-11.13-11.13-11.13 H133.61c-6.147,0-11.13,4.983-11.13,11.13v47.861C122.479,191.469,127.462,196.452,133.61,196.452z M144.74,148.591h166.956v25.6 H144.74L144.74,148.591L144.74,148.591z"></path><path style="fill:#231F20;" d="M170.852,263.513H71.001c-6.147,0-11.13,4.983-11.13,11.13v99.617c0,6.147,4.983,11.13,11.13,11.13 h99.851c6.147,0,11.13-4.983,11.13-11.13v-99.617C181.983,268.496,176.999,263.513,170.852,263.513z M159.722,363.13h-77.59 v-77.357h77.59V363.13z"></path><path style="fill:#231F20;" d="M385.436,268.8H267.13c-6.147,0-11.13,4.983-11.13,11.13s4.983,11.13,11.13,11.13h118.305 c6.147,0,11.13-4.983,11.13-11.13S391.583,268.8,385.436,268.8z"></path><path style="fill:#231F20;" d="M223.722,291.061h3.061c6.147,0,11.13-4.983,11.13-11.13s-4.983-11.13-11.13-11.13h-3.061 c-6.147,0-11.13,4.983-11.13,11.13S217.574,291.061,223.722,291.061z"></path><path style="fill:#231F20;" d="M385.436,313.322h-0.693c-6.147,0-11.13,4.983-11.13,11.13c0,6.147,4.983,11.13,11.13,11.13h0.693 c6.147,0,11.13-4.983,11.13-11.13C396.566,318.305,391.583,313.322,385.436,313.322z"></path><path style="fill:#231F20;" d="M223.722,335.583H347.27c6.147,0,11.13-4.983,11.13-11.13c0-6.147-4.983-11.13-11.13-11.13H223.722 c-6.147,0-11.13,4.983-11.13,11.13C212.591,330.6,217.574,335.583,223.722,335.583z"></path><path style="fill:#231F20;" d="M385.436,357.843H223.722c-6.147,0-11.13,4.983-11.13,11.13c0,6.147,4.983,11.13,11.13,11.13 h161.714c6.147,0,11.13-4.983,11.13-11.13C396.566,362.827,391.583,357.843,385.436,357.843z"></path></g></svg>
                    <h4 class="card-title" style="margin-left: 10px;">REGISTRO NOVEDADES</h4>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table id="exampleRegistroNovedades" class="table table-striped mb-0">
                        <thead class="table-dark" style="font-size: 11px;">
                            <tr>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">ID</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">SOLICITUD</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">MANIFIESTO</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">ESTADO</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">LIQUIDACIÓN</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">FECHA LIQUIDACIÓN</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">TIPO NOVEDAD</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">CLASE NOVEDAD</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">VALOR</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">SOPORTE</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">VALOR FALTANTE</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">CUOTAS</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">PLACA</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">NOTA</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">IDE APLICADO</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">MANIFIESTO ORIGEN</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">USUARIO</th>
                                <th class="celdas" style="color: #FFAF61;border: 1px solid #0c213a;">FECHA CREACIÓN</th>
                            </tr>
                        </thead>
                        <tbody style="font-size: 12px;font-family: Titillium Web;">
                            @foreach ($novedades as $n)
                                <tr style="text-align: center;">
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $n->id }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $n->ide }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $n->manifiesto }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">
                                        @if ($n->estado === 'Confirmado')
                                            <span class="badge bg-success text-uppercase fw-bold">Confirmado</span>
                                        @else
                                            <span class="badge bg-warning text-dark text-uppercase fw-bold">{{ $n->estado ?? 'Pendiente' }}</span>
                                        @endif
                                    </td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">
                                        @if ($n->tiene_liquidacion)
                                            <a href="{{ route('solicitud.novedadLiquidacion', $n->id) }}" target="_blank"
                                                rel="noopener" title="Ver liquidación PDF" class="btn-icono-tabla">📄</a>
                                        @endif
                                        <button type="button" class="btn-icono-tabla btn-subir-liquidacion"
                                            data-id="{{ $n->id }}"
                                            title="{{ $n->tiene_liquidacion ? 'Reemplazar liquidación PDF' : 'Subir liquidación PDF' }}">📤</button>
                                    </td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">
                                        {{ $n->fecha_liquidacion ? \Carbon\Carbon::parse($n->fecha_liquidacion)->format('Y-m-d H:i') : '' }}
                                    </td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $n->tipo_novedad }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $n->clase_novedad }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;text-align:right;">{{ number_format($n->valor, 0, ',', '.') }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">
                                        @if ($n->tiene_soporte)
                                            <a href="{{ route('solicitud.novedadSoporte', $n->id) }}" target="_blank"
                                                rel="noopener" title="Ver soporte" class="btn-icono-tabla">📄</a>
                                        @endif
                                    </td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;text-align:right;">{{ number_format($n->valor_faltante, 0, ',', '.') }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $n->cuotas }}</td>
                                    <td class="celdas fw-bold" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;color: #021526;">
                                        @if ($n->placa)
                                            <span style="border: 2px solid #e9af00; padding: 2px 6px; display: inline-block;">{{ $n->placa }}</span>
                                        @endif
                                    </td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $n->nota }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $n->ide_aplicado }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $n->manifiesto_origen }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">{{ $n->update_user }}</td>
                                    <td class="celdas" style="border: 1px solid #9FAACC;padding-top:10px;padding-bottom:10px;">
                                        {{ $n->created_at ? \Carbon\Carbon::parse($n->created_at)->format('Y-m-d H:i') : '' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal subir liquidación PDF -->
<div class="modal fade" id="modalLiquidacion" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title" style="color: white;">Subir liquidación PDF - Novedad <span id="liquidacionNovedadId" style="color: #00FF9C; font-weight: bold;"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formLiquidacion" enctype="multipart/form-data" novalidate>
                    <input type="hidden" id="liquidacion_id" name="id">
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px;">Archivo PDF</label>
                        <input type="file" class="form-control form-control-sm" id="liquidacion_pdf" name="pdf"
                            accept="application/pdf,.pdf" required>
                    </div>
                    <div class="d-flex justify-content-end" style="gap: 8px;">
                        <button type="button" class="btn btn-soft-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-sm" id="btnGuardarLiquidacion"
                            style="background-color: #00FF9C; color: #000; font-weight: bold;">Subir</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#exampleRegistroNovedades').DataTable({
            responsive: true,
            autoWidth: false,
            order: [[0, 'desc']],
            "language": {
                "lengthMenu": "Mostrar _MENU_ registros por página",
                "zeroRecords": "No se encontraron registros",
                "info": "Página _PAGE_ de _PAGES_",
                "infoEmpty": "No hay registros disponibles",
                "infoFiltered": "(filtrado de _MAX_ registros totales)",
                "search": "Buscar:",
                "paginate": {
                    "next": "Siguiente",
                    "previous": "Anterior"
                }
            }
        });

        $('.btn-subir-liquidacion').click(function() {
            var id = $(this).data('id');
            $('#liquidacion_id').val(id);
            $('#liquidacionNovedadId').text(id);
            $('#formLiquidacion')[0].reset();
            $('#liquidacion_pdf').val('');
            abrirModalSeguro('modalLiquidacion');
        });

        $('#formLiquidacion').submit(function(e) {
            e.preventDefault();

            var fileInput = document.getElementById('liquidacion_pdf');
            if (!fileInput.files || fileInput.files.length === 0) {
                Swal.fire('Error', 'Debe seleccionar un archivo PDF.', 'error');
                return;
            }

            var formData = new FormData(this);
            var id = $('#liquidacion_id').val();
            var btn = $('#btnGuardarLiquidacion');
            btn.prop('disabled', true).text('Subiendo...');

            $.ajax({
                url: '{{ url("registro-novedades") }}/' + id + '/liquidacion',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                success: function(response) {
                    if (response.success) {
                        Swal.fire('Listo', response.message || 'Liquidación subida correctamente.', 'success')
                            .then(function() {
                                location.reload();
                            });
                    } else {
                        btn.prop('disabled', false).text('Subir');
                        Swal.fire('Error', response.message || 'No se pudo subir el archivo.', 'error');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Subir');
                    var msg = 'No se pudo subir el archivo.';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        var errors = xhr.responseJSON.errors;
                        msg = errors[Object.keys(errors)[0]][0] || msg;
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    Swal.fire('Error', msg, 'error');
                }
            });
        });
    });
</script>

<x-footer />
