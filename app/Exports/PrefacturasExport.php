<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\Exportable;

class PrefacturasExport implements FromCollection, WithHeadings
{
    use Exportable;

    protected $year;
    protected $month;

    public function __construct($year, $month)
    {
        $this->year = $year;
        $this->month = $month;
    }

    public function collection()
    {
        $startDate = sprintf('%04d-%02d-01', $this->year, $this->month);
        $endDate = date('Y-m-t', strtotime($startDate));

        $records = DB::table('infoestatus')
            ->select(
                'id', 'guia', 'razon', 'remesa', 'radicado', 'nit', 'cliente',
                'origen', 'destino', 'documento_cliente', 'destinatario', 'direccion',
                'piezas', 'peso', 'valor_declarado', 'tipo_vehiculo', 'carroceria',
                'placa', 'conductor', 'asociado', 'proveedores', 'fecha_cargue',
                'causal_mas', 'valor_cliente', 'monto_seguro', 'seguro_03',
                'valor_sobrecosto', 'valor_servicios', 'valor_candado_satelital',
                'valor_standby', 'valor_desplazamiento_devolucion', 'valor_cobrar',
                'nota_servicio', 'frecuencia', 'fecha_cierre', 'factura_siigo', 'fecha_siigo'
            )
            ->whereBetween('fecha_cargue', [$startDate, $endDate])
            ->where('facturar', 'SI')
            ->orderBy('fecha_cargue', 'asc')
            ->orderBy('id', 'asc')
            ->orderBy('ide', 'asc')
            ->get();

        $rows = collect();

        foreach ($records as $record) {
            $radicados = explode('-', $record->radicado ?? '');
            $remesas = preg_split('/[\s-]+/', $record->remesa ?? '', -1, PREG_SPLIT_NO_EMPTY);

            $count = max(count($radicados), count($remesas));
            if ($count < 1) {
                $count = 1;
            }
            $valorCobrar = round(($record->valor_cobrar ?? 0) / $count);
            $alertaFacturacion = $this->calcularAlertaFacturacion($record);

            for ($i = 0; $i < $count; $i++) {
                $rows->push([
                    $record->id,
                    $record->guia,
                    $record->razon,
                    $remesas[$i] ?? '',
                    $radicados[$i] ?? '',
                    $record->nit,
                    $record->cliente,
                    $record->origen,
                    $record->destino,
                    $record->documento_cliente,
                    $record->destinatario,
                    $record->direccion,
                    $record->piezas,
                    $record->peso,
                    $record->valor_declarado,
                    $record->tipo_vehiculo,
                    $record->carroceria,
                    $record->placa,
                    $record->conductor,
                    $record->asociado,
                    $record->proveedores,
                    $record->fecha_cargue,
                    $record->causal_mas,
                    $record->valor_cliente,
                    $record->monto_seguro,
                    $record->seguro_03,
                    $record->valor_sobrecosto,
                    $record->valor_servicios,
                    $record->valor_candado_satelital,
                    $record->valor_standby,
                    $record->valor_desplazamiento_devolucion,
                    $valorCobrar,
                    $record->nota_servicio,
                    $record->frecuencia,
                    $record->fecha_cierre,
                    $alertaFacturacion,
                    $record->factura_siigo,
                    $record->fecha_siigo,
                ]);
            }
        }

        return $rows;
    }

    private function calcularAlertaFacturacion($record): string
    {
        $fechaCierre = (int) ($record->fecha_cierre ?? 0);
        $diaActual = now()->day;
        $facturaSiigo = $record->factura_siigo;

        if ($fechaCierre == 0) {
            return 'SIN FECHA DE CIERRE';
        }
        if ($diaActual < $fechaCierre - 2) {
            return 'AL DIA';
        }
        if (($diaActual == $fechaCierre - 1 || $diaActual == $fechaCierre - 2) && empty($facturaSiigo)) {
            return 'PROXIMO A CERRAR';
        }
        if ($diaActual >= $fechaCierre && empty($facturaSiigo)) {
            return 'VENCIDO';
        }

        return '';
    }

    public function headings(): array
    {
        return [
            'ID', 'GUIA', 'MANIFIESTO', 'REMESA', 'RADICADO', 'NIT', 'CLIENTE',
            'ORIGEN', 'DESTINO', 'DOCUMENTO CLIENTE', 'DESTINATARIO', 'DIRECCION',
            'PIEZAS', 'PESO', 'VALOR DECLARADO', 'TIPO VEHICULO', 'TIPO CARROCERIA',
            'PLACA', 'CONDUCTOR', 'PAGAR A:', 'PROVEEDORES', 'FECHA CARGUE', 'CAUSAL+',
            'VALOR FACTURAR EN FLETE', '% FACTURAR SEGURO', 'VALOR COBRAR_EN SEGURO',
            'VALOR CARGUE Y DESCARGUE', 'VALOR ESCOLTA', 'VALOR CANDADO SATELITAL',
            'VALOR STANDBY', 'DESPLAZAMIENTO Y-O DEVOLUCION', 'VALOR TOTAL_A COBRAR',
            'NOTA SERVICIO', 'FRECUENCIA', 'FECHA_CIERRE', 'ALERTA FACTURACION',
            'FACTURA_SIIGO', 'FECHA_SIIGO',
        ];
    }
}
