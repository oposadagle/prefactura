<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMapping;

class EstatusExport implements FromQuery, WithHeadings, WithMapping
{
    use Exportable;

    protected $year;
    protected $month;
    protected $facturar;
    protected $columnasCompletas;

    public function __construct($year, $month, $facturar = null, $columnasCompletas = true)
    {
        $this->year = $year;
        $this->month = $month;
        $this->facturar = $facturar;
        $this->columnasCompletas = $columnasCompletas;
    }

    public function query()
    {
        return DB::table('infoestatus')
            ->select(
                'id', 'guia', 'razon', 'remesa', 'radicado', 'nit',
                'fecha_solicitud', 'cliente', 'origen', 'destino_final',
                'documento_cliente', 'destinatario', 'direccion', 'piezas',
                'peso', 'valor_declarado', 'tipo_vehiculo', 'carroceria',
                'placa', 'conductor', 'asociado', 'proveedores',
                'fecha_cargue', 'causal_mas', 'tipo_servicio', 'nota_servicio',
                'costo_flete', 'desconductor', 'monto_costo', 'costo_seguro',
                'costo_tiposerv', 'pcyd', 'costo_cardes', 'paux',
                'costo_auxiliar', 'psby', 'costo_standby', 'pmtc',
                'costo_montacarga', 'pesc', 'costo_escolta', 'pcas',
                'costo_cs', 'pmon', 'costo_monitoreo', 'pesg',
                'costo_estudio', 'costo_ampoliza', 'sobrecosto_op', 'seguros',
                'costo_total', 'valor_cliente', 'monto_seguro', 'seguro_03',
                'valor_sobrecosto', 'valor_servicios', 'valor_candado_satelital',
                'valor_standby', 'valor_desplazamiento_devolucion', 'valor_cobrar',
                'utilidad', 'rentabilidad', 'facturar', 'plfpli', 'carnote',
                'dcf', 'dts', 'dcyd', 'dpaux', 'dpsby', 'dpmtc', 'dpesc',
                'dpcas', 'dpmon', 'dpesg', 'dst', 'egreso_anticipo',
                'egreso_saldo', 'fecha_saldo', 'ffacturar'
            )
            ->whereBetween('fecha_cargue', [
                $this->month === 'todos' ? "{$this->year}-01-01" : sprintf('%04d-%02d-01', $this->year, $this->month),
                $this->month === 'todos' ? "{$this->year}-12-31" : date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $this->year, $this->month)))
            ])
            ->when($this->facturar, function ($query) {
                return $query->where('facturar', $this->facturar);
            })
            // "id" no es único (una solicitud puede tener varias guías). Se usa "ide"
            // (PK de estatus/unique) como desempate para que la paginación por chunks
            // sea estable y no repita ni omita filas en el Excel.
            ->orderBy('id')
            ->orderBy('ide');
    }

    private function aplicarColumnasPermitidas(array $columnas): array
    {
        if ($this->columnasCompletas) {
            return $columnas;
        }

        // ID .. CAUSAL+ (índices 0 a 23) y VALOR FACTURAR EN FLETE .. VALOR TOTAL_A COBRAR (51 a 59)
        return array_merge(
            array_slice($columnas, 0, 24),
            array_slice($columnas, 51, 9)
        );
    }

    public function map($record): array
    {
        $columnas = [
            $record->id,
            $record->guia,
            $record->razon,
            $record->remesa,
            $record->radicado,
            $record->nit,
            $record->fecha_solicitud,
            $record->cliente,
            $record->origen,
            $record->destino_final,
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
            $record->tipo_servicio,
            $record->nota_servicio,
            $record->costo_flete,
            $record->desconductor,
            $record->monto_costo,
            $record->costo_seguro,
            $record->costo_tiposerv,
            $record->pcyd,
            $record->costo_cardes,
            $record->paux,
            $record->costo_auxiliar,
            $record->psby,
            $record->costo_standby,
            $record->pmtc,
            $record->costo_montacarga,
            $record->pesc,
            $record->costo_escolta,
            $record->pcas,
            $record->costo_cs,
            $record->pmon,
            $record->costo_monitoreo,
            $record->pesg,
            $record->costo_estudio,
            $record->costo_ampoliza,
            $record->sobrecosto_op,
            $record->seguros,
            $record->costo_total,
            $record->valor_cliente,
            $record->monto_seguro,
            $record->seguro_03,
            $record->valor_sobrecosto,
            $record->valor_servicios,
            $record->valor_candado_satelital,
            $record->valor_standby,
            $record->valor_desplazamiento_devolucion,
            $record->valor_cobrar,
            $record->utilidad,
            $record->rentabilidad,
            $record->facturar,
            $record->plfpli,
            $record->carnote,
            $record->dcf,
            $record->dts,
            $record->dcyd,
            $record->dpaux,
            $record->dpsby,
            $record->dpmtc,
            $record->dpesc,
            $record->dpcas,
            $record->dpmon,
            $record->dpesg,
            $record->dst,
            $record->egreso_anticipo,
            $record->egreso_saldo,
            $record->fecha_saldo,
            $record->ffacturar
        ];

        return $this->aplicarColumnasPermitidas($columnas);
    }

    public function batchSize(): int
    {
        return 500;
    }

    public function headings(): array
    {
        $columnas = [
            'ID',
            'GUIA',
            'MANIFIESTO',
            'REMESA',
            'RADICADO',
            'NIT',
            'FECHA_SOLICITUD',
            'CLIENTE',
            'ORIGEN',
            'DESTINO',
            'DOCUMENTO CLIENTE',
            'DESTINATARIO',
            'DIRECCION',
            'PIEZAS',
            'PESO',
            'VALOR DECLARADO',
            'TIPO VEHICULO',
            'TIPO CARROCERIA',
            'PLACA',
            'CONDUCTOR',
            'PAGAR A:',
            'PROVEEDORES',
            'FECHA CARGUE',
            'CAUSAL+',
            'TIPO SERVICIO',
            'NOTA SERVICIO',
            'COSTO DE FLETE',
            'DESCUENTO CONDUCTOR',
            '% COSTO SEGURO',
            'COSTO SEGURO',
            'COSTO TIPO SERVICIO',
            'PCYD1',
            'COSTO CARGUE Y DESCARGUE1',
            'PCYD2',
            'COSTO CARGUE Y DESCARGUE2',
            'PSBY',
            'COSTO STAND BY',
            'PMTC',
            'COSTO MONTACARGAS',
            'PESC',
            'COSTO ESCOLTA',
            'PCAS',
            'COSTO CANDADO SATELITAL',
            'PMON',
            'COSTO MONITOREO',
            'PESG',
            'COSTO ESTUDIO SEGURIDAD',
            'COSTO AMPLIACION POLIZA',
            'SOBRECOSTOS TRANSPORTADORA',
            'SEGURO VEHICULO',
            'COSTO TOTAL',
            'VALOR FACTURAR EN FLETE',
            '% FACTURAR SEGURO',
            'VALOR COBRAR_EN SEGURO',
            'VALOR CARGUE Y DESCARGUE',
            'VALOR ESCOLTA',
            'VALOR CANDADO SATELITAL',
            'VALOR STANDBY',
            'DESPLAZAMIENTO Y-O DEVOLUCION',
            'VALOR TOTAL_A COBRAR',
            'UTILIDAD',
            'RENTABILIDAD',
            'CONGELADO',
            'PLF-PLI',
            'NOTA DE CARGUE',
            'DOCUMENTO COSTO FLETE',
            'DOCUMENTO TIPO SERVICIO',
            'DOCUMENTO CYD 1',
            'DOCUMENTO CYD 2',
            'DOCUMENTO STANDBY',
            'DOCUMENTO MONTACARGA',
            'DOCUMENTO ESCOLTA',
            'DOCUMENTO CANDADO SATELITAL',
            'DOCUMENTO MONITOREO',
            'DOCUMENTO ESTUDIO SEGURIDAD',
            'DOCUMENTO SOBRECOSTO TRANSPORTE',
            'EGRESO ANTICIPO',
            'EGRESO SALDO',
            'FECHA PAGO SALDO',
            'FECHA CONGELADO'
        ];

        return $this->aplicarColumnasPermitidas($columnas);
    }
}
