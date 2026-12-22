<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class LogsExport implements FromCollection, WithHeadings
{
    /**
     * @return \Illuminate\Support\Collection
     */

    protected $month;
    protected $buscar;

    public function __construct($month, $buscar = '')
    {
        $this->month = $month;
        $this->buscar = trim((string) $buscar);
    }

    public function collection()
    {
        $currentYear = date('Y');
        $query = DB::table('logs')
            ->select('id', 'usuario', 'manifiesto', 'evento', 'fecha_evento', 'ip_address', 'user_agent')
            ->whereMonth('fecha_evento', $this->month)
            ->whereYear('fecha_evento', $currentYear);

        if ($this->buscar !== '') {
            $like = '%'.$this->buscar.'%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('id::text ILIKE ?', [$like])
                    ->orWhere('manifiesto', 'ILIKE', $like);
            });
        }

        return $query->get();
    }
    public function headings(): array
    {
        return [
            'NO SOLICITUD',
            'USUARIO',
            'MANIFIESTO',
            'EVENTO',
            'FECHA EVENTO',
            'IP ADDRESS',
            'USER AGENT'
        ];
    }
}
