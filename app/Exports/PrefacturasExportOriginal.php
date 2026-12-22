<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMapping;

class PrefacturasExportOriginal implements FromQuery, WithHeadings, WithMapping
{
    use Exportable;

    protected $year;
    protected $month;

    public function __construct($year, $month)
    {
        $this->year = $year;
        $this->month = $month;
    }

    public function query()
    {
        $startDate = sprintf('%04d-%02d-01', $this->year, $this->month);
        $endDate = date('Y-m-t', strtotime($startDate));

        return DB::table('infoestatus')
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
            // "fecha_cargue" e "id" no son únicos; "ide" (PK de estatus) desempata
            // para que la paginación por chunks no repita ni omita filas.
            ->orderBy('fecha_cargue', 'asc')
            ->orderBy('id', 'asc')
            ->orderBy('ide', 'asc');
    }

    public function map($record): array
    {
        $record->valor_cobrar = round($record->valor_cobrar ?? 0);

        return [
            $record->id,
            $record->guia,
            $record->razon,
            $record->remesa,
            $record->radicado,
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
            $record->valor_cobrar,
            $record->nota_servicio,
            $record->frecuencia,
            $record->fecha_cierre,
            $this->calcularAlertaFacturacion($record),
            $record->factura_siigo,
            $record->fecha_siigo,
        ];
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

    public function batchSize(): int
    {
        return 500;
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
