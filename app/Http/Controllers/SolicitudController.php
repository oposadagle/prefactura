<?php

namespace App\Http\Controllers;

use App\Jobs\EnviarSmsAnticipos;
use App\Jobs\EnviarSmsPago;
use App\Services\InfobipSmsService;
use App\Exports\CuentasHistoricoExport;
use App\Exports\CuentasPendientesExport;
use App\Exports\DiariasExport;
use App\Exports\DiariosExport;
use App\Exports\EstatusExport;
use App\Exports\HistoricosExport;
use App\Exports\LogsExport;
use App\Exports\ManifiestosReporteExport;
use App\Exports\MastotalesExport;
use App\Exports\NovedadesExport;
use App\Exports\PaqtotalesExport;
use App\Exports\PrefacturasExport;
use App\Exports\PrefacturasExportOriginal;
use App\Exports\ServiciosExport;
use App\Exports\TransitosExport;
use App\Models\Solicitud;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SolicitudController extends Controller
{
    private const USUARIOS_INFOESTATUS_COLUMNAS_LIMITADAS = [
        'yesid.perea@glecolombia.com',
        'paula.rubiano@glecolombia.com',
    ];

    private function usuarioVeInfoestatusCompleto(): bool
    {
        $email = strtolower((string) (auth()->user()?->email ?? ''));

        return ! in_array($email, self::USUARIOS_INFOESTATUS_COLUMNAS_LIMITADAS, true);
    }

    private function usuarioCostoFleteSoloLectura(): bool
    {
        return strtolower((string) (auth()->user()?->email ?? '')) === 'magaly.gil@glecolombia.com';
    }

    public function index()
    {
        $userName = Auth::user()->name;
        $soloLectura = auth()->user()->hasRole('Control trafico');
        $verCostoFleteSoloLectura = $this->usuarioCostoFleteSoloLectura()
            && ! auth()->user()->can('costos')
            && ! auth()->user()->can('solicitud.despacho');
        $actual = Carbon::now('America/Bogota');
        $vehiculos = DB::table('vehiculares')->where('estado', 'ACTIVO')->where('especificacion', '>', 0)->get();
        $placasConFaltante = DB::table('novedades')
            ->join('solicitudes', 'novedades.ide', '=', 'solicitudes.id')
            ->where('novedades.valor_faltante', '>', 0)
            ->where('novedades.tipo_novedad', '!=', 'ACUERDO DE PAGO')
            ->pluck('solicitudes.placa')
            ->filter()
            ->unique()
            ->toArray();
        $placas = $vehiculos->sortBy('placa')->map(function ($vehiculo) {
            return ['value' => $vehiculo->placa, 'text' => $vehiculo->placa];
        })->prepend(['value' => '', 'text' => ''])
          ->filter(function ($item) use ($placasConFaltante) {
              return ! in_array($item['value'], $placasConFaltante);
          })
          ->values();
        $licencias = DB::table('matriculas')->get();
        $pagos = DB::table('medios')->orderBy('medio')->get();
        $medios = $pagos->map(function ($pago) {
            // De ahora en adelante las nuevas selecciones se guardan como OPERACIONES.
            // Los registros históricos con SEMANAL no se modifican.
            $medio = $pago->medio === 'SEMANAL' ? 'OPERACIONES' : $pago->medio;

            return ['value' => $medio, 'text' => $medio];
        });
        $municipios = DB::table('municipios')->selectRaw('UPPER(municipio) as municipio')->orderBy('municipio')->get();
        $places = $municipios->map(function ($municipio) {
            return ['value' => $municipio->municipio, 'text' => $municipio->municipio];
        });
        $ciudades = $municipios->map(function ($municipio) {
            return ['value' => $municipio->municipio, 'text' => $municipio->municipio];
        });
        $excluidos = ['Servicio finalizado', 'Servicio cancelado', 'ANULADO'];

        $clientes = DB::table('peticiones')->select('cliente')->distinct()->whereNotIn('states', $excluidos)->orderBy('cliente')->get();
        $estados = DB::table('peticiones')->select('states')->distinct()->whereNotIn('states', $excluidos)->get();
        $radicados = DB::table('peticiones')->select(DB::raw("COALESCE(radicado, 'Sin asignar') as radicado"))->distinct()->whereNotIn('states', $excluidos)->get();
        $pagos = DB::table('peticiones')->select('paytype')->where('paytype', '<>', '""')->distinct()->whereNotIn('states', $excluidos)->get();
        $cargues = DB::table('peticiones')->select('fecha_cargue')->distinct()->whereNotIn('states', $excluidos)->orderBy('fecha_cargue', 'desc')->get();
        $descargues = DB::table('peticiones')->select('fecha_descargue')->distinct()->whereNotIn('states', $excluidos)->orderBy('fecha_descargue', 'desc')->get();
        $matriculas = DB::table('peticiones')->select('placa')->distinct()->whereNotIn('states', $excluidos)->orderBy('placa')->get();
        $manifiestos = DB::table('peticiones')->select(DB::raw("COALESCE(razon, 'Sin asignar') as razon"))->distinct()->whereNotIn('states', $excluidos)->get();
        $sucursales = DB::table('peticiones')->select('sucursal')->distinct()->whereNotIn('states', $excluidos)->get();
        $trayectos = DB::table('peticiones')->select('tipo_trayecto')->distinct()->whereNotIn('states', $excluidos)->get();
        $tipos = DB::table('tipo_vehiculos')->select('tipo')->get();
        $types = $tipos->map(function ($tipo) {
            return ['value' => $tipo->tipo, 'text' => $tipo->tipo];
        });
        $regionales = [
            ['value' => 'BARRANQUILLA', 'text' => 'BARRANQUILLA'],
            ['value' => 'BOGOTA', 'text' => 'BOGOTA'],
            ['value' => 'CALI', 'text' => 'CALI'],
            ['value' => 'MEDELLIN', 'text' => 'MEDELLIN'],
        ];

        // Filtros
        $request = session('data');
        $query = DB::table('peticiones')->whereNotIn('states', $excluidos);

        // Filtrar por ID si se recibe en la solicitud
        $id = request('id');
        if ($id) {
            $query->where(function ($q) use ($id) {
                $q->where('cliente', 'LIKE', "%$id%")
                    ->orWhere('placa', 'LIKE', "%$id%")
                    ->orWhere('razon', 'LIKE', "%$id%")
                    ->orWhere('origen', 'LIKE', "%$id%")
                    ->orWhere('destino', 'LIKE', "%$id%")
                    ->orWhere('conductor', 'LIKE', "%$id%")
                    ->orWhere('remesa', 'LIKE', "%$id%")
                    ->orWhere('radicado', 'LIKE', "%$id%")
                    ->orWhere('states', 'LIKE', "%$id%")
                    ->orWhere('sucursal', 'LIKE', "%$id%");

                if (is_numeric($id)) {
                    $q->orWhere('id', $id);
                }
            });
        }

        if ($request != null) {
            $filtros = ['cliente', 'states', 'radicado', 'paytype', 'fecha_cargue', 'fecha_descargue', 'placa', 'razon', 'sucursal', 'tipo_trayecto', 'cuenta_de_cobro', 'modalidad'];

            foreach ($filtros as $filtro) {
                if (isset($request[$filtro])) {
                    $valor = $request[$filtro];

                    if ($filtro == 'razon' && $valor == 'Sin asignar') {
                        $query->whereNull('razon');
                    } elseif ($filtro == 'radicado' && $valor == 'Sin asignar') {
                        $query->whereNull('radicado');
                    } elseif ($filtro == 'cuenta_de_cobro') {
                        if ($valor == 'SI') {
                            $query->whereNotNull('soporte');
                        } elseif ($valor == 'NO') {
                            $query->whereNull('soporte');
                        }
                    } else {
                        $query->where($filtro, $valor);
                    }
                }
            }
        }

        $diarias = $query->orderBy('fecha_cargue', 'desc')->paginate(100);
        $festivos = DB::table('festivos')->pluck('festivo')->toArray();

        $idsPagina = $diarias->pluck('id')->filter()->toArray();
        $faltantePorIde = [];
        if (! empty($idsPagina)) {
            $faltantePorIde = DB::table('novedades')
                ->whereIn('ide', $idsPagina)
                ->where('valor_faltante', '>', 0)
                ->where('tipo_novedad', '!=', 'ACUERDO DE PAGO')
                ->select('ide', DB::raw('SUM(valor_faltante) as total_faltante'))
                ->groupBy('ide')
                ->pluck('total_faltante', 'ide')
                ->toArray();
        }
        $viajeCanceladoIds = DB::table('novedades')
            ->whereIn('ide', $idsPagina)
            ->where('tipo_novedad', 'VIAJE CANCELADO')
            ->where('valor_faltante', '>', 0)
            ->pluck('ide')
            ->unique()
            ->toArray();
        $idsConTransbordoAnulable = DB::table('novedades')
            ->whereIn('ide', $idsPagina)
            ->where('tipo_novedad', 'TRANSBORDO')
            ->whereIn('clase_novedad', ['CONSIGNACION TOTAL', 'CONSIGNACION PARCIAL', 'SIN DEVOLUCION'])
            ->distinct()
            ->pluck('ide')
            ->toArray();
        foreach ($diarias as $diario) {
            $diario->total_faltante = $faltantePorIde[$diario->id] ?? 0;
            $diario->tiene_viaje_cancelado = in_array($diario->id, $viajeCanceladoIds);
            $diario->puede_anular = in_array($diario->id, $idsConTransbordoAnulable);
        }

        return view('Solicitud.index', compact('vehiculos', 'placas', 'medios', 'diarias', 'userName', 'soloLectura', 'actual', 'clientes', 'estados', 'radicados', 'pagos', 'cargues', 'descargues', 'matriculas', 'manifiestos', 'sucursales', 'tipos', 'types', 'municipios', 'places', 'ciudades', 'trayectos', 'licencias', 'festivos', 'regionales', 'verCostoFleteSoloLectura'));
    }

    public function trafico()
    {
        $vehiculos = DB::table('vehiculos')->get();
        $placas = $vehiculos->map(function ($vehiculo) {
            return ['value' => $vehiculo->placa, 'text' => $vehiculo->placa];
        });
        $pagos = DB::table('medios')->orderBy('medio')->get();
        $medios = $pagos->map(function ($pago) {
            // De ahora en adelante las nuevas selecciones se guardan como OPERACIONES.
            // Los registros históricos con SEMANAL no se modifican.
            $medio = $pago->medio === 'SEMANAL' ? 'OPERACIONES' : $pago->medio;

            return ['value' => $medio, 'text' => $medio];
        });
        $diarias = DB::table('peticiones')->where('trafico', 1)->get();
        $userName = Auth::user()->name;
        $actual = Carbon::now('America/Bogota');

        return view('Solicitud.trafico', compact('vehiculos', 'placas', 'medios', 'diarias', 'userName', 'actual'));
    }

    public function sac(Request $request)
    {
        // ├Ültimo a├▒o/mes disponibles en infoestatus (PostgreSQL)
        $ultimoRegistro = DB::table('infoestatus')
            ->selectRaw('EXTRACT(YEAR FROM fecha_cargue::timestamp) AS year, EXTRACT(MONTH FROM fecha_cargue::timestamp) AS month')
            ->orderBy('fecha_cargue', 'desc')
            ->first();

        $defaultYear = isset($ultimoRegistro->year) ? (int) $ultimoRegistro->year : Carbon::now()->year;
        $defaultMonth = isset($ultimoRegistro->month) ? (int) $ultimoRegistro->month : Carbon::now()->month;

        $year = (int) $request->input('year', $defaultYear);
        $month = (int) $request->input('month', $defaultMonth);

        $diarias = DB::table('peticiones')
            ->whereRaw('EXTRACT(YEAR FROM fecha_cargue::timestamp) = ?', [$year])
            ->whereRaw('EXTRACT(MONTH FROM fecha_cargue::timestamp) = ?', [$month])
            ->orderBy('fecha_cargue', 'desc')
            ->get();

        $years = DB::table('peticiones')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM fecha_cargue::timestamp) AS year')
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->map(fn ($y) => (int) $y);

        $months = DB::table('peticiones')
            ->selectRaw('DISTINCT EXTRACT(MONTH FROM fecha_cargue::timestamp) AS month')
            ->whereRaw('EXTRACT(YEAR FROM fecha_cargue::timestamp) = ?', [$year])
            ->orderBy('month', 'asc')
            ->pluck('month')
            ->map(fn ($m) => (int) $m);

        // Obtener a├▒os y meses disponibles para el selector de descarga
        $availableDatesRaw = DB::table('peticiones')
            ->selectRaw('EXTRACT(YEAR FROM fecha_cargue::timestamp) as year, EXTRACT(MONTH FROM fecha_cargue::timestamp) as month')
            ->whereNotNull('fecha_cargue')
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->get();

        $availableDates = [];
        foreach ($availableDatesRaw as $date) {
            $availableDates[(int) $date->year][] = (int) $date->month;
        }

        return view('Solicitud.sac', compact('diarias', 'years', 'months', 'year', 'month', 'availableDates'));
    }

    public function anticipo(Request $request)
    {
        $userName = Auth::user()->name;
        $festivos = DB::table('festivos')->pluck('festivo')->toArray();
        $incluidos = (['PM. ANTICIPAR', 'AM. ANTICIPAR', 'CONTADO', 'CONTADO AM.', 'CONTADO PM.', 'ANTICIPO NOCHE']);
        $excluidos = (['Servicio cancelado', 'ANULADO']);

        // Rango de fechas (por defecto, últimos 3 meses)
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin = $request->input('fecha_fin');

        $esFechaValida = fn ($valor) => $valor && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor);

        if (! $esFechaValida($fechaInicio)) {
            $fechaInicio = Carbon::now('America/Bogota')->subMonths(2)->startOfMonth()->toDateString();
        }
        if (! $esFechaValida($fechaFin)) {
            $fechaFin = Carbon::now('America/Bogota')->endOfMonth()->toDateString();
        }
        if ($fechaInicio > $fechaFin) {
            [$fechaInicio, $fechaFin] = [$fechaFin, $fechaInicio];
        }

        $buscar = trim((string) $request->input('buscar'));

        $perPage = (int) $request->input('per_page', 100);
        if (! in_array($perPage, [50, 100, 200, 500], true)) {
            $perPage = 100;
        }

        $query = DB::table('peticiones')
            ->whereNotNull('razon')
            ->where('costo', '>', 0)
            ->whereIn('paytype', $incluidos)
            ->whereNotIn('states', $excluidos)
            ->whereBetween('fecha_cargue', [$fechaInicio, $fechaFin]);

        $this->aplicarFiltroBusquedaAnticipo($query, $buscar);

        $diarias = $query->orderBy('fecha_cargue', 'desc')
            ->paginate($perPage)
            ->appends([
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'buscar' => $buscar,
                'per_page' => $perPage,
            ]);

        $this->enriquecerAnticipos($diarias->getCollection(), $festivos);

        $registroManifiestos = DB::table('manifiestos_cumplido')->where('id', 1)->first();
        $manifiestosGlobales = $registroManifiestos ? json_decode($registroManifiestos->manifiestos, true) : null;
        $hayManifiestos = is_array($manifiestosGlobales) && ! empty(array_filter($manifiestosGlobales));

        // Años y meses disponibles en la tabla novedades para el selector de descarga
        $novedadesDatesRaw = DB::table('novedades')
            ->selectRaw('EXTRACT(YEAR FROM created_at) as year, EXTRACT(MONTH FROM created_at) as month')
            ->whereNotNull('created_at')
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->get();

        $novedadesDates = [];
        foreach ($novedadesDatesRaw as $date) {
            $novedadesDates[(int) $date->year][] = (int) $date->month;
        }

        $novedadesAnios = array_keys($novedadesDates);
        rsort($novedadesAnios);

        $novedadesAnioDefault = $novedadesAnios[0] ?? Carbon::now()->year;
        $novedadesMesDefault = isset($novedadesDates[$novedadesAnioDefault]) ? max($novedadesDates[$novedadesAnioDefault]) : Carbon::now()->month;

        $novedadesAnio = (int) $request->input('novedades_anio', $novedadesAnioDefault);
        $novedadesMes = (int) $request->input('novedades_mes', $novedadesMesDefault);

        if (! isset($novedadesDates[$novedadesAnio]) || ! in_array($novedadesMes, $novedadesDates[$novedadesAnio])) {
            $novedadesAnio = $novedadesAnioDefault;
            $novedadesMes = $novedadesMesDefault;
        }

        $novedadesMesesDisponibles = $novedadesDates[$novedadesAnio] ?? [];
        rsort($novedadesMesesDisponibles);

        return view('Solicitud.anticipo', compact('diarias', 'festivos', 'userName', 'fechaInicio', 'fechaFin', 'buscar', 'perPage', 'hayManifiestos', 'novedadesAnios', 'novedadesMesesDisponibles', 'novedadesAnio', 'novedadesMes', 'novedadesDates'));
    }

    private function aplicarFiltroBusquedaAnticipo($query, string $buscar)
    {
        if ($buscar === '') {
            return $query;
        }

        $like = '%'.$buscar.'%';

        return $query->where(function ($q) use ($like) {
            $q->where('razon', 'ILIKE', $like)
                ->orWhere('placa', 'ILIKE', $like)
                ->orWhere('cpagsal', 'ILIKE', $like);
        });
    }

    private function enriquecerAnticipos($diarias, array $festivos)
    {
        $manifiestos = $diarias->pluck('razon')->filter()->unique()->toArray();

        $novedadesSums = DB::table('novedades')
            ->whereIn('manifiesto', $manifiestos)
            ->where('tipo_novedad', '!=', 'ACUERDO DE PAGO')
            ->select('manifiesto', DB::raw('SUM(valor) as total_novedades'))
            ->groupBy('manifiesto')
            ->pluck('total_novedades', 'manifiesto');

        // Acuerdos de pago trasladados desde un servicio anterior de la misma placa
        // (cuando el pago ya estaba completo, el descuento se aplica al siguiente servicio)
        $idsAnticipo = $diarias->pluck('id')->filter()->toArray();
        $trasladosSums = DB::table('novedades')
            ->where('tipo_novedad', 'ACUERDO DE PAGO')
            ->whereIn('ide_aplicado', $idsAnticipo)
            ->select('ide_aplicado', DB::raw('SUM(valor) as total_traslado'))
            ->groupBy('ide_aplicado')
            ->pluck('total_traslado', 'ide_aplicado')
            ->toArray();

        foreach ($diarias as $diario) {
            $diario->fecha_tentativa = $this->calcularFechaTentativa($diario->fenv_cumplido, 30, $festivos);
            $esContado = in_array($diario->paytype, ['CONTADO', 'CONTADO AM.', 'CONTADO PM.']);
            $novedadesPropias = floatval($novedadesSums[$diario->razon] ?? 0);
            $diario->total_traslado = floatval($trasladosSums[$diario->id] ?? 0);
            $diario->total_novedades = $novedadesPropias + $diario->total_traslado;

            if ($esContado) {
                // CONTADO: el traslado se descuenta SOLO del VALOR A PAGAR (no del valor saldo)
                $diario->saldo_total = floatval($diario->valor_saldo) - floatval($diario->deducciones) - $novedadesPropias;
                $diario->valor_a_pagar = floatval($diario->valor_a_pagar) - $diario->total_traslado;
            } else {
                // Otros tipos: el traslado se descuenta del VALOR SALDO (reflejado en SALDO TOTAL)
                $diario->saldo_total = floatval($diario->valor_saldo) - floatval($diario->deducciones) - $diario->total_novedades;
            }
        }

        return $diarias;
    }

    public function exportarNovedadesExcel(Request $request)
    {
        $request->validate([
            'novedades_anio' => 'required|integer',
            'novedades_mes' => 'required|integer',
        ]);

        $anio = (int) $request->input('novedades_anio');
        $mes = (int) $request->input('novedades_mes');

        return Excel::download(new NovedadesExport($anio, $mes), "novedades_{$anio}_{$mes}.xlsx");
    }

    public function anticipos()
    {
        $userName = Auth::user()->name;
        $festivos = DB::table('festivos')->pluck('festivo')->toArray();
        $incluidos = (['PM. ANTICIPAR', 'AM. ANTICIPAR', 'CONTADO', 'CONTADO AM.', 'CONTADO PM.', 'ANTICIPO NOCHE']);
        $excluidos = (['Servicio cancelado', 'ANULADO']);

        $startOfLastMonth = Carbon::now()->subMonth()->startOfMonth()->toDateString();
        $endOfCurrentMonth = Carbon::now()->endOfMonth()->toDateString();

        $diarias = DB::table('peticiones')
            ->leftJoin(DB::raw("(SELECT solicitud_id, MIN(created_at)::date as fecha_llegada FROM solicitudes_logs WHERE campo = 'enviado' GROUP BY solicitud_id) as logs_envio"), 'peticiones.id', '=', 'logs_envio.solicitud_id')
            ->select('peticiones.*', 'logs_envio.fecha_llegada')
            ->where('enviado', 'SI')
            ->where('confirmado', 'NO')
            ->whereNotNull('razon')
            ->whereIn('paytype', $incluidos)
            ->whereNotIn('states', $excluidos)
            ->whereBetween('fecha_cargue', [$startOfLastMonth, $endOfCurrentMonth])
            ->orderBy('fecha_cargue', 'desc')
            ->get();

        // Novedades propias y acuerdos de pago trasladados desde un servicio anterior de la placa
        $manifiestos = $diarias->pluck('razon')->filter()->unique()->toArray();
        $novedadesSums = DB::table('novedades')
            ->whereIn('manifiesto', $manifiestos)
            ->where('tipo_novedad', '!=', 'ACUERDO DE PAGO')
            ->select('manifiesto', DB::raw('SUM(valor) as total_novedades'))
            ->groupBy('manifiesto')
            ->pluck('total_novedades', 'manifiesto');

        $idsAnticipo = $diarias->pluck('id')->filter()->toArray();
        $trasladosSums = DB::table('novedades')
            ->where('tipo_novedad', 'ACUERDO DE PAGO')
            ->whereIn('ide_aplicado', $idsAnticipo)
            ->select('ide_aplicado', DB::raw('SUM(valor) as total_traslado'))
            ->groupBy('ide_aplicado')
            ->pluck('total_traslado', 'ide_aplicado')
            ->toArray();

        // Calcula la fecha tentativa para cada entrada
        foreach ($diarias as $diario) {
            $diario->fecha_tentativa = $this->calcularFechaTentativa($diario->fecha_envio, 30, $festivos);
            $esContado = in_array($diario->paytype, ['CONTADO', 'CONTADO AM.', 'CONTADO PM.']);
            $diario->total_traslado = floatval($trasladosSums[$diario->id] ?? 0);
            $diario->total_novedades = floatval($novedadesSums[$diario->razon] ?? 0) + $diario->total_traslado;

            // Solo para CONTADO el traslado del acuerdo descuenta el VALOR A PAGAR
            if ($esContado) {
                $diario->valor_a_pagar = floatval($diario->valor_a_pagar) - $diario->total_traslado;
            }
        }

        return view('Solicitud.anticipos', compact('diarias', 'festivos', 'userName'));
    }

    public function confirmarAnticipos(Request $request)
    {
        $ids = $request->input('ids');

        // Se acepta arreglo o cadena separada por comas (evita el límite max_input_vars)
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }

        if (empty($ids) || ! is_array($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'No se recibieron identificadores válidos.',
            ]);
        }

        $ids = array_values(array_unique(array_filter($ids, fn ($id) => is_numeric($id))));

        if (empty($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'No se recibieron identificadores válidos.',
            ]);
        }

        try {
            $ahora = Carbon::now('America/Bogota');
            $fecha = $ahora->toDateString();

            // Datos mínimos desde solicitudes + log de llegada (evita la vista peticiones)
            $registros = DB::table('solicitudes as s')
                ->leftJoin(DB::raw("(SELECT solicitud_id, MIN(created_at)::date as fecha_llegada FROM solicitudes_logs WHERE campo = 'enviado' GROUP BY solicitud_id) as logs_envio"), 's.id', '=', 'logs_envio.solicitud_id')
                ->whereIn('s.id', $ids)
                ->select('s.id', 's.pago_completo', 'logs_envio.fecha_llegada')
                ->get();

            $idsAnticipo = [];
            $idsCompletoPorFecha = [];

            foreach ($registros as $p) {
                if ($p->pago_completo === 'SI') {
                    $idsCompletoPorFecha[$p->fecha_llegada ?? ''][] = $p->id;
                } else {
                    $idsAnticipo[] = $p->id;
                }
            }

            DB::transaction(function () use ($idsCompletoPorFecha, $idsAnticipo, $fecha) {
                // CONTADO: una sola actualización por fecha de llegada (la nota depende de esa fecha)
                foreach ($idsCompletoPorFecha as $fechaLlegada => $idsGrupo) {
                    DB::table('solicitudes')->whereIn('id', $idsGrupo)->update([
                        'confirmado' => 'SI',
                        'fecha_pago_completo' => $fecha,
                        'nota_pc' => 'CONTADO MASIVOS '.$fechaLlegada,
                    ]);
                }

                // ANTICIPO: una sola actualización para todos los registros
                if (! empty($idsAnticipo)) {
                    DB::table('solicitudes')->whereIn('id', $idsAnticipo)->update([
                        'confirmado' => 'AC',
                        'fecha_pago_anticipo' => $fecha,
                        'nota_pa' => 'ANTICIPO MASIVOS '.$fecha,
                    ]);
                }
            });

            // El SMS se procesa en segundo plano para no bloquear la confirmación.
            if (config('queue.default') === 'sync') {
                EnviarSmsAnticipos::dispatchAfterResponse($ids);
            } else {
                EnviarSmsAnticipos::dispatch($ids);
            }

            Log::info('confirmarAnticipos: IDs='.count($ids).', actualizados='.$registros->count());

            return response()->json([
                'success' => true,
                'message' => 'Registros confirmados correctamente.',
            ]);
        } catch (\Exception $e) {
            Log::error('Error en confirmacion masiva de anticipos: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Hubo un error al actualizar los registros.',
            ], 500);
        }
    }

    public function saldos()
    {
        $userName = Auth::user()->name;
        $festivos = DB::table('festivos')->pluck('festivo')->toArray();
        $incluidos = (['PM. ANTICIPAR', 'AM. ANTICIPAR', 'CONTADO', 'CONTADO AM.', 'CONTADO PM.', 'ANTICIPO NOCHE']);
        $excluidos = (['Servicio cancelado', 'ANULADO']);
        $excluidosPaytype = (['CONTADO', 'CONTADO AM.', 'CONTADO PM.']);

        // Los servicios con pago completo (pago_completo = 'SI') no tienen saldo
        // pendiente: se confirman automáticamente para que no queden en la lista.
        $ahora = Carbon::now('America/Bogota')->toDateString();
        $idsPagoCompleto = DB::table('peticiones')
            ->join('solicitudes', 'peticiones.id', '=', 'solicitudes.id')
            ->where('peticiones.confirmado', 'AC')
            ->whereNotNull('peticiones.razon')
            ->whereIn('peticiones.paytype', $incluidos)
            ->whereNotIn('peticiones.paytype', $excluidosPaytype)
            ->whereNotIn('peticiones.states', $excluidos)
            ->where('peticiones.pago_completo', 'SI')
            ->pluck('peticiones.id')
            ->toArray();

        if (! empty($idsPagoCompleto)) {
            DB::table('solicitudes')->whereIn('id', $idsPagoCompleto)->update([
                'confirmado' => 'SI',
                'fecha_pago_saldo' => $ahora,
                'nota_ps' => 'SALDOS MASIVOS '.$ahora,
            ]);
        }

        $diarias = DB::table('peticiones')
            ->join('solicitudes', 'peticiones.id', '=', 'solicitudes.id')
            ->leftJoin(DB::raw("(SELECT solicitud_id, MIN(created_at)::date as fecha_llegada FROM solicitudes_logs WHERE campo = 'enviado' GROUP BY solicitud_id) as logs_envio"), 'peticiones.id', '=', 'logs_envio.solicitud_id')
            ->select('peticiones.*', 'logs_envio.fecha_llegada', 'solicitudes.fecha_pago_anticipo', 'solicitudes.nota_pa', 'solicitudes.fecha_pago_completo', 'solicitudes.nota_pc', 'solicitudes.fecha_pago_saldo', 'solicitudes.nota_ps')
            ->where('peticiones.confirmado', 'AC')
            ->where('peticiones.pago_completo', 'NO')
            ->whereNotNull('peticiones.razon')
            ->whereIn('peticiones.paytype', $incluidos)
            ->whereNotIn('peticiones.paytype', $excluidosPaytype)
            ->whereNotIn('peticiones.states', $excluidos)
            ->orderBy('solicitudes.fecha_pago_anticipo', 'desc')
            ->get();

        $this->procesarSaldos($diarias, $festivos);

        return view('Solicitud.saldos', compact('diarias', 'festivos', 'userName'));
    }

    public function historicoSaldos(Request $request)
    {
        $userName = Auth::user()->name;
        $festivos = DB::table('festivos')->pluck('festivo')->toArray();
        $incluidos = ['PM. ANTICIPAR', 'AM. ANTICIPAR', 'CONTADO', 'CONTADO AM.', 'CONTADO PM.', 'ANTICIPO NOCHE'];
        $excluidos = ['Servicio cancelado', 'ANULADO'];
        $excluidosPaytype = ['CONTADO', 'CONTADO AM.', 'CONTADO PM.'];

        // Fecha de pago del saldo: fecha_pago_saldo o, si está vacía, la fecha
        // del log de confirmación. Se pre-agrega una sola vez para evitar
        // subconsultas correlacionadas por fila.
        $logsConfirmado = DB::raw("(SELECT solicitud_id, MIN(created_at)::date as fecha_log FROM solicitudes_logs WHERE campo = 'confirmado' GROUP BY solicitud_id) as logs_conf");
        $fechaPagoExpr = 'COALESCE(s.fecha_pago_saldo, logs_conf.fecha_log)';

        // Consulta liviana sobre solicitudes (evita la vista peticiones, que es costosa)
        $base = function () use ($logsConfirmado, $incluidos, $excluidos, $excluidosPaytype) {
            return DB::table('solicitudes as s')
                ->leftJoin($logsConfirmado, 'logs_conf.solicitud_id', '=', 's.id')
                ->where('s.confirmado', 'SI')
                ->where('s.pago_completo', 'NO')
                ->whereNotNull('s.razon')
                ->whereIn('s.paytype', $incluidos)
                ->whereNotIn('s.paytype', $excluidosPaytype)
                ->whereNull('s.anuldate')
                ->whereNotIn('s.states', $excluidos);
        };

        // Años/meses disponibles según la fecha de pago calculada
        $fechasDisponibles = $base()
            ->whereRaw("$fechaPagoExpr IS NOT NULL")
            ->selectRaw("EXTRACT(YEAR FROM $fechaPagoExpr) as anio, EXTRACT(MONTH FROM $fechaPagoExpr) as mes")
            ->distinct()
            ->orderBy('anio', 'desc')
            ->orderBy('mes', 'desc')
            ->get();

        $mesesMap = [];
        foreach ($fechasDisponibles as $fecha) {
            $mesesMap[(int) $fecha->anio][] = (int) $fecha->mes;
        }

        $aniosDisponibles = array_keys($mesesMap);
        rsort($aniosDisponibles);

        // Por defecto, el último mes con pagos registrados. 0 = todos.
        $ultimoAnio = $fechasDisponibles->isNotEmpty() ? (int) $fechasDisponibles->first()->anio : Carbon::now()->year;
        $ultimoMes = $fechasDisponibles->isNotEmpty() ? (int) $fechasDisponibles->first()->mes : Carbon::now()->month;

        $anio = (int) $request->input('anio', $ultimoAnio);
        $mes = (int) $request->input('mes', $ultimoMes);

        if ($anio === 0) {
            $mes = 0; // Todos los años
        } elseif (! isset($mesesMap[$anio])) {
            $anio = $ultimoAnio;
            $mes = $ultimoMes;
        } elseif ($mes > 0 && ! in_array($mes, $mesesMap[$anio])) {
            $mes = 0; // Año seleccionado, todos sus meses
        }

        // IDs del período (consulta liviana sobre solicitudes)
        $ids = $base()
            ->when($anio > 0, fn ($query) => $query->whereRaw("EXTRACT(YEAR FROM $fechaPagoExpr) = ?", [$anio]))
            ->when($mes > 0, fn ($query) => $query->whereRaw("EXTRACT(MONTH FROM $fechaPagoExpr) = ?", [$mes]))
            ->orderByRaw("$fechaPagoExpr DESC NULLS LAST")
            ->pluck('s.id')
            ->toArray();

        if (empty($ids)) {
            $diarias = collect();
        } else {
            // Solo se consulta la vista peticiones para los IDs del período
            $diarias = DB::table('peticiones')
                ->join('solicitudes', 'peticiones.id', '=', 'solicitudes.id')
                ->leftJoin($logsConfirmado, 'logs_conf.solicitud_id', '=', 'solicitudes.id')
                ->select('peticiones.*', 'solicitudes.fecha_pago_anticipo', 'solicitudes.nota_pa', 'solicitudes.fecha_pago_completo', 'solicitudes.nota_pc', 'solicitudes.fecha_pago_saldo', 'solicitudes.nota_ps')
                ->selectRaw('COALESCE(solicitudes.fecha_pago_saldo, logs_conf.fecha_log) as fecha_pago')
                ->whereIn('peticiones.id', $ids)
                ->orderByRaw('COALESCE(solicitudes.fecha_pago_saldo, logs_conf.fecha_log) DESC NULLS LAST')
                ->get();
        }

        $this->procesarSaldos($diarias, $festivos);

        foreach ($diarias as $diario) {
            if ($diario->estado_pago !== 'CONGELADO') {
                $diario->estado_pago = 'PAGADO';
            }
        }

        return view('Solicitud.historico_saldos', compact('diarias', 'userName', 'mes', 'anio', 'aniosDisponibles', 'mesesMap'));
    }

    private function procesarSaldos($diarias, array $festivos)
    {
        $manifiestos = $diarias->pluck('razon')->filter()->unique()->toArray();

        $novedadesSums = DB::table('novedades')
            ->whereIn('manifiesto', $manifiestos)
            ->where('tipo_novedad', '!=', 'ACUERDO DE PAGO')
            ->select('manifiesto', DB::raw('SUM(valor) as total_novedades'))
            ->groupBy('manifiesto')
            ->pluck('total_novedades', 'manifiesto');

        // Acuerdos de pago trasladados desde un servicio anterior de la misma placa
        // (se descuentan del VALOR SALDO porque en Saldos solo hay paytypes distintos a CONTADO)
        $idsSaldos = $diarias->pluck('id')->filter()->toArray();
        $trasladosSums = DB::table('novedades')
            ->where('tipo_novedad', 'ACUERDO DE PAGO')
            ->whereIn('ide_aplicado', $idsSaldos)
            ->select('ide_aplicado', DB::raw('SUM(valor) as total_traslado'))
            ->groupBy('ide_aplicado')
            ->pluck('total_traslado', 'ide_aplicado')
            ->toArray();

        $congelados = DB::table('novedades')
            ->whereIn('manifiesto', $manifiestos)
            ->where('tipo_novedad', 'PENDIENTES')
            ->where('clase_novedad', 'CONGELAR')
            ->select('manifiesto')
            ->distinct()
            ->pluck('manifiesto')
            ->toArray();

        foreach ($diarias as $diario) {
            $diario->fecha_tentativa = $this->calcularFechaTentativa($diario->fecha_envio, 30, $festivos);
            $diario->total_traslado = floatval($trasladosSums[$diario->id] ?? 0);
            $diario->total_novedades = floatval($novedadesSums[$diario->razon] ?? 0) + $diario->total_traslado;
            $diario->saldo_total = floatval($diario->valor_saldo) - floatval($diario->total_novedades);
            $diario->estado_pago = in_array($diario->razon, $congelados) ? 'CONGELADO' : 'PAGAR';
        }

        return $diarias;
    }

    public function confirmarSaldos(Request $request)
    {
        $ids = $request->input('ids');

        if (empty($ids) || ! is_array($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'No se recibieron identificadores válidos.',
            ]);
        }

        try {
            $ahora = Carbon::now('America/Bogota');

            DB::table('solicitudes')->whereIn('id', $ids)->update([
                'confirmado' => 'SI',
                'fecha_pago_saldo' => $ahora->toDateString(),
            ]);

            foreach ($ids as $id) {
                DB::table('solicitudes')->where('id', $id)->update([
                    'nota_ps' => 'SALDOS MASIVOS ' . $ahora->toDateString(),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Saldos confirmados correctamente.',
            ]);
        } catch (\Exception $e) {
            Log::error('Error en confirmacion de saldos: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Hubo un error al confirmar los saldos.',
            ], 500);
        }
    }

    public function historicoPagos(Request $request)
    {
        $userName = Auth::user()->name;
        $incluidos = (['PM. ANTICIPAR', 'AM. ANTICIPAR', 'CONTADO', 'CONTADO AM.', 'CONTADO PM.', 'ANTICIPO NOCHE']);
        $excluidos = (['Servicio cancelado', 'ANULADO']);

        $fechasDisponibles = DB::table('peticiones')
            ->join('solicitudes', 'peticiones.id', '=', 'solicitudes.id')
            ->leftJoin(DB::raw("(SELECT solicitud_id, MIN(created_at)::date as fecha_llegada FROM solicitudes_logs WHERE campo = 'enviado' GROUP BY solicitud_id) as logs_envio"), 'peticiones.id', '=', 'logs_envio.solicitud_id')
            ->where('peticiones.confirmado', 'SI')
            ->whereNotNull('peticiones.razon')
            ->whereIn('peticiones.paytype', $incluidos)
            ->whereNotIn('peticiones.states', $excluidos)
            ->whereNotNull('logs_envio.fecha_llegada')
            ->select(DB::raw("EXTRACT(YEAR FROM logs_envio.fecha_llegada) as anio, EXTRACT(MONTH FROM logs_envio.fecha_llegada) as mes"))
            ->distinct()
            ->orderBy('anio', 'desc')
            ->orderBy('mes', 'desc')
            ->get();

        $mesesMap = [];
        foreach ($fechasDisponibles as $f) {
            $anioInt = (int) $f->anio;
            $mesInt = (int) $f->mes;
            if (! isset($mesesMap[$anioInt])) {
                $mesesMap[$anioInt] = [];
            }
            $mesesMap[$anioInt][] = $mesInt;
        }

        $aniosDisponibles = array_keys($mesesMap);
        rsort($aniosDisponibles);

        $ultimoAnio = $fechasDisponibles->isNotEmpty() ? (int) $fechasDisponibles->first()->anio : Carbon::now()->year;
        $ultimoMes = $fechasDisponibles->isNotEmpty() ? (int) $fechasDisponibles->first()->mes : Carbon::now()->month;

        $mes = (int) $request->input('mes', $ultimoMes);
        $anio = (int) $request->input('anio', $ultimoAnio);

        if (! isset($mesesMap[$anio]) || ! in_array($mes, $mesesMap[$anio])) {
            $anio = $ultimoAnio;
            $mes = $ultimoMes;
        }

        $mesesDisponibles = $mesesMap[$anio] ?? [];
        rsort($mesesDisponibles);

        $fechaInicio = Carbon::createFromDate($anio, $mes, 1)->startOfMonth()->toDateString();
        $fechaFin = Carbon::createFromDate($anio, $mes, 1)->endOfMonth()->toDateString();

        $diarias = DB::table('peticiones')
            ->join('solicitudes', 'peticiones.id', '=', 'solicitudes.id')
            ->leftJoin(DB::raw("(SELECT solicitud_id, MIN(created_at)::date as fecha_llegada FROM solicitudes_logs WHERE campo = 'enviado' GROUP BY solicitud_id) as logs_envio"), 'peticiones.id', '=', 'logs_envio.solicitud_id')
            ->select('peticiones.*', 'logs_envio.fecha_llegada', 'solicitudes.fecha_pago_completo', 'solicitudes.nota_pc', 'solicitudes.fecha_pago_anticipo', 'solicitudes.nota_pa', 'solicitudes.fecha_pago_saldo', 'solicitudes.nota_ps')
            ->where('peticiones.confirmado', 'SI')
            ->whereNotNull('peticiones.razon')
            ->whereIn('peticiones.paytype', $incluidos)
            ->whereNotIn('peticiones.states', $excluidos)
            ->whereBetween('logs_envio.fecha_llegada', [$fechaInicio, $fechaFin])
            ->orderBy('logs_envio.fecha_llegada', 'desc')
            ->get();

        return view('Solicitud.historico_pagos', compact('diarias', 'userName', 'mes', 'anio', 'aniosDisponibles', 'mesesMap'));
    }

    public function cuentas()
    {
        $userName = Auth::user()->name;

        $diarias = DB::table('cuentas')

            ->whereNotNull('soporte')
            ->where('verificado', true)
            ->where('pagada', false)
            ->orderBy('id', 'asc')
            ->get();

        foreach ($diarias as $diario) {
            if (! $diario->verificado) {
                $diario->estado_cuenta = 'PENDIENTE POR APROBAR';
            } elseif ($diario->verificado && ! $diario->avalado) {
                $diario->estado_cuenta = 'PENDIENTE POR VALIDAR';
            } elseif ($diario->verificado && $diario->avalado && ! $diario->pagado) {
                $diario->estado_cuenta = 'PENDIENTE POR PAGAR';
            } elseif ($diario->verificado && $diario->avalado && $diario->pagado) {
                $diario->estado_cuenta = 'CUENTA PAGADA';
            } else {
                $diario->estado_cuenta = 'DESCONOCIDO';
            }
        }

        return view('Solicitud.cuentas', compact('diarias', 'userName'));
    }

    public function historicoCuentas()
    {
        $userName = Auth::user()->name;

        $diarias = DB::table('cuentas')

            ->whereNotNull('soporte')
            ->where('verificado', true)
            ->where('pagada', true)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($diarias as $diario) {
            $diario->estado_cuenta = 'CUENTA PAGADA';
        }

        return view('Solicitud.historico_cuentas', compact('diarias', 'userName'));
    }

    public function exportarCuentasExcel()
    {
        return Excel::download(new CuentasPendientesExport, 'cuentas_pendientes.csv', \Maatwebsite\Excel\Excel::CSV);
    }

    public function exportarHistoricoCuentasExcel()
    {
        return Excel::download(new CuentasHistoricoExport, 'historico_cuentas.xlsx');
    }

    private function calcularFechaTentativa($fechaInicial, $diasHabiles, $festivos)
    {
        if (is_null($fechaInicial)) {
            return null; // O cualquier otro valor predeterminado
        }
        $fecha = Carbon::parse($fechaInicial);
        $contador = 0;

        while ($contador < $diasHabiles) {
            $fecha->addDay();
            // Excluir sábados (6), domingos (0) y festivos
            if (! $fecha->isWeekend() && ! in_array($fecha->toDateString(), $festivos)) {
                $contador++;
            }
        }

        return $fecha->toDateString();
    }

    public function pagarSaldos(Request $request)
    {
        $ids = $request->input('ids');

        if (empty($ids) || ! is_array($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'No se recibieron identificadores v├ílidos.',
            ]);
        }

        try {
            DB::table('solicitudes')->whereIn('id', $ids)->update([
                'pagado' => true,
                'fechapago' => Carbon::now('America/Bogota'),
                'userpago' => auth()->user()->name,
            ]);

            // Dispatch SMS messages via single job with internal sleep
            $peticiones = DB::table('peticiones')->whereIn('id', $ids)->get();
            Log::info("pagarSaldos: IDs recibidos=" . json_encode($ids) . ", peticiones encontradas=" . $peticiones->count());
            
            $mensajes = [];

            foreach ($peticiones as $p) {
                if (empty($p->tpagsal)) {
                    Log::warning("pagarSaldos: peticion ID={$p->id} tiene tpagsal vacio");
                    continue;
                }

                $telefono = trim($p->tpagsal);
                if (substr($telefono, 0, 1) !== '+' && strlen($telefono) == 10) {
                    $telefono = '57'.$telefono;
                }
                $telefono = str_replace('+', '', $telefono);
                Log::info("pagarSaldos: peticion ID={$p->id}, telefono={$telefono}");

                $saldo_total = floatval($p->valor_saldo) - floatval($p->deducciones);

                $val_costo = number_format(floatval($p->costo), 0, ',', '.');
                $val_anticipo = number_format(floatval($p->valor_a_pagar), 0, ',', '.');
                $val_extra = number_format(floatval($p->costo_tiposerv), 0, ',', '.');
                $val_retefuente = number_format(floatval($p->retefuente), 0, ',', '.');
                $val_reteica = number_format(floatval($p->reteica), 0, ',', '.');
                $val_seguro = number_format(floatval($p->seguro), 0, ',', '.');
                $val_deducciones = number_format(floatval($p->deducciones), 0, ',', '.');
                $val_saldototal = number_format($saldo_total, 0, ',', '.');

                $mensaje = "Estimado proveedor, GLE Colombia SAS informa que inicio un proceso de pago por concepto del saldo correspondiente al manifiesto: {$p->razon}\n\n".
                           "RESUMEN:\n".
                           "COSTO: {$val_costo}\n".
                           "ANTICIPO: {$val_anticipo}\n".
                           "EXTRA: {$val_extra}\n".
                           "RETEFUENTE: {$val_retefuente}\n".
                           "RETEICA: {$val_reteica}\n".
                           "SEGURO: {$val_seguro}\n".
                           "OTRAS DEDUCCIONES: {$val_deducciones}\n".
                           "VALOR_SALDO: {$val_saldototal}\n\n".
                           '...no responder este mensaje...';

                $mensajes[] = ['telefono' => $telefono, 'mensaje' => $mensaje];
            }

            if (! empty($mensajes)) {
                Log::info("pagarSaldos: enviando " . count($mensajes) . " mensajes al job");
                EnviarSmsPago::dispatch($mensajes, 3);
            } else {
                Log::warning("pagarSaldos: no se generaron mensajes para enviar");
            }

            return response()->json([
                'success' => true,
                'message' => 'Registros actualizados correctamente.',
            ]);
        } catch (\Exception $e) {
            Log::error('Error en pago masivo de saldos: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Hubo un error al actualizar los registros.',
            ], 500);
        }
    }

    public function pagarCuentas(Request $request)
    {
        $ids = $request->input('ids');

        if (empty($ids) || ! is_array($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'No se recibieron identificadores v├ílidos.',
            ]);
        }

        try {
            DB::table('solicitudes')->whereIn('id', $ids)->update([
                'pagada' => true,
                'fechapaga' => \Carbon\Carbon::now('America/Bogota'),
                'userpaga' => auth()->user()->name,
            ]);

            // Dispatch SMS messages via single job with internal sleep
            $peticiones = DB::table('peticiones')->whereIn('id', $ids)->get();
            Log::info("pagarCuentas: IDs recibidos=" . json_encode($ids) . ", peticiones encontradas=" . $peticiones->count());
            
            $mensajes = [];

            foreach ($peticiones as $p) {
                if (empty($p->tpagcon)) {
                    Log::warning("pagarCuentas: peticion ID={$p->id} tiene tpagcon vacio");
                    continue;
                }

                $telefono = trim($p->tpagcon);
                if (substr($telefono, 0, 1) !== '+' && strlen($telefono) == 10) {
                    $telefono = '57'.$telefono;
                }
                $telefono = str_replace('+', '', $telefono);
                Log::info("pagarCuentas: peticion ID={$p->id}, telefono={$telefono}");

                $val_cargaone = number_format(floatval($p->cargaone ?? 0), 0, ',', '.');
                $val_cargatwo = number_format(floatval($p->cargatwo ?? 0), 0, ',', '.');
                $val_standby = number_format(floatval($p->standby ?? 0), 0, ',', '.');
                $val_desplazamiento = number_format(floatval($p->costo_desplazamiento ?? 0), 0, ',', '.');

                $base = floatval($p->cargaone ?? 0) + floatval($p->cargatwo ?? 0) + floatval($p->standby ?? 0) + floatval($p->costo_desplazamiento ?? 0);
                $reteica = ($p->ica == 'SI') ? ($base * 0.00414) : 0;
                $retefuente = $base * 0.01;
                $total = $base - ($reteica + $retefuente);

                $val_reteica = number_format($reteica, 0, ',', '.');
                $val_retefuente = number_format($retefuente, 0, ',', '.');
                $val_total = number_format($total, 0, ',', '.');

                $mensaje = "Estimado proveedor, GLE Colombia SAS informa que inicio un proceso de pago por concepto de la cuenta de cobro relacionado al manifiesto: {$p->razon}\n\n".
                           "RESUMEN\n".
                           "CARGUE 1: {$val_cargaone}\n".
                           "CARGUE 2: {$val_cargatwo}\n".
                           "STANDBY: {$val_standby}\n".
                           "COSTO DESPLAZAMIENTO: {$val_desplazamiento}\n".
                           "RETEICA: {$val_reteica}\n".
                           "RETEFUENTE: {$val_retefuente}\n".
                           "VALOR TOTAL: {$val_total}\n\n".
                           '...no responder este mensaje...';

                $mensajes[] = ['telefono' => $telefono, 'mensaje' => $mensaje];
            }

            if (! empty($mensajes)) {
                Log::info("pagarCuentas: enviando " . count($mensajes) . " mensajes al job");
                EnviarSmsPago::dispatch($mensajes, 3);
            } else {
                Log::warning("pagarCuentas: no se generaron mensajes para enviar");
            }

            return response()->json([
                'success' => true,
                'message' => 'Cuentas pagadas correctamente.',
            ]);
        } catch (\Exception $e) {
            Log::error('Error en pago masivo de cuentas: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Hubo un error al actualizar las cuentas.',
            ], 500);
        }
    }

    public function archivoPlano(Request $request)
    {
        $ids = $request->input('ids');

        // Se acepta arreglo o cadena separada por comas (evita el límite max_input_vars)
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }

        if (empty($ids) || ! is_array($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Debe seleccionar al menos un registro.',
            ]);
        }

        $ids = array_values(array_unique(array_filter($ids, fn ($id) => is_numeric($id))));

        if (empty($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Debe seleccionar al menos un registro.',
            ]);
        }

        $LINE_WIDTH = 264;

        $registros = DB::table('peticiones')
            ->leftJoin('datos_bancarios', function ($join) {
                $join->on('peticiones.cpagsal', '=', 'datos_bancarios.nit')
                    ->where('datos_bancarios.estado', '=', 'ACTIVO');
            })
            ->select(
                'peticiones.id',
                'peticiones.cpagsal',
                'peticiones.pagsal',
                'peticiones.valor_saldo',
                'peticiones.deducciones',
                'datos_bancarios.tipo_documento',
                'datos_bancarios.codigo_banco',
                'datos_bancarios.numero_cuenta',
                'datos_bancarios.tipo_cuenta'
            )
            ->whereIn('peticiones.id', $ids)
            ->get()
            ->unique('id');

        // Calculate saldo_total for each record
        foreach ($registros as $reg) {
            $reg->saldo_total = intval(floatval($reg->valor_saldo) - floatval($reg->deducciones));
        }

        $fecha = Carbon::now('America/Bogota')->format('Ymd'); // e.g. 20260303
        $cantidadRegistros = $registros->count();
        $sumaTotal = $registros->sum('saldo_total');

        // ========== HEADER LINE ==========
        $header = '1';                                              // 1  - Tipo registro
        $header .= '000000';                                        // 6  - Ceros fijos
        $header .= '900614022';                                     // 9  - NIT Pagador
        $header .= 'I';                                             // 1  - Aplicacion
        $header .= str_repeat(' ', 15);                             // 15 - Espacios
        $seq = $this->obtenerSiguienteConsecutivo('SALDOS');
        $concepto = 'MS'.substr($fecha, 2).str_pad($seq, 2, '0', STR_PAD_LEFT);

        $header .= '220';                                           // 3  - Tipo de pago
        $header .= $concepto;                                       // 10 - Concepto dinámico
        $header .= $fecha;                                          // 8  - Fecha YYYYMMDD
        $header .= 'A1';                                            // 2  - Secuencia de env├¡o
        $header .= $fecha;                                          // 8  - Fecha YYYYMMDD
        $header .= str_pad($cantidadRegistros, 6, '0', STR_PAD_LEFT); // 6  - Cantidad registros
        $header .= str_pad($sumaTotal, 32, '0', STR_PAD_LEFT);       // 32 - Suma total valores
        $header .= '0018000042893';                                   // 13 - Cuenta a debitar
        $header .= 'S';                                               // 1  - Tipo cuenta
        $header = str_pad($header, $LINE_WIDTH);                      // Pad to fixed width

        $lines = [$header];

        $cleaner = function ($str) {
            $str = str_replace(["\r", "\n", "\t"], ' ', $str ?? '');
            $unwanted = ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N', 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n'];
            $str = strtr($str, $unwanted);

            return preg_replace('/[^\x20-\x7E]/', '', $str);
        };

        // ========== DETAIL LINES ==========
        foreach ($registros as $reg) {
            // Derive tipo_transaccion from tipo_cuenta
            $tipoTransaccion = '37'; // default: CUENTA DE AHORRO
            if ($reg->tipo_cuenta === 'CUENTA CORRIENTE') {
                $tipoTransaccion = '27';
            }

            $line = '6';                                                    // 1  - Tipo registro (Fijo para detalle)
            $line .= str_pad($cleaner($reg->cpagsal ?? ''), 15);                             // 15 - NIT/Cédula
            $line .= str_pad(mb_substr($cleaner($reg->pagsal ?? ''), 0, 30), 30);            // 30 - Nombre beneficiario
            $line .= '00000';                                                       // 5  - Ceros fijos
            $line .= str_pad($cleaner($reg->codigo_banco ?? '1007'), 4, '0', STR_PAD_LEFT);  // 4  - Código banco
            $line .= str_pad($cleaner($reg->numero_cuenta ?? ''), 17);                       // 17 - Número cuenta
            $line .= 'S';                                                           // 1  - Fijo
            $line .= $tipoTransaccion;                                              // 2  - Tipo transaccion
            $line .= str_pad(intval($reg->saldo_total), 15, '0', STR_PAD_LEFT);    // 15 - Valor transaccion
            $line .= '00';                                                          // 2  - Ceros fijos
            $line .= $fecha;                                                        // 8  - Fecha YYYYMMDD
            $line .= str_repeat(' ', 21);                                           // 21 - Espacios
            $line .= '100000';                                                      // 6  - Valor fijo
            $line = str_pad($line, $LINE_WIDTH);                                    // Pad to fixed width

            $lines[] = $line;
        }

        $content = implode("\r\n", $lines)."\r\n";

        return response($content, 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="BANCO.txt"');
    }

    public function archivoPlanoAnticipos(Request $request)
    {
        $ids = $request->input('ids');

        // Se acepta arreglo o cadena separada por comas (evita el límite max_input_vars)
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }

        if (empty($ids) || ! is_array($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Debe seleccionar al menos un registro.',
            ]);
        }

        $ids = array_values(array_unique(array_filter($ids, fn ($id) => is_numeric($id))));

        if (empty($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Debe seleccionar al menos un registro.',
            ]);
        }

        $LINE_WIDTH = 264;

        $registros = DB::table('peticiones')
            ->leftJoin('datos_bancarios', function ($join) {
                $join->on('peticiones.cpagant', '=', 'datos_bancarios.nit')
                    ->where('datos_bancarios.estado', '=', 'ACTIVO');
            })
            ->select(
                'peticiones.id',
                'peticiones.cpagant',
                'peticiones.pagant',
                'peticiones.valor_a_pagar',
                'datos_bancarios.tipo_documento',
                'datos_bancarios.codigo_banco',
                'datos_bancarios.numero_cuenta',
                'datos_bancarios.tipo_cuenta'
            )
            ->whereIn('peticiones.id', $ids)
            ->get()
            ->unique('id');

        // Calculate amount for each record
        foreach ($registros as $reg) {
            $reg->amount = intval(floatval($reg->valor_a_pagar));
        }

        $fecha = Carbon::now('America/Bogota')->format('Ymd'); // e.g. 20260303
        $cantidadRegistros = $registros->count();
        $sumaTotal = $registros->sum('amount');

        // ========== HEADER LINE ==========
        $header = '1';                                              // 1  - Tipo registro
        $header .= '000000';                                        // 6  - Ceros fijos
        $header .= '900614022';                                     // 9  - NIT Pagador
        $header .= 'I';                                             // 1  - Aplicacion
        $header .= str_repeat(' ', 15);                             // 15 - Espacios
        $seq = $this->obtenerSiguienteConsecutivo('ANTICIPOS');
        $concepto = 'MA'.substr($fecha, 2).str_pad($seq, 2, '0', STR_PAD_LEFT);

        $header .= '220';                                           // 3  - Tipo de pago
        $header .= $concepto;                                       // 10 - Concepto dinámico
        $header .= $fecha;                                          // 8  - Fecha YYYYMMDD
        $header .= 'A1';                                            // 2  - Secuencia de env├¡o
        $header .= $fecha;                                          // 8  - Fecha YYYYMMDD
        $header .= str_pad($cantidadRegistros, 6, '0', STR_PAD_LEFT); // 6  - Cantidad registros
        $header .= str_pad($sumaTotal, 32, '0', STR_PAD_LEFT);       // 32 - Suma total valores
        $header .= '0018000042893';                                   // 13 - Cuenta a debitar
        $header .= 'S';                                               // 1  - Tipo cuenta
        $header = str_pad($header, $LINE_WIDTH);                      // Pad to fixed width

        $lines = [$header];

        $cleaner = function ($str) {
            $str = str_replace(["\r", "\n", "\t"], ' ', $str ?? '');
            $unwanted = ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N', 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n'];
            $str = strtr($str, $unwanted);

            return preg_replace('/[^\x20-\x7E]/', '', $str);
        };

        // ========== DETAIL LINES ==========
        foreach ($registros as $reg) {
            // Derive tipo_transaccion from tipo_cuenta
            $tipoTransaccion = '37'; // default: CUENTA DE AHORRO
            if ($reg->tipo_cuenta === 'CUENTA CORRIENTE') {
                $tipoTransaccion = '27';
            }

            $line = '6';                                                    // 1  - Tipo registro (Fijo para detalle)
            $line .= str_pad($cleaner($reg->cpagant ?? ''), 15);                             // 15 - NIT/Cédula
            $line .= str_pad(mb_substr($cleaner($reg->pagant ?? ''), 0, 30), 30);            // 30 - Nombre beneficiario
            $line .= '00000';                                                       // 5  - Ceros fijos
            $line .= str_pad($cleaner($reg->codigo_banco ?? '1007'), 4, '0', STR_PAD_LEFT);  // 4  - Código banco
            $line .= str_pad($cleaner($reg->numero_cuenta ?? ''), 17);                       // 17 - Número cuenta
            $line .= 'S';                                                           // 1  - Fijo
            $line .= $tipoTransaccion;                                              // 2  - Tipo transaccion
            $line .= str_pad(intval($reg->amount), 15, '0', STR_PAD_LEFT);         // 15 - Valor transaccion
            $line .= '00';                                                          // 2  - Ceros fijos
            $line .= $fecha;                                                        // 8  - Fecha YYYYMMDD
            $line .= str_repeat(' ', 21);                                           // 21 - Espacios
            $line .= '100000';                                                      // 6  - Valor fijo
            $line = str_pad($line, $LINE_WIDTH);                                    // Pad to fixed width

            $lines[] = $line;
        }

        $content = implode("\r\n", $lines)."\r\n";

        return response($content, 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="BANCO.txt"');
    }

    public function archivoPlanoCuentas(Request $request)
    {
        $ids = $request->input('ids');

        // Se acepta arreglo o cadena separada por comas (evita el límite max_input_vars)
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }

        if (empty($ids) || ! is_array($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Debe seleccionar al menos un registro.',
            ]);
        }

        $ids = array_values(array_unique(array_filter($ids, fn ($id) => is_numeric($id))));

        if (empty($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Debe seleccionar al menos un registro.',
            ]);
        }

        $LINE_WIDTH = 264;

        $registros = DB::table('peticiones')
            ->leftJoin('datos_bancarios', function ($join) {
                $join->on('peticiones.cpagcon', '=', 'datos_bancarios.nit')
                    ->where('datos_bancarios.estado', '=', 'ACTIVO');
            })
            ->select(
                'peticiones.id',
                'peticiones.cpagcon',
                'peticiones.pagcon',
                'peticiones.cargaone',
                'peticiones.cargatwo',
                'peticiones.standby',
                'peticiones.costo_desplazamiento',
                'peticiones.ica',
                'datos_bancarios.tipo_documento',
                'datos_bancarios.codigo_banco',
                'datos_bancarios.numero_cuenta',
                'datos_bancarios.tipo_cuenta'
            )
            ->whereIn('peticiones.id', $ids)
            ->get()
            ->unique('id');

        // Calculate amount for each record
        foreach ($registros as $reg) {
            $base = floatval($reg->cargaone ?? 0) + floatval($reg->cargatwo ?? 0) + floatval($reg->standby ?? 0) + floatval($reg->costo_desplazamiento ?? 0);
            $reteica = ($reg->ica == 'SI') ? ($base * 0.00414) : 0;
            $retefuente = $base * 0.01;
            $total = $base - ($reteica + $retefuente);
            $reg->amount = intval($total);
        }

        $fecha = \Carbon\Carbon::now('America/Bogota')->format('Ymd');
        $cantidadRegistros = $registros->count();
        $sumaTotal = $registros->sum('amount');

        // ========== HEADER LINE ==========
        $header = '1';                                              // 1  - Tipo registro
        $header .= '000000';                                        // 6  - Ceros fijos
        $header .= '900614022';                                     // 9  - NIT Pagador
        $header .= 'I';                                             // 1  - Aplicacion
        $header .= str_repeat(' ', 15);                             // 15 - Espacios
        $seq = $this->obtenerSiguienteConsecutivo('CUENTAS');
        $concepto = 'MC'.substr($fecha, 2).str_pad($seq, 2, '0', STR_PAD_LEFT);

        $header .= '220';                                           // 3  - Tipo de pago
        $header .= $concepto;                                       // 10 - Concepto dinámico
        $header .= $fecha;                                          // 8  - Fecha YYYYMMDD
        $header .= 'A1';                                            // 2  - Secuencia de env├¡o
        $header .= $fecha;                                          // 8  - Fecha YYYYMMDD
        $header .= str_pad($cantidadRegistros, 6, '0', STR_PAD_LEFT); // 6  - Cantidad registros
        $header .= str_pad($sumaTotal, 32, '0', STR_PAD_LEFT);       // 32 - Suma total valores
        $header .= '0018000042893';                                   // 13 - Cuenta a debitar
        $header .= 'S';                                               // 1  - Tipo cuenta
        $header = str_pad($header, $LINE_WIDTH);                      // Pad to fixed width

        $lines = [$header];

        $cleaner = function ($str) {
            $str = str_replace(["\r", "\n", "\t"], ' ', $str ?? '');
            $unwanted = ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N', 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n'];
            $str = strtr($str, $unwanted);

            return preg_replace('/[^\x20-\x7E]/', '', $str);
        };

        // ========== DETAIL LINES ==========
        foreach ($registros as $reg) {
            $tipoTransaccion = '37'; // default: CUENTA DE AHORRO
            if ($reg->tipo_cuenta === 'CUENTA CORRIENTE') {
                $tipoTransaccion = '27';
            }

            $line = '6';                                                    // 1  - Tipo registro (Fijo para detalle)
            $line .= str_pad($cleaner($reg->cpagcon ?? ''), 15);                             // 15 - NIT/Cédula
            $line .= str_pad(mb_substr($cleaner($reg->pagcon ?? ''), 0, 30), 30);            // 30 - Nombre beneficiario
            $line .= '00000';                                                       // 5  - Ceros fijos
            $line .= str_pad($cleaner($reg->codigo_banco ?? '1007'), 4, '0', STR_PAD_LEFT);  // 4  - Código banco
            $line .= str_pad($cleaner($reg->numero_cuenta ?? ''), 17);                       // 17 - Número cuenta
            $line .= 'S';                                                           // 1  - Fijo
            $line .= $tipoTransaccion;                                              // 2  - Tipo transaccion
            $line .= str_pad(intval($reg->amount), 15, '0', STR_PAD_LEFT);         // 15 - Valor transaccion
            $line .= '00';                                                          // 2  - Ceros fijos
            $line .= $fecha;                                                        // 8  - Fecha YYYYMMDD
            $line .= str_repeat(' ', 21);                                           // 21 - Espacios
            $line .= '100000';                                                      // 6  - Valor fijo
            $line = str_pad($line, $LINE_WIDTH);                                    // Pad to fixed width

            $lines[] = $line;
        }

        $content = implode("\r\n", $lines)."\r\n";

        return response($content, 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="BANCO.txt"');
    }

    public function descargarPdf(Request $request)
    {
        $ids = $request->input('ids');

        // Se acepta arreglo o cadena separada por comas (evita el límite max_input_vars)
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }

        if (empty($ids) || ! is_array($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Debe seleccionar al menos un registro.',
            ]);
        }

        $ids = array_values(array_unique(array_filter($ids, fn ($id) => is_numeric($id))));

        if (empty($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Debe seleccionar al menos un registro.',
            ]);
        }

        $registros = DB::table('cuentas')
            ->whereIn('id', $ids)
            ->get();

        if (count($registros) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontraron registros.',
            ]);
        }

        if (count($registros) === 1) {
            // Caso 1: Un solo registro, descargar PDF con nombre de guia - asociado
            $r = $registros[0];
            $filename = "{$r->guia}-{$r->pagcon}.pdf";
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('Solicitud.formato-pdf', ['registros' => [$r]]);

            return $pdf->download($filename);
        } else {
            // Caso 2: Múltiples registros, empaquetar en un archivo .zip al vuelo
            $zip = new \ZipArchive();

            // Obtener la fecha_envio del primer registro para la parte yymmdd
            $fechaEnvio = $registros[0]->fecha_envio;
            $fechaBase = \Carbon\Carbon::parse($fechaEnvio)->format('ymd');
            $horaActual = \Carbon\Carbon::now('America/Bogota')->format('His');
            $zipName = $fechaBase.$horaActual.'.zip';
            $zipPath = storage_path('app/'.$zipName);

            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                foreach ($registros as $r) {
                    $filename = "{$r->guia}-{$r->pagcon}.pdf";
                    $pdfContent = \Barryvdh\DomPDF\Facade\Pdf::loadView('Solicitud.formato-pdf', ['registros' => [$r]])->output();
                    $zip->addFromString($filename, $pdfContent);
                }
                $zip->close();

                return response()->download($zipPath)->deleteFileAfterSend(true);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo generar el archivo ZIP.',
                ]);
            }
        }
    }

    public function diario()
    {
        return Excel::download(new DiariosExport, 'diario.xlsx');
    }

    public function diaria()
    {
        return Excel::download(new DiariasExport, 'diarias.xlsx');
    }

    public function adelanto(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin = $request->input('fecha_fin');

        $esFechaValida = fn ($valor) => $valor && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor);

        if (! $esFechaValida($fechaInicio)) {
            $fechaInicio = Carbon::now('America/Bogota')->subMonths(2)->startOfMonth()->toDateString();
        }
        if (! $esFechaValida($fechaFin)) {
            $fechaFin = Carbon::now('America/Bogota')->endOfMonth()->toDateString();
        }
        if ($fechaInicio > $fechaFin) {
            [$fechaInicio, $fechaFin] = [$fechaFin, $fechaInicio];
        }

        $buscar = trim((string) $request->input('buscar'));

        $filename = 'anticipos_'.$fechaInicio.'_'.$fechaFin.'.csv';

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename='.$filename,
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $incluidos = ['PM. ANTICIPAR', 'AM. ANTICIPAR', 'CONTADO', 'CONTADO AM.', 'CONTADO PM.', 'ANTICIPO NOCHE'];
        $excluidos = ['Servicio cancelado', 'ANULADO'];
        $festivos = DB::table('festivos')->pluck('festivo')->toArray();

        $callback = function () use ($incluidos, $excluidos, $festivos, $fechaInicio, $fechaFin, $buscar) {
            $file = fopen('php://output', 'w');

            // Add UTF-8 BOM for Excel compatibility (essential for Spanish characters)
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($file, [
                'ID', 'FECHA CARGUE', 'FACTURA', 'MANIFIESTO', 'MEDIO DE PAGO', 'ESTADO', 'CLIENTE', 'ORIGEN', 'DESTINO', 'PLACA',
                'CONDUCTOR', 'PAGAR_ANTICIPO_A', 'CEDULA_ANTICIPO', 'PAGAR_SALDO_A', 'CEDULA_SALDO', 'PAGAR_CONTADO_A', 'CEDULA_CONTADO',
                'FACT ELECTRONICA', 'TIPO VEHICULO', 'COSTO', 'EXTRA', 'PAGO COMPLETO', 'VALOR A PAGAR', 'RETEFUENTE', 'RETEICA', 'SEGURO',
                'ANTICIPO', 'ESTADO ANTICIPO', 'VALOR SALDO', 'OTRAS DEDUCCIONES', 'SALDO TOTAL', 'ESTADO SALDO', 'RECIBIDO CUMPLIDO',
                'TIPO PAGO', 'FECHA ENVIO CUMPLIDO', 'FECHA TENTATIVA', 'ENVIADO', 'NOTAS DEDUCCIONES',
            ], ';');

            DB::table('peticiones')
                ->select(
                    'id', 'fecha_cargue', 'factura', 'razon', 'paytype', 'state', 'cliente', 'origen', 'destino', 'placa', 'conductor',
                    'pagant', 'cpagant', 'pagsal', 'cpagsal', 'pagcon', 'cpagcon', 'facele', 'tipo_vehiculo', 'costo', 'costo_tiposerv',
                    'pago_completo', 'valor_a_pagar', 'retefuente', 'reteica', 'seguro', 'anticipo', 'estado_anticipo', 'valor_saldo',
                    'deducciones', 'saldo_total', 'estado_saldo', 'recibido_cumplido', 'tipo_pago', 'fecha_envio', 'fenv_cumplido', 'enviado', 'notasded'
                )
                ->whereNotNull('razon')
                ->where('costo', '>', 0)
                ->whereIn('paytype', $incluidos)
                ->whereNotIn('states', $excluidos)
                ->whereBetween('fecha_cargue', [$fechaInicio, $fechaFin])
                ->when($buscar !== '', fn ($q) => $this->aplicarFiltroBusquedaAnticipo($q, $buscar))
                ->orderBy('fecha_cargue', 'desc')
                ->chunk(2000, function ($records) use ($file, $festivos) {
                    foreach ($records as $record) {
                        fputcsv($file, [
                            $record->id,
                            $record->fecha_cargue,
                            $record->factura,
                            $record->razon,
                            $record->paytype,
                            $record->state,
                            $record->cliente,
                            $record->origen,
                            $record->destino,
                            $record->placa,
                            $record->conductor,
                            $record->pagant,
                            $record->cpagant,
                            $record->pagsal,
                            $record->cpagsal,
                            $record->pagcon,
                            $record->cpagcon,
                            $record->facele,
                            $record->tipo_vehiculo,
                            $record->costo,
                            $record->costo_tiposerv,
                            $record->pago_completo,
                            $record->valor_a_pagar,
                            $record->retefuente,
                            $record->reteica,
                            $record->seguro,
                            $record->anticipo,
                            $record->estado_anticipo,
                            $record->valor_saldo,
                            $record->deducciones,
                            $record->saldo_total,
                            $record->estado_saldo,
                            $record->recibido_cumplido,
                            $record->tipo_pago,
                            $record->fenv_cumplido,
                            $this->calcularFechaTentativa($record->fenv_cumplido, 30, $festivos),
                            $record->enviado,
                            $record->notasded,
                        ], ';');
                    }
                });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function estatus(Request $request)
    {
        $year = $request->input('year');
        $month = $request->input('month');

        // Validar año
        if (! $year || ! is_numeric($year)) {
            return redirect()->back()->withErrors(['year' => 'A├▒o inv├ílido']);
        }

        // Validar mes (puede ser n├║mero o "todos")
        if ($month !== 'todos' && (! is_numeric($month) || $month < 1 || $month > 12)) {
            return redirect()->back()->withErrors(['month' => 'Mes inv├ílido']);
        }

        // Generar nombre de archivo
        if ($month === 'todos') {
            $filename = 'estatus_'.$year.'_completo.xlsx';
        } else {
            $filename = 'estatus_'.$year.'_'.str_pad($month, 2, '0', STR_PAD_LEFT).'.xlsx';
        }

        $facturar = in_array($request->input('facturar'), ['SI', 'NO'], true) ? $request->input('facturar') : null;

        $verInfoestatusCompleto = $this->usuarioVeInfoestatusCompleto();

        // Descargar usando el Export modificado
        return Excel::download(new EstatusExport($year, $month, $facturar, $verInfoestatusCompleto), $filename);
    }

    public function prefacturas(Request $request)
    {
        $year = $request->input('year');
        $month = $request->input('month');

        // Validar que el formato sea correcto
        if (! $year || ! $month || ! is_numeric($year) || ! is_numeric($month)) {
            return redirect()->back()->withErrors(['year' => 'Año o mes inválido']);
        }

        // Verificar que los valores sean válidos
        if (! checkdate((int) $month, 1, (int) $year)) {
            return redirect()->back()->withErrors(['month' => 'Fecha inválida']);
        }

        // Generar el nombre del archivo din├ímicamente
        $filename = 'prefactura_'.$year.'_'.str_pad($month, 2, '0', STR_PAD_LEFT).'.xlsx';

        // Descargar el archivo usando los par├ímetros
        return Excel::download(new PrefacturasExport($year, $month), $filename);
    }

    public function prefacturasOriginal(Request $request)
    {
        $year = $request->input('year');
        $month = $request->input('month');

        // Validar que el formato sea correcto
        if (! $year || ! $month || ! is_numeric($year) || ! is_numeric($month)) {
            return redirect()->back()->withErrors(['year' => 'Año o mes inválido']);
        }

        // Verificar que los valores sean válidos
        if (! checkdate((int) $month, 1, (int) $year)) {
            return redirect()->back()->withErrors(['month' => 'Fecha inválida']);
        }

        // Generar el nombre del archivo din├ímicamente
        $filename = 'prefactura_completa_'.$year.'_'.str_pad($month, 2, '0', STR_PAD_LEFT).'.xlsx';

        // Descargar el archivo usando los par├ímetros
        return Excel::download(new PrefacturasExportOriginal($year, $month), $filename);
    }

    public function historico(Request $request)
    {
        // ├Ültimo a├▒o/mes disponibles en infoestatus (PostgreSQL)
        $ultimoRegistro = DB::table('infoestatus')
            ->selectRaw('EXTRACT(YEAR FROM fecha_cargue::timestamp) AS year, EXTRACT(MONTH FROM fecha_cargue::timestamp) AS month')
            ->orderBy('fecha_cargue', 'desc')
            ->first();

        $defaultYear = isset($ultimoRegistro->year) ? (int) $ultimoRegistro->year : Carbon::now()->year;
        $defaultMonth = isset($ultimoRegistro->month) ? (int) $ultimoRegistro->month : Carbon::now()->month;

        $year = (int) $request->input('year', $defaultYear);
        $month = (int) $request->input('month', $defaultMonth);

        $incluidos = ['Servicio finalizado', 'Servicio cancelado'];

        $query = DB::table('peticiones')
            ->whereIn('states', $incluidos)
            ->whereRaw('EXTRACT(YEAR FROM fecha_cargue::timestamp) = ?', [$year])
            ->whereRaw('EXTRACT(MONTH FROM fecha_cargue::timestamp) = ?', [$month]);

        // Filtro cuenta de cobro
        $cuentaDeCobro = $request->input('cuenta_de_cobro');
        if ($cuentaDeCobro == 'SI') {
            $query->whereNotNull('soporte');
        } elseif ($cuentaDeCobro == 'NO') {
            $query->whereNull('soporte');
        }

        $diarias = $query->orderBy('fecha_cargue', 'desc')->get();

        $idsHistorico = $diarias->pluck('id')->filter()->toArray();
        $faltantePorIde = [];
        if (! empty($idsHistorico)) {
            $faltantePorIde = DB::table('novedades')
                ->whereIn('ide', $idsHistorico)
                ->where('valor_faltante', '>', 0)
                ->where('tipo_novedad', '!=', 'ACUERDO DE PAGO')
                ->select('ide', DB::raw('SUM(valor_faltante) as total_faltante'))
                ->groupBy('ide')
                ->pluck('total_faltante', 'ide')
                ->toArray();
        }
        $viajeCanceladoIds = DB::table('novedades')
            ->whereIn('ide', $idsHistorico)
            ->where('tipo_novedad', 'VIAJE CANCELADO')
            ->where('valor_faltante', '>', 0)
            ->pluck('ide')
            ->unique()
            ->toArray();
        foreach ($diarias as $diario) {
            $diario->total_faltante = $faltantePorIde[$diario->id] ?? 0;
            $diario->tiene_viaje_cancelado = in_array($diario->id, $viajeCanceladoIds);
        }

        $years = DB::table('peticiones')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM fecha_cargue::timestamp) AS year')
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->map(fn ($y) => (int) $y);

        $months = DB::table('peticiones')
            ->selectRaw('DISTINCT EXTRACT(MONTH FROM fecha_cargue::timestamp) AS month')
            ->whereRaw('EXTRACT(YEAR FROM fecha_cargue::timestamp) = ?', [$year])
            ->orderBy('month', 'asc')
            ->pluck('month')
            ->map(fn ($m) => (int) $m);

        $festivos = DB::table('festivos')->pluck('festivo')->toArray();
        $verCostoFleteSoloLectura = $this->usuarioCostoFleteSoloLectura()
            && ! auth()->user()->can('costos')
            && ! auth()->user()->can('solicitud.despacho');

        return view('Solicitud.historico', compact('diarias', 'years', 'months', 'year', 'month', 'festivos', 'verCostoFleteSoloLectura'));
    }

    public function prefactura(Request $request)
    {
        $ultimoRegistro = DB::table('infoestatus')
            ->selectRaw('EXTRACT(YEAR FROM fecha_cargue::timestamp) AS year, EXTRACT(MONTH FROM fecha_cargue::timestamp) AS month')
            ->orderBy('fecha_cargue', 'desc')
            ->first();

        $defaultYear = isset($ultimoRegistro->year) ? (int) $ultimoRegistro->year : Carbon::now()->year;
        $defaultMonth = isset($ultimoRegistro->month) ? (int) $ultimoRegistro->month : Carbon::now()->month;

        $year = (int) $request->input('year', $defaultYear);
        $month = (int) $request->input('month', $defaultMonth);

        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        $diarias = DB::table('infoestatus')
            ->where('facturar', 'SI')
            ->whereBetween('fecha_cargue', [$startDate, $endDate])
            ->orderBy('fecha_cargue', 'desc')
            ->get();

        $years = DB::table('infoestatus')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM fecha_cargue::timestamp) AS year')
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->map(fn ($y) => (int) $y);

        $months = DB::table('infoestatus')
            ->selectRaw('DISTINCT EXTRACT(MONTH FROM fecha_cargue::timestamp) AS month')
            ->whereBetween('fecha_cargue', [sprintf('%04d-01-01', $year), sprintf('%04d-12-31', $year)])
            ->orderBy('month', 'asc')
            ->pluck('month')
            ->map(fn ($m) => (int) $m);

        $fechasDisponibles = DB::table('infoestatus')
            ->selectRaw('EXTRACT(YEAR FROM fecha_cargue::timestamp) as year, EXTRACT(MONTH FROM fecha_cargue::timestamp) as month')
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->get();

        $availableDates = [];
        foreach ($fechasDisponibles as $fecha) {
            $y = (int) $fecha->year;
            $m = (int) $fecha->month;
            $availableDates[$y][] = [
                'val' => str_pad($m, 2, '0', STR_PAD_LEFT),
                'label' => \Carbon\Carbon::create()->month($m)->translatedFormat('F'),
            ];
        }

        return view('Solicitud.prefactura', compact('diarias', 'years', 'months', 'year', 'month', 'availableDates'));
    }

    public function infoestatus()
    {
        $services = DB::table('servicios')->orderBy('nombre')->get();
        $servicios = $services->map(function ($service) {
            return ['value' => $service->nombre, 'text' => $service->nombre];
        })->prepend(['value' => '', 'text' => '']);
        $carriages = DB::table('transportadoras')->orderBy('nombre')->get();
        $autos = $carriages->map(function ($carriage) {
            return ['value' => $carriage->nombre, 'text' => $carriage->nombre];
        })->prepend(['value' => '', 'text' => '']);
        $causes = DB::table('causales')->orderBy('nombre')->get();
        $causales = $causes->map(function ($cause) {
            return ['value' => $cause->nombre, 'text' => $cause->nombre];
        });

        $startOfLastMonth = Carbon::now()->subMonth(3)->startOfMonth()->toDateString(); // Inicio del mes anterior
        $endOfCurrentMonth = Carbon::now()->endOfMonth()->toDateString(); // Fin del mes actual
        $diarias = DB::table('infoestatus')->where('facturar', 'NO')->whereBetween('fecha_cargue', [$startOfLastMonth, $endOfCurrentMonth])->orderBy('fecha_cargue', 'desc')->get();

        // Novedades por solicitud (id) y detección de la fila principal (la que tiene costo_flete > 0)
        $idsPagina = $diarias->pluck('id')->filter()->unique()->toArray();
        $novedadesSums = [];
        $faltanteSums = [];
        $ajustesNovedades = [];
        $pagoCompletoPorId = [];
        if (! empty($idsPagina)) {
            $novedadesSums = DB::table('novedades')
                ->whereIn('ide', $idsPagina)
                ->where('tipo_novedad', '!=', 'ACUERDO DE PAGO')
                ->select('ide', DB::raw('SUM(valor) as total_novedades'))
                ->groupBy('ide')
                ->pluck('total_novedades', 'ide')
                ->toArray();

            // Faltante por solicitud (lo que quedó como deuda)
            $faltanteSums = DB::table('novedades')
                ->whereIn('ide', $idsPagina)
                ->where('valor_faltante', '>', 0)
                ->where('tipo_novedad', '!=', 'ACUERDO DE PAGO')
                ->select('ide', DB::raw('SUM(valor_faltante) as total_faltante'))
                ->groupBy('ide')
                ->pluck('total_faltante', 'ide')
                ->toArray();

            // Ajuste de novedades al COSTO TOTAL (solo aplica cuando el pago NO está completo)
            $ajustesNovedades = DB::table('novedades')
                ->whereIn('ide', $idsPagina)
                ->whereIn('tipo_novedad', [
                    'AUXILIARES',
                    'PUNTO NO CARGADO',
                    'TRANSBORDO',
                    'TIPOLOGIA DE VEHICULO',
                    'AVERIA',
                    'DAÑO A TERCEROS',
                    'ESCOLTA Y CANDADO SATELITAL',
                    'HURTO',
                    'PENALIZACIONES',
                    'PUNTO ADICIONAL',
                ])
                ->select('ide', DB::raw("SUM(CASE WHEN tipo_novedad = 'PUNTO ADICIONAL' THEN valor ELSE -valor END) as ajuste"))
                ->groupBy('ide')
                ->pluck('ajuste', 'ide')
                ->toArray();

            // paytype y confirmado para saber si el pago ya se realizó completo
            $solicitudesInfo = DB::table('solicitudes')
                ->whereIn('id', $idsPagina)
                ->select('id', 'paytype', 'confirmado')
                ->get();

            foreach ($solicitudesInfo as $s) {
                $paytype = $s->paytype ?? '';
                $pagoCompletoPorId[$s->id] = in_array($paytype, ['CONTADO', 'CONTADO AM.', 'CONTADO PM.'])
                    || ($s->confirmado === 'SI');
            }
        }

        $principalPorId = [];
        foreach ($diarias as $d) {
            $id = $d->id;
            $tieneCosto = floatval($d->costo_flete) > 0;
            if (! isset($principalPorId[$id])) {
                $principalPorId[$id] = ['guia' => $d->guia, 'tiene_costo' => $tieneCosto];
            } elseif ($tieneCosto && ! $principalPorId[$id]['tiene_costo']) {
                $principalPorId[$id] = ['guia' => $d->guia, 'tiene_costo' => true];
            }
        }

        foreach ($diarias as $diario) {
            $esPrincipal = ($principalPorId[$diario->id]['guia'] ?? null) === $diario->guia;
            $diario->es_principal = $esPrincipal;
            $diario->total_novedades = $esPrincipal ? ($novedadesSums[$diario->id] ?? 0) : 0;
            $diario->total_faltante = $esPrincipal ? ($faltanteSums[$diario->id] ?? 0) : 0;

            // Si el pago NO está completo, la novedad se descuenta del COSTO TOTAL.
            // Si ya está completo, el valor fue a faltante y no se descuenta aquí.
            if ($esPrincipal && ! ($pagoCompletoPorId[$diario->id] ?? false)) {
                $diario->costo_total = floatval($diario->costo_total) + floatval($ajustesNovedades[$diario->id] ?? 0);
            }
        }

        // Obtener Años y Meses disponibles para el filtro
        $fechasDisponibles = DB::table('infoestatus')
            ->selectRaw('EXTRACT(YEAR FROM fecha_cargue::timestamp) as year, EXTRACT(MONTH FROM fecha_cargue::timestamp) as month')
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->get();
        // Estructurar datos: [ 2024 => [1, 2, ...], 2023 => [12, 11, ...] ]
        $availableDates = [];
        foreach ($fechasDisponibles as $fecha) {
            $year = (int) $fecha->year;
            $month = (int) $fecha->month;
            $availableDates[$year][] = $month;
        }

        $emailUsuario = strtolower((string) (auth()->user()?->email ?? ''));
        $verInfoestatusCompleto = $this->usuarioVeInfoestatusCompleto();

        $puedeEditarDestino = $emailUsuario === 'magaly.gil@glecolombia.com';
        $municipiosOpciones = [];

        if ($puedeEditarDestino) {
            $municipiosOpciones = DB::table('municipios')
                ->selectRaw('UPPER(municipio) as municipio')
                ->orderBy('municipio')
                ->get()
                ->map(function ($municipio) {
                    return ['value' => $municipio->municipio, 'text' => $municipio->municipio];
                });
        }

        return view('Solicitud.infoestatus', compact('diarias', 'servicios', 'autos', 'causales', 'availableDates', 'puedeEditarDestino', 'municipiosOpciones', 'verInfoestatusCompleto'));
    }

    public function congelado(Request $request)
    {
        $years = DB::table('infoestatus')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM fecha_cargue::timestamp) AS year')
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->map(fn ($y) => (int) $y);

        $defaultYear = $years->first() ?: Carbon::now()->year;
        $year = (int) $request->input('year', $defaultYear);

        $months = DB::table('infoestatus')
            ->selectRaw('DISTINCT EXTRACT(MONTH FROM fecha_cargue::timestamp) AS month')
            ->whereBetween('fecha_cargue', [sprintf('%04d-01-01', $year), sprintf('%04d-12-31', $year)])
            ->orderBy('month', 'asc')
            ->pluck('month')
            ->map(fn ($m) => (int) $m);

        $requestedMonth = $request->input('month');
        if ($requestedMonth && $months->contains((int) $requestedMonth)) {
            $month = (int) $requestedMonth;
        } else {
            $month = $months->last() ?: Carbon::now()->month;
        }

        $search = $request->input('search');
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        $query = DB::table('infoestatus')
            ->where('facturar', 'SI')
            ->whereBetween('fecha_cargue', [$startDate, $endDate]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereRaw('id::text ILIKE ?', ["%$search%"])
                    ->orWhere('guia', 'ILIKE', "%$search%")
                    ->orWhere('cliente', 'ILIKE', "%$search%")
                    ->orWhere('razon', 'ILIKE', "%$search%")
                    ->orWhere('radicado', 'ILIKE', "%$search%");
            });
        }

        $diarias = $query->orderBy('fecha_cargue', 'desc')
            ->paginate(200)
            ->appends($request->all());

        // Novedades por solicitud (id) y detección de la fila principal (la que tiene costo_flete > 0)
        $idsPagina = $diarias->pluck('id')->filter()->unique()->toArray();
        $novedadesSums = [];
        if (! empty($idsPagina)) {
            $novedadesSums = DB::table('novedades')
                ->whereIn('ide', $idsPagina)
                ->where('tipo_novedad', '!=', 'ACUERDO DE PAGO')
                ->select('ide', DB::raw('SUM(valor) as total_novedades'))
                ->groupBy('ide')
                ->pluck('total_novedades', 'ide')
                ->toArray();
        }

        $principalPorId = [];
        foreach ($diarias as $d) {
            $id = $d->id;
            $tieneCosto = floatval($d->costo_flete) > 0;
            if (! isset($principalPorId[$id])) {
                $principalPorId[$id] = ['guia' => $d->guia, 'tiene_costo' => $tieneCosto];
            } elseif ($tieneCosto && ! $principalPorId[$id]['tiene_costo']) {
                $principalPorId[$id] = ['guia' => $d->guia, 'tiene_costo' => true];
            }
        }

        foreach ($diarias as $diario) {
            $esPrincipal = ($principalPorId[$diario->id]['guia'] ?? null) === $diario->guia;
            $diario->es_principal = $esPrincipal;
            $diario->total_novedades = $esPrincipal ? ($novedadesSums[$diario->id] ?? 0) : 0;
        }

        $services = DB::table('servicios')->orderBy('nombre')->get();
        $servicios = $services->map(function ($service) {
            return ['value' => $service->nombre, 'text' => $service->nombre];
        });

        $carriages = DB::table('transportadoras')->orderBy('nombre')->get();
        $autos = $carriages->map(function ($carriage) {
            return ['value' => $carriage->nombre, 'text' => $carriage->nombre];
        })->prepend(['value' => '', 'text' => '']);

        $causes = DB::table('causales')->orderBy('nombre')->get();
        $causales = $causes->map(function ($cause) {
            return ['value' => $cause->nombre, 'text' => $cause->nombre];
        });

        return view('Solicitud.congelado', compact(
            'diarias',
            'servicios',
            'autos',
            'causales',
            'years',
            'months',
            'year',
            'month'
        ));
    }

    public function procesarArchivos(Request $request)
    {
        // Clientes permitidos para carga manual
        $clientesPermitidos = [
            'DERCO COLOMBIA SAS',
            'INCHCAPE COLOMBIA S A S',
            'METROKIA S.A.',
            'ASAP CONCEPTOS PROMOCIONALES DE MARKETING SAS',
            'SIMONIZ SA',
            'GRUPO LOGISTICO ESPECIALIZADO',
            'AUTOMOTORES COMERCIALES AUTOCOM S.A',
            'DISCOLPARTES S.A.S.',
            'DISTRIBUIDORA TOYOTA SAS',
            'DISTRIBUIDORA NISSAN S.A',
            'ARMCOL S.A.S.',			
			'EQUIPOS TOYAMA DE COLOMBIA SAS'
        ];

        // Primero definir la función de limpieza fuera del scope
        $limpiarTexto = function ($texto) {
            if (is_null($texto) || ! is_string($texto)) {
                return $texto;
            }

            // Convertir a UTF-8 si no lo está
            if (! mb_check_encoding($texto, 'UTF-8')) {
                $texto = mb_convert_encoding($texto, 'UTF-8', 'UTF-8');
            }

            // Lista de caracteres problemáticos comunes
            $caracteresProblema = [
                "\xE2\x80\x8B", // Zero Width Space
                "\xE2\x80\x8C", // Zero Width Non-Joiner
                "\xE2\x80\x8D", // Zero Width Joiner
                "\xEF\xBB\xBF", // BOM
                "\xE2\x80\xA8", // Line Separator
                "\xE2\x80\xA9", // Paragraph Separator
                "\xC2\xA0",     // Non-breaking space
            ];

            foreach ($caracteresProblema as $caracter) {
                $texto = str_replace($caracter, ' ', $texto);
            }

            // Eliminar caracteres de control (excepto tab y newline)
            $texto = preg_replace('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u', '', $texto);

            // Normalizar espacios múltiples
            $texto = preg_replace('/\s+/', ' ', $texto);

            return trim($texto);
        };

        $fields = [
            'archivo' => 'required|max:10000|mimes:xlsx',
        ];
        $message = [
            'archivo.required' => 'El archivo es requerido',
        ];
        $this->validate($request, $fields, $message);

        $archivo = $request->file('archivo');
        $datosArchivo = Excel::toArray([], $archivo);
        $filasEstatus = array_slice($datosArchivo[0], 1);

        // Agrupar las filas por ID
        $filasPorId = array_reduce($filasEstatus, function ($carry, $fila) {
            $id = $fila[0];
            if (! isset($carry[$id])) {
                $carry[$id] = [];
            }
            $carry[$id][] = $fila;

            return $carry;
        }, []);

        $datos = [];
        $errores = [];

        foreach ($filasPorId as $id => $filas) {
            usort($filas, function ($a, $b) {
                return $a[1] <=> $b[1];
            });

            $id = (int) $id;
            $solicitud = DB::table('solicitudes')->where('id', $id)->first();

            // Validar si la solicitud existe y pertenece a los clientes permitidos
            if (! $solicitud) {
                $errores[] = "Error: El ID {$id} no existe en la tabla de solicitudes.";

                continue;
            }

            if (! in_array($solicitud->cliente, $clientesPermitidos)) {
                $errores[] = "Error: El ID {$id} pertenece al cliente '{$solicitud->cliente}', el cual no tiene permitida la carga por este medio.";

                continue;
            }

            $costo = $solicitud->costo;
            $cliente = $solicitud->cliente;

            foreach ($filas as $index => $fila) {
                try {
                    // Limpiar cada campo usando la función definida
                    $filaLimpia = array_map($limpiarTexto, $fila);

                    // Validar y convertir tipos de datos
                    $filaLimpia[0] = intval($filaLimpia[0]); // ID
                    $guia = $filaLimpia[1] ?? ''; // Guía

                    // El número de guía es MANDATORIO para estos clientes
                    if (empty($guia)) {
                        $errores[] = "Error en fila con ID {$id}: El número de guía es obligatorio.";

                        continue;
                    }

                    $existeGuia = DB::table('estatus')->where('guia', $guia)->exists();
                    if ($existeGuia) {
                        continue;
                    }

                    $filaLimpia[6] = intval($filaLimpia[6] ?? 0); // Piezas
                    $filaLimpia[7] = floatval($filaLimpia[7] ?? 0); // Peso
                    $filaLimpia[8] = floatval($filaLimpia[8] ?? 0); // Valor declarado

                    $costoFlete = ($index == 0) ? $costo : 0;
                    $valorCliente = 0;

                    if ($cliente === 'CPA DISTRIBUCIONES') {
                        if (($filaLimpia[2] ?? '') === 'BOGOTA D.C.') {
                            $valorCliente = $filaLimpia[7] * 58;
                        } else {
                            $valorCliente = $filaLimpia[7] * 63;
                        }
                    }

                    // Si los campos básicos vienen en el excel, usarlos. Si no, fetch from solicitud.
                    $destino_real = ! empty($filaLimpia[2]) ? $filaLimpia[2] : $limpiarTexto($solicitud->destino);
                    $documento_cliente = ! empty($filaLimpia[3]) ? $filaLimpia[3] : $limpiarTexto($solicitud->documento_cliente);
                    $destinatario = ! empty($filaLimpia[4]) ? $filaLimpia[4] : $limpiarTexto($solicitud->destinatario);
                    $direccion = ! empty($filaLimpia[5]) ? $filaLimpia[5] : $limpiarTexto($solicitud->direccion);
                    $piezas = ($filaLimpia[6] > 0) ? $filaLimpia[6] : $solicitud->piezas;
                    $peso = ($filaLimpia[7] > 0) ? $filaLimpia[7] : $solicitud->peso;
                    $valor_declarado = ($filaLimpia[8] > 0) ? $filaLimpia[8] : $solicitud->valor_declarado;

                    $datos[] = [
                        'id' => $filaLimpia[0],
                        'guia' => $guia,
                        'destino_real' => $destino_real,
                        'documento_cliente' => $documento_cliente,
                        'destinatario' => $destinatario,
                        'direccion' => $direccion,
                        'piezas' => $piezas,
                        'peso' => $peso,
                        'valor_declarado' => $valor_declarado,
                        'costo_flete' => $costoFlete,
                        'valor_cliente' => $valorCliente,
                        'created_at' => Carbon::now(),
                    ];

                } catch (\Exception $e) {
                    // Registrar error pero continuar procesando
                    $errores[] = "Error en fila con ID {$id}: ".$e->getMessage();
                    Log::error('Error procesando archivo Excel', [
                        'id' => $id,
                        'error' => $e->getMessage(),
                        'fila' => $fila,
                    ]);

                    continue;
                }
            }
        }

        $datos = array_filter($datos);
        $cantidadInsertada = count($datos);

        if ($cantidadInsertada > 0) {
            DB::table('estatus')->insert($datos);

            $mensaje = 'Datos procesados correctamente. Se insertaron '.$cantidadInsertada.' registros.';
            if (! empty($errores)) {
                $mensaje .= ' Hubo '.count($errores).' errores/advertencias durante el procesamiento.';
            }

            return back()->with('success', $mensaje)->with('cantidad', $cantidadInsertada)->with('errores', $errores);
        } else {
            $mensajeError = 'No se insertó ningún dato.';
            if (! empty($errores)) {
                $mensajeError .= ' Errores: '.implode(', ', $errores);
            }

            return back()->with('warning', $mensajeError);
        }
    }

    public function procesarAnticipos(Request $request)
    {
        $fields = [
            'archivo' => 'required|max:10000|mimes:xlsx',
        ];
        $message = [
            'archivo.required' => 'El archivo es requerido',
        ];
        $this->validate($request, $fields, $message);

        $archivo = $request->file('archivo');
        $rutaTemporal = $archivo->getPathname();

        $xlsx = \Shuchkin\SimpleXLSX::parse($rutaTemporal);
        if (! $xlsx) {
            return back()->withErrors(['archivo' => 'No se pudo leer el archivo']);
        }

        $filas = $xlsx->rows();
        unset($xlsx);

        if (count($filas) < 2) {
            return back()->with('error', 'El archivo no contiene registros para procesar');
        }

        // Mapear columnas por encabezado (tolerante a mayúsculas, tildes y espacios)
        $encabezado = array_shift($filas);
        $columnas = [];
        foreach ($encabezado as $indice => $titulo) {
            $clave = strtoupper(trim(preg_replace('/\s+/', '_', $this->normalizarTexto($titulo))));
            $columnas[$clave] = $indice;
        }

        $idxManifiesto = $columnas['MANIFIESTO'] ?? 0;
        $idxRecibido = $columnas['RECIBIDO_CUMPLIDO'] ?? 1;
        $idxFechaEnvio = $columnas['FECHA_ENVIO'] ?? 2;
        $idxFactura = $columnas['FACTURA'] ?? 3;

        // Agrupar por manifiesto: si se repite en el archivo, la última fila prevalece
        $registros = [];
        foreach ($filas as $fila) {
            $razon = $this->normalizarManifiesto($fila[$idxManifiesto] ?? null);
            if ($razon === '') {
                continue;
            }

            $registros[$razon] = [
                'recibido_cumplido' => $this->normalizarFechaExcel($fila[$idxRecibido] ?? null),
                'fenv_cumplido' => $this->normalizarFechaExcel($fila[$idxFechaEnvio] ?? null),
                'factura' => isset($fila[$idxFactura]) ? trim((string) $fila[$idxFactura]) : '',
            ];
        }

        if (empty($registros)) {
            return back()->with('error', 'No se encontraron manifiestos válidos en el archivo');
        }

        $cantidad = 0;
        $noEncontrados = [];

        // La tabla mostrada en la vista es la vista PostgreSQL "peticiones", que se alimenta
        // de la tabla base "solicitudes"; por eso la actualización se hace sobre "solicitudes".
        DB::beginTransaction();
        try {
            foreach ($registros as $razon => $valores) {
                $camposActualizar = ['updated_at' => now()];

                if ($valores['recibido_cumplido'] !== null && $valores['recibido_cumplido'] !== '') {
                    $camposActualizar['recibido_cumplido'] = $valores['recibido_cumplido'];
                }
                if ($valores['fenv_cumplido'] !== null && $valores['fenv_cumplido'] !== '') {
                    $camposActualizar['fenv_cumplido'] = $valores['fenv_cumplido'];
                }
                if ($valores['factura'] !== '') {
                    $camposActualizar['factura'] = $valores['factura'];
                }

                // Solo se actualiza si hay al menos un campo con valor (además de updated_at)
                if (count($camposActualizar) === 1) {
                    continue;
                }

                $filasAfectadas = DB::table('solicitudes')
                    ->where('razon', $razon)
                    ->update($camposActualizar);

                if ($filasAfectadas > 0) {
                    $cantidad += $filasAfectadas;
                } else {
                    $noEncontrados[] = $razon;
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error actualizando anticipos desde Excel: '.$e->getMessage());

            return back()->with('error', 'No se pudieron actualizar los datos. Verifique el formato del archivo.');
        }

        $mensaje = 'Datos actualizados correctamente';
        if (! empty($noEncontrados)) {
            $mensaje .= '. Manifiestos no encontrados: '.count($noEncontrados);
        }

        return back()
            ->with('success', $mensaje)
            ->with('cantidad', $cantidad);
    }

    private function normalizarTexto($valor)
    {
        $texto = trim((string) $valor);

        return str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'Á', 'É', 'Í', 'Ó', 'Ú', 'ñ', 'Ñ'],
            ['a', 'e', 'i', 'o', 'u', 'A', 'E', 'I', 'O', 'U', 'n', 'N'],
            $texto
        );
    }

    private function normalizarManifiesto($valor)
    {
        if ($valor === null) {
            return '';
        }

        // Excel puede devolver valores numéricos; se evita la notación científica
        if (is_float($valor)) {
            return trim(number_format($valor, 0, '', ''));
        }

        return trim((string) $valor);
    }

    private function normalizarFechaExcel($valor)
    {
        if ($valor === null) {
            return null;
        }

        if ($valor instanceof \DateTimeInterface) {
            return $valor->format('Y-m-d');
        }

        $texto = trim((string) $valor);
        if ($texto === '') {
            return null;
        }

        // Fecha serial de Excel (las fechas entre 1900 y 2100 caen por debajo de 100000)
        if (is_numeric($texto)) {
            $numero = (float) $texto;
            if ($numero > 0 && $numero < 100000) {
                try {
                    return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($numero)->format('Y-m-d');
                } catch (\Exception $e) {
                    return null;
                }
            }
        }

        foreach (['Y-m-d', 'Y-m-d H:i:s', 'd/m/Y', 'd-m-Y', 'd/m/Y H:i:s'] as $formato) {
            $fecha = \DateTime::createFromFormat($formato, $texto);
            if ($fecha !== false) {
                return $fecha->format('Y-m-d');
            }
        }

        try {
            return Carbon::parse($texto)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    public function subirManifiestos(Request $request)
    {
        $this->validate($request, [
            'archivo_manifiestos' => 'required|max:10000|mimes:xlsx',
        ], [
            'archivo_manifiestos.required' => 'El archivo de manifiestos es requerido',
        ]);

        $archivo = $request->file('archivo_manifiestos');
        $rutaTemporal = $archivo->getPathname();

        $xlsx = \Shuchkin\SimpleXLSX::parse($rutaTemporal);
        if (! $xlsx) {
            return back()->with('error', 'No se pudo leer el archivo de manifiestos');
        }

        $filas = $xlsx->rows();
        unset($xlsx);

        if (count($filas) < 2) {
            return back()->with('error', 'El archivo no contiene registros para procesar');
        }

        $encabezado = array_shift($filas);
        $columnas = [];
        foreach ($encabezado as $indice => $titulo) {
            $columnas[$this->normalizarEncabezadoExcel($titulo)] = $indice;
        }

        $idxManifiesto = $columnas['MANIFIESTO'] ?? null;
        $idxDocumentos = $columnas['DOCUMENTOS_QUE_DEBE_RECIBIR'] ?? $columnas['DOCUMENTOS'] ?? null;
        $idxFechaRecibido = $columnas['RECIBIDO_CUMPLIDO'] ?? $columnas['FECHA_RECIBIDO_CUMPLIDO'] ?? null;

        $faltantes = [];
        if ($idxManifiesto === null) {
            $faltantes[] = 'MANIFIESTO';
        }
        if ($idxDocumentos === null) {
            $faltantes[] = 'DOCUMENTOS QUE DEBE RECIBIR (o DOCUMENTOS)';
        }
        if ($idxFechaRecibido === null) {
            $faltantes[] = 'RECIBIDO CUMPLIDO';
        }

        if (! empty($faltantes)) {
            return back()->with(
                'error',
                'El archivo no contiene las columnas obligatorias: '.implode(', ', $faltantes).'.'
            );
        }

        $registros = [];
        $errores = [];

        foreach ($filas as $indiceFila => $fila) {
            $numeroFila = $indiceFila + 2;
            $manifiesto = $this->normalizarManifiesto($fila[$idxManifiesto] ?? null);
            $documentos = strtoupper(trim((string) ($fila[$idxDocumentos] ?? '')));
            $fechaRecibido = $this->normalizarFechaExcel($fila[$idxFechaRecibido] ?? null);

            if ($manifiesto === '' && $documentos === '' && $fechaRecibido === null) {
                continue;
            }

            if ($manifiesto === '') {
                $errores[] = "Fila {$numeroFila}: el MANIFIESTO es obligatorio.";
                continue;
            }

            if (! in_array($documentos, ['SI', 'NO'], true)) {
                $errores[] = "Fila {$numeroFila}: DOCUMENTOS QUE DEBE RECIBIR debe ser SI o NO.";
                continue;
            }

            if (! $fechaRecibido) {
                $errores[] = "Fila {$numeroFila}: RECIBIDO CUMPLIDO es obligatorio y debe ser una fecha válida.";
                continue;
            }

            $registros[$manifiesto] = [
                'manifiesto' => $manifiesto,
                'documentos_que_debe_recibir' => $documentos,
                'fecha_recibido_cumplido' => $fechaRecibido,
            ];
        }

        if (! empty($errores)) {
            $mensaje = implode(' ', array_slice($errores, 0, 5));
            if (count($errores) > 5) {
                $mensaje .= ' ... y '. (count($errores) - 5) .' fila(s) más con errores.';
            }

            return back()->with('error', $mensaje);
        }

        if (empty($registros)) {
            return back()->with('error', 'No se encontraron manifiestos en el archivo');
        }

        $registros = array_values($registros);

        DB::transaction(function () use ($registros) {
            $datos = [
                'manifiestos' => json_encode($registros),
                'updated_by' => Auth::user()->name ?? null,
                'updated_at' => now(),
            ];

            if (DB::table('manifiestos_cumplido')->where('id', 1)->exists()) {
                DB::table('manifiestos_cumplido')->where('id', 1)->update($datos);
            } else {
                $datos['id'] = 1;
                $datos['created_at'] = now();
                DB::table('manifiestos_cumplido')->insert($datos);
            }

            // Guarda la fecha de recibido cumplido para todos los registros, sin importar SI/NO.
            $this->actualizarRecibidoCumplidoManifiestos($registros);
        });

        return back()
            ->with('success', 'Manifiestos cargados correctamente')
            ->with('cantidad', count($registros));
    }

    public function descargarManifiestos()
    {
        $registro = DB::table('manifiestos_cumplido')->where('id', 1)->first();

        $registros = $registro ? $this->normalizarRegistrosManifiestosCumplido($registro->manifiestos) : [];

        if (empty($registros)) {
            return back()->with('error', 'No hay manifiestos cargados. Suba un archivo primero.');
        }

        $hoy = now()->toDateString();
        foreach ($registros as &$item) {
            if (empty($item['fecha_recibido_cumplido'])) {
                $item['fecha_recibido_cumplido'] = $hoy;
            }
        }
        unset($item);

        // En ambos casos (SI y NO) se guarda la fecha recibido cumplido en solicitudes.
        $this->actualizarRecibidoCumplidoManifiestos($registros);

        $registrosReporte = array_values(array_filter(
            $registros,
            fn ($item) => $item['documentos_que_debe_recibir'] === 'SI'
        ));

        $manifiestosReporte = array_values(array_unique(array_column($registrosReporte, 'manifiesto')));
        $fechaPorManifiesto = [];
        foreach ($registrosReporte as $item) {
            $fechaPorManifiesto[$item['manifiesto']] = $item['fecha_recibido_cumplido'];
        }

        if (empty($manifiestosReporte)) {
            $resultados = collect();
        } else {
            $resultados = DB::table('infoestatus')
                ->selectRaw('id, fecha_cargue as fecha_servicio, now()::date as llegada_cumplido_gle, now()::date as entrega_facturacion, guia, razon as manifiesto, cliente, origen, destino, documento_cliente, destinatario, direccion')
                ->whereIn('razon', $manifiestosReporte)
                ->orderBy('razon')
                ->get();

            foreach ($resultados as $resultado) {
                if (isset($fechaPorManifiesto[$resultado->manifiesto])) {
                    $resultado->llegada_cumplido_gle = $fechaPorManifiesto[$resultado->manifiesto];
                }
            }
        }

        $filename = 'manifiestos_cumplido_'.date('Ymd_His').'.xlsx';

        return Excel::download(new ManifiestosReporteExport($resultados), $filename);
    }

    private function normalizarEncabezadoExcel($valor): string
    {
        $texto = Str::ascii(trim((string) $valor));
        $texto = strtoupper($texto);
        $texto = preg_replace('/[^A-Z0-9]+/', '_', $texto);

        return trim($texto, '_');
    }

    private function normalizarRegistrosManifiestosCumplido($contenido): array
    {
        $items = json_decode((string) $contenido, true);
        if (! is_array($items)) {
            return [];
        }

        $registros = [];
        foreach ($items as $item) {
            if (is_string($item)) {
                $manifiesto = trim($item);
                if ($manifiesto === '') {
                    continue;
                }

                $registros[] = [
                    'manifiesto' => $manifiesto,
                    'documentos_que_debe_recibir' => 'SI',
                    'fecha_recibido_cumplido' => null,
                ];
                continue;
            }

            if (! is_array($item)) {
                continue;
            }

            $manifiesto = trim((string) ($item['manifiesto'] ?? ''));
            if ($manifiesto === '') {
                continue;
            }

            $documentos = strtoupper(trim((string) ($item['documentos_que_debe_recibir'] ?? 'SI')));
            if (! in_array($documentos, ['SI', 'NO'], true)) {
                $documentos = 'SI';
            }

            $registros[] = [
                'manifiesto' => $manifiesto,
                'documentos_que_debe_recibir' => $documentos,
                'fecha_recibido_cumplido' => $this->normalizarFechaExcel($item['fecha_recibido_cumplido'] ?? null),
            ];
        }

        return $registros;
    }

    private function actualizarRecibidoCumplidoManifiestos(array $registros): int
    {
        $porFecha = [];
        foreach ($registros as $item) {
            $manifiesto = trim((string) ($item['manifiesto'] ?? ''));
            $fecha = $item['fecha_recibido_cumplido'] ?? null;

            if ($manifiesto === '' || ! $fecha) {
                continue;
            }

            $porFecha[$fecha][] = $manifiesto;
        }

        $actualizadas = 0;
        foreach ($porFecha as $fecha => $manifiestos) {
            $actualizadas += DB::table('solicitudes')
                ->whereIn('razon', array_values(array_unique($manifiestos)))
                ->update([
                    'recibido_cumplido' => $fecha,
                    'updated_at' => now(),
                ]);
        }

        return $actualizadas;
    }

    public function procesarRegistros(Request $request)
    {
        $fields = [
            'archivo' => 'required|max:10000|mimes:xlsx',
        ];
        $message = [
            'archivo.required' => 'El archivo es requerido',
        ];
        $this->validate($request, $fields, $message);

        $archivo = $request->file('archivo');
        $datosArchivo = Excel::toArray([], $archivo);
        $filasEstatus = array_slice($datosArchivo[0], 1);
        $actualizadas = 0;

        foreach ($filasEstatus as $fila) {
            $guia = $fila[0];
            $facturaSiigo = $fila[1];
            $fechaSiigo = $fila[2];

            $actualizadas += DB::table('estatus')
                ->where('guia', $guia)
                ->update([
                    'factura_siigo' => $facturaSiigo,
                    'fecha_siigo' => $fechaSiigo,
                ]);
        }
        $mensaje = $actualizadas.' registros actualizados correctamente.';

        return redirect()->back()->with('success', $mensaje);
    }

    public function procesarItems(Request $request)
    {
        $fields = [
            'archivo' => 'required|max:10000|mimes:xlsx',
        ];
        $message = [
            'archivo.required' => 'El archivo es requerido',
        ];
        $this->validate($request, $fields, $message);

        $archivo = $request->file('archivo');
        $datosArchivo = Excel::toArray([], $archivo);
        $filasEstatus = array_slice($datosArchivo[0], 1);
        $actualizadas = 0;

        foreach ($filasEstatus as $fila) {
            $guia = $fila[0];
            $dcf = $fila[1];
            $dts = $fila[2];
            $dcyd = $fila[3];
            $dpaux = $fila[4];
            $dpsby = $fila[5];
            $dpmtc = $fila[6];
            $dpesc = $fila[7];
            $dpcas = $fila[8];
            $dpmon = $fila[9];
            $dpesg = $fila[10];
            $dst = $fila[11];
            $egreso_anticipo = $fila[12];
            $egreso_saldo = $fila[13];
            $fecha_saldo = $fila[14];

            $actualizadas += DB::table('estatus')
                ->where('guia', $guia)
                ->update([
                    'dcf' => $dcf,
                    'dts' => $dts,
                    'dcyd' => $dcyd,
                    'dpaux' => $dpaux,
                    'dpsby' => $dpsby,
                    'dpmtc' => $dpmtc,
                    'dpesc' => $dpesc,
                    'dpcas' => $dpcas,
                    'dpmon' => $dpmon,
                    'dpesg' => $dpesg,
                    'dst' => $dst,
                    'egreso_anticipo' => $egreso_anticipo,
                    'egreso_saldo' => $egreso_saldo,
                    'fecha_saldo' => $fecha_saldo,
                ]);
        }
        $mensaje = $actualizadas.' registros actualizados correctamente.';

        return redirect()->back()->with('success', $mensaje);
    }

    public function total(Request $request)
    {
        $year = $request->input('year');
        $month = $request->input('month');

        // Validar que los valores sean v├ílidos
        if (! checkdate($month, 1, $year)) {
            return redirect()->back()->withErrors(['date' => 'Fecha inv├ílida']);
        }

        // Generar el nombre del archivo din├ímicamente
        $filename = 'historicos_'.$year.'_'.str_pad($month, 2, '0', STR_PAD_LEFT).'.xlsx';

        // Descargar el archivo usando los par├ímetros
        return Excel::download(new HistoricosExport($year, $month), $filename);
    }

    public function log(Request $request)
    {
        $month = $request->input('month');
        if ($month < 1 || $month > 12) {
            return redirect()->back()->withErrors(['month' => 'Mes inv├ílido']);
        }

        $buscar = trim((string) $request->input('buscar'));

        return Excel::download(new LogsExport($month, $buscar), 'logs_mes_'.$month.'.xlsx');
    }

    public function mastotal(Request $request)
    {
        $month = $request->input('month');
        if ($month < 1 || $month > 12) {
            return redirect()->back()->withErrors(['month' => 'Mes inv├ílido']);
        }

        return Excel::download(new MastotalesExport($month), 'utilidad_masivos_mes_'.$month.'.xlsx');
    }

    public function paqtotal(Request $request)
    {
        $month = $request->input('month');
        if ($month < 1 || $month > 12) {
            return redirect()->back()->withErrors(['month' => 'Mes inv├ílido']);
        }

        return Excel::download(new PaqtotalesExport($month), 'utilidad_paqueteo_mes_'.$month.'.xlsx');
    }

    public function transito()
    {
        return Excel::download(new TransitosExport, 'registros_trafico.xlsx');
    }

    public function servicio(Request $request)
    {
        $year = $request->input('year');
        $month = $request->input('month');

        // Validar a├▒o
        if (! $year || ! is_numeric($year)) {
            return redirect()->back()->withErrors(['year' => 'A├▒o inv├ílido']);
        }

        // Validar mes (puede ser n├║mero o 'todos')
        if ($month !== 'todos' && (! is_numeric($month) || $month < 1 || $month > 12)) {
            return redirect()->back()->withErrors(['month' => 'Mes inv├ílido']);
        }

        // Generar nombre de archivo
        if ($month === 'todos') {
            $filename = 'sac_'.$year.'_completo.xlsx';
        } else {
            $filename = 'sac_'.$year.'_'.str_pad($month, 2, '0', STR_PAD_LEFT).'.xlsx';
        }

        // Descargar el archivo usando los par├ímetros
        return Excel::download(new ServiciosExport($year, $month), $filename);
    }

    public function create()
    {
        $clientes = DB::table('clientesa')->select('nombre')->orderBy('nombre')->get();
        $municipios = DB::table('municipios')->select('municipio')->orderBy('municipio')->get();
        $tipos = DB::table('tipo_vehiculos')->orderBy('tipo')->get();

        return view('Solicitud.create', compact('clientes', 'municipios', 'tipos'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'valor_declarado' => str_replace('.', '', $request->input('valor_declarado')),
        ]);

        $fields = [
            'fecha_solicitud' => 'required',
            'fecha_cargue' => [
                'required',
                'date',
                function ($attribute, $value, $fail) {
                    $timezone = 'America/Bogota';
                    $today = Carbon::now($timezone)->toDateString();
                    if ($value < $today) {
                        $fail('La fecha de cargue debe ser igual o posterior a la fecha actual.');
                    }
                },
            ],
            'hora_cargue' => [
                'required',
                function ($attribute, $value, $fail) use ($request) {
                    $fecha_cargue = $request->input('fecha_cargue');
                    $timezone = 'America/Bogota';
                    $currentDate = Carbon::now($timezone)->toDateString();
                    $currentTime = Carbon::now($timezone)->format('H:i');

                    if ($fecha_cargue == $currentDate && $value < $currentTime) {
                        $fail('La hora de cargue debe ser igual o mayor que la hora actual para la fecha de cargue.');
                    }
                },
            ],
            'fecha_descargue' => 'required|date|after_or_equal:fecha_cargue',
            'hora_descargue' => [
                'required',
                function ($attribute, $value, $fail) use ($request) {
                    $fecha_cargue = $request->input('fecha_cargue');
                    $hora_cargue = $request->input('hora_cargue');
                    $fecha_descargue = $request->input('fecha_descargue');

                    if ($fecha_descargue == $fecha_cargue && $value <= $hora_cargue) {
                        $fail('La hora de descargue debe ser mayor que la hora de cargue para la misma fecha.');
                    }
                },
            ],
            'regional' => 'required',
            'cliente' => 'required',
            'origen' => 'required',
            'destino' => 'required',
            'ejecutivo' => 'required',
            'tipo_vehiculo' => 'required',
            'carroceria' => 'required',
            'tipo_trayecto' => 'required',
            'documento_cliente' => 'required',
            'destinatario' => 'required',
            'direccion' => 'required',
            'piezas' => 'required|numeric',
            'peso' => 'required|numeric',
            'valor_declarado' => 'required|numeric',
        ];
        $message = [
            'fecha_solicitud.required' => 'La fecha de solicitud es requerida',
            'fecha_cargue.required' => 'La fecha de cargue es requerida',
            'hora_cargue.required' => 'La hora de cargue es requerida',
            'fecha_descargue.required' => 'La fecha de descargue es requerida',
            'hora_descargue.required' => 'La hora de descargue es requerida',
            'regional.required' => 'La regional es requerida',
            'cliente.required' => 'El cliente es requerido',
            'origen.required' => 'El origen es requerido',
            'destino.required' => 'El destino es requerido',
            'ejecutivo.required' => 'El ejecutivo de cuenta es requerido',
            'tipo_vehiculo.required' => 'El tipo de veh├¡culo es requerido',
            'tipo_trayecto.required' => 'El tipo de trayecto es requerido',
            'documento_cliente.required' => 'El documento del cliente es requerido',
            'destinatario.required' => 'El destinatario es requerido',
            'direccion.required' => 'La direccion es requerida',
            'piezas.required' => 'El numero de piezas es requerido',
            'peso.required' => 'El peso es requerido',
            'valor_declarado.required' => 'El valor declarado es requerido',
        ];

        $validator = validator($request->all(), $fields, $message);

        if ($validator->fails()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Error de validacion',
                    'errors' => $validator->errors(),
                ], 422);
            }

            return back()->withErrors($validator)->withInput();
        }

        try {
            $cliente = $request->input('cliente');
            $excluidos = [
                'DERCO COLOMBIA SAS',
                'INCHCAPE COLOMBIA S A S',
                'METROKIA S.A.',
                'ASAP CONCEPTOS PROMOCIONALES DE MARKETING SAS',
                'SIMONIZ SA',
                'GRUPO LOGISTICO ESPECIALIZADO',
                'AUTOMOTORES COMERCIALES AUTOCOM S.A',
                'DISCOLPARTES S.A.S.',
                'DISTRIBUIDORA TOYOTA SAS',
                'DISTRIBUIDORA NISSAN S.A',
                'ARMCOL S.A.S.',				
				'EQUIPOS TOYAMA DE COLOMBIA SAS'
            ];

            $dataSolicitud = request()->only([
                'fecha_solicitud',
                'fecha_cargue',
                'hora_cargue',
                'fecha_descargue',
                'hora_descargue',
                'regional',
                'cliente',
                'origen',
                'destino',
                'ejecutivo',
                'tipo_vehiculo',
                'carroceria',
                'tipo_trayecto',
                'observaciones',
                'documento_cliente',
                'destinatario',
                'direccion',
                'piezas',
                'peso',
                'valor_declarado',
            ]);
            $dataSolicitud['created_at'] = Carbon::now();

            $guia = null;

            if (! in_array($cliente, $excluidos)) {
                // Generar el consecutivo de forma atómica dentro de una transacción,
                // con un lock consultivo para que dos peticiones simultáneas no lean
                // el mismo máximo y generen la misma guía (evita duplicados).
                $result = DB::transaction(function () use ($dataSolicitud) {
                    $year = Carbon::now()->year;
                    $prefix = 'MAS-'.$year;

                    DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['solicitud_guia_'.$year]);

                    // Obtener el máximo consecutivo de ambas tablas para asegurar unicidad
                    $maxEstatus = DB::table('estatus')
                        ->where('guia', 'LIKE', $prefix.'%')
                        ->orderBy('guia', 'desc')
                        ->value('guia');

                    $maxSolicitudes = DB::table('solicitudes')
                        ->where('guia', 'LIKE', $prefix.'%')
                        ->orderBy('guia', 'desc')
                        ->value('guia');

                    $maxGuia = ($maxEstatus > $maxSolicitudes) ? $maxEstatus : $maxSolicitudes;

                    if ($maxGuia) {
                        $consecutivo = (int) substr($maxGuia, 8); // MAS-2026xxxxxx (8 caracteres: MAS-2026)
                        // Asegurarnos de que el consecutivo inicie mínimo en 6500
                        if ($consecutivo < 6600) {
                            $consecutivo = 6600;
                        }
                        $nuevoConsecutivo = str_pad($consecutivo + 1, 6, '0', STR_PAD_LEFT);
                    } else {
                        $nuevoConsecutivo = '006501';
                    }

                    $guia = $prefix.$nuevoConsecutivo;

                    $dataSolicitud['guia'] = $guia;
                    $insertedId = DB::table('solicitudes')->insertGetId($dataSolicitud);

                    DB::table('estatus')->insert([
                        'id' => $insertedId,
                        'guia' => $guia,
                        'destino_real' => $dataSolicitud['destino'],
                        'documento_cliente' => $dataSolicitud['documento_cliente'],
                        'destinatario' => $dataSolicitud['destinatario'],
                        'direccion' => $dataSolicitud['direccion'],
                        'piezas' => $dataSolicitud['piezas'],
                        'peso' => $dataSolicitud['peso'],
                        'valor_declarado' => $dataSolicitud['valor_declarado'],
                        'costo_flete' => 0, // Inicia en 0 hasta que se asigne costo
                        'created_at' => Carbon::now(),
                    ]);

                    return ['id' => $insertedId, 'guia' => $guia];
                });

                $insertedId = $result['id'];
                $guia = $result['guia'];
            } else {
                $dataSolicitud['guia'] = $guia;
                $insertedId = DB::table('solicitudes')->insertGetId($dataSolicitud);
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Solicitud creada correctamente',
                    'guia' => $guia,
                ], 201);
            }

            return back()->with('success', 'Solicitud creada correctamente. Guía: '.($guia ?? 'N/A'));
        } catch (\Exception $e) {
            \Log::error('Error al crear solicitud: '.$e->getMessage());

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Error al guardar la solicitud: '.$e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Error al guardar la solicitud: '.$e->getMessage())->withInput();
        }
    }

    public function store2(Request $request)
    {
        $data = $request->only('cliente', 'states', 'radicado', 'paytype', 'fecha_cargue', 'fecha_descargue', 'placa', 'razon', 'sucursal', 'tipo_trayecto', 'cuenta_de_cobro', 'modalidad');

        return redirect()->route('solicitud.index')->with('data', $data);
    }

    public function show($id)
    {
        $detalles = DB::table('solicitudes')->where('id', '=', $id)->get();

        return view('Solicitud.show', compact('detalles'));
    }

    public function show2($id)
    {
        $data = DB::table('solicitudes')->where('id', $id)->first();

        return response()->json($data);
    }

    public function edit(Solicitud $solicitud)
    {
        return response()->json($solicitud);
    }

    public function update(Request $request, Solicitud $solicitud)
    {
        if ($request->ajax()) {
            // Obtener el usuario de la sesion actual
            $usuarioSesion = auth()->user()->name; // Ajusta seg├║n tu modelo de usuario

            // Definir los campos num├®ricos que requieren limpieza de puntos
            if ($request->name === 'costo' && $this->usuarioCostoFleteSoloLectura()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No tiene permiso para modificar el costo flete.',
                ], 403);
            }

            $camposNumericos = ['costo', 'cargaone', 'cargatwo', 'standby', 'costo_desplazamiento', 'deducciones'];

            // Manejar campos numricos
            if (in_array($request->name, $camposNumericos)) {
                $value = str_replace('.', '', $request->value); // Limpiar puntos para nmeros

                if (! is_numeric($value)) {
                    return response()->json(['success' => false, 'message' => 'El valor no es un nmero vClido.']);
                }

                $updateData = [$request->name => $value];
                $solicitudData = null;

                // Solo actualizar 'registrado' si se esta modificando el campo 'costo'
                if ($request->name === 'costo') {
                    $updateData['registrado'] = $usuarioSesion;

                    // También actualizar el campo costo_flete en la tabla estatus
                    $solicitudData = DB::table('solicitudes')->where('id', $request->pk)->first();

                    if ($solicitudData) {
                        $cliente = $solicitudData->cliente;
                        $excluidos = [
                            'DERCO COLOMBIA SAS',
                            'INCHCAPE COLOMBIA S A S',
                            'METROKIA S.A.',
                            'ASAP CONCEPTOS PROMOCIONALES DE MARKETING SAS',
                            'SIMONIZ SA',
                            'GRUPO LOGISTICO ESPECIALIZADO',
                            'AUTOMOTORES COMERCIALES AUTOCOM S.A',
                            'DISCOLPARTES S.A.S.',
                            'DISTRIBUIDORA TOYOTA SAS',
                            'DISTRIBUIDORA NISSAN S.A',
                            'ARMCOL S.A.S.',							
							'EQUIPOS TOYAMA DE COLOMBIA SAS'
                        ];

                        if (! in_array($cliente, $excluidos)) {
                            // Cliente NO excluido: actualizar directamente por id
                            DB::table('estatus')
                                ->where('id', $request->pk)
                                ->update(['costo_flete' => $value]);
                        } else {
                            // Cliente excluido: actualizar solo el registro con la menor guia
                            $minGuia = DB::table('estatus')
                                ->where('id', $request->pk)
                                ->min('guia');

                            if ($minGuia) {
                                DB::table('estatus')
                                    ->where('id', $request->pk)
                                    ->where('guia', $minGuia)
                                    ->update(['costo_flete' => $value]);
                            }
                        }
                    }
                }

                DB::table('solicitudes')
                    ->where('id', $request->pk)
                    ->update($updateData);

                if ($request->name === 'costo' && $solicitudData) {
                    $valorAnterior = (string) ($solicitudData->costo ?? '');
                    if ($valorAnterior !== (string) $value) {
                        $this->registrarLogSolicitud(
                            $request,
                            $request->pk,
                            $solicitudData->razon ?? null,
                            'costo'
                        );
                    }
                }

                return response()->json(['success' => true]);
            }

            // Manejar el campo 'placa'
            if ($request->name === 'placa') {
                $solicitudRegistro = DB::table('solicitudes')->where('id', $request->pk)->first();

                DB::table('solicitudes')
                    ->where('id', $request->pk)
                    ->update([
                        $request->name => $request->value,
                        'asignado' => $usuarioSesion,           // usuario que asigna la placa
                        'fecha_placa' => Carbon::now('America/Bogota'),
                    ]);

                if ($solicitudRegistro) {
                    $placaAnterior = (string) ($solicitudRegistro->placa ?? '');
                    if ($placaAnterior !== (string) $request->value) {
                        $this->registrarLogSolicitud(
                            $request,
                            $request->pk,
                            $solicitudRegistro->razon ?? null,
                            'placa'
                        );
                    }
                }

                // Hook: aplicar cuotas pendientes de acuerdos de pago de esta placa
                $this->aplicarCuotasPendientesPlaca($request->value, $request->pk);

                // Hook: enlazar acuerdos de pago pendientes (de servicios anteriores con pago completo)
                $this->aplicarAcuerdosPendientesPlaca($request->value, $request->pk);

                return response()->json(['success' => true]);
            }

            if ($request->name === 'razon') {
                $raw = trim($request->value);
                if (strlen($raw) !== 15 || ! is_numeric($raw)) {
                    return response()->json(['success' => false, 'message' => 'El manifiesto debe tener exactamente 15 numeros.']);
                }

                $solicitud = DB::table('solicitudes')->where('id', $request->pk)->first();
                if (! $solicitud) {
                    return response()->json(['success' => false, 'message' => 'Registro no encontrado.']);
                }

                $exists = DB::table('solicitudes')
                    ->where('razon', $raw)
                    ->where('id', '!=', $request->pk)
                    ->exists();

                if ($exists && $solicitud->paytype !== 'CREDITO') {
                    return response()->json(['success' => false, 'message' => 'El manifiesto ya se encuentra registrado.']);
                }

                DB::table('solicitudes')
                    ->where('id', $request->pk)
                    ->update([
                        'razon' => $raw,
                    ]);

                $manifiestoAnterior = (string) ($solicitud->razon ?? '');
                if ($manifiestoAnterior !== $raw) {
                    $this->registrarLogSolicitud(
                        $request,
                        $request->pk,
                        $raw,
                        'razon'
                    );
                }

                return response()->json(['success' => true]);
            }

            // Para otros campos, simplemente actualizar el campo correspondiente
            DB::table('solicitudes')
                ->where('id', $request->pk)
                ->update([$request->name => $request->value]);

            return response()->json(['success' => true]);
        }
    }

    private function registrarLogSolicitud(Request $request, $id, $manifiesto, string $campo): void
    {
        $fechaEvento = now()->utc();

        DB::table('solicitudes_logs')->insert([
            'solicitud_id' => $id,
            'user_id' => auth()->id(),
            'campo' => $campo,
            'razon' => $manifiesto,
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => $fechaEvento,
            'updated_at' => $fechaEvento,
        ]);
    }

    public function uploadSoporte(Request $request)
    {
        if ($request->ajax()) {
            $request->validate([
                'pk' => 'required|integer',
                'soporte' => 'required|string',
            ]);

            $solicitud = DB::table('solicitudes')->where('id', $request->pk)->first();

            if (! $solicitud) {
                return response()->json(['success' => false, 'message' => 'Solicitud no encontrada.'], 404);
            }

            $cargaone = floatval($solicitud->cargaone ?? 0);
            $cargatwo = floatval($solicitud->cargatwo ?? 0);
            $standby = floatval($solicitud->standby ?? 0);
            $desplazamiento = floatval($solicitud->costo_desplazamiento ?? 0);

            if (($cargaone + $cargatwo + $standby + $desplazamiento) <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede cargar el soporte. Al menos uno de los campos (cargue, descargue, standby o desplazamiento) debe ser mayor a 0.',
                ], 422);
            }

            DB::table('solicitudes')
                ->where('id', $request->pk)
                ->update(['soporte' => $request->soporte]);

            // Dispatch SMS notification
            $smsService = new InfobipSmsService();
            $mensaje = "Hola Magaly, Se acaba de cargar informacion correspondiente a una cuenta de cobro para el id {$request->pk}. Queda pendiente de tu aprobacion. Atentamente, Sistema de notificaciones GLE";

            $resultado = $smsService->send('573174428909', $mensaje);
            if (! $resultado['success']) {
                Log::warning('Fallo SMS uploadSoporte: ' . ($resultado['error'] ?? 'Error desconocido'));
            }

            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'message' => 'Solicitud no v├ílida.'], 400);
    }

    public function showSoporte($id)
    {
        $solicitud = DB::table('solicitudes')->where('id', $id)->first();
        if (! $solicitud || ! $solicitud->soporte) {
            abort(404);
        }

        $data = $solicitud->soporte;

        if (strpos($data, 'data:') === 0) {
            [$type, $dataStr] = explode(';', $data);
            [, $dataStr] = explode(',', $dataStr);
            $mimeType = str_replace('data:', '', $type);
            $fileData = base64_decode($dataStr);

            $ext = strpos($mimeType, 'pdf') !== false ? 'pdf' : 'png';

            return response($fileData)
                ->header('Content-Type', $mimeType)
                ->header('Content-Disposition', 'inline; filename="soporte_'.$id.'.'.$ext.'"');
        }

        abort(404);
    }

    public function update2(Request $request, $id)
    {
        $restriccion = DB::table('solicitudes')->where('id', '=', $id)->value('placa');
        if (is_null($restriccion)) {
            return back()->with('error', 'Debe asignar primero un veh├¡culo');
        }
        $dataOrigen = request()->only(['oriuser', 'oridate', 'orinote']);
        DB::table('solicitudes')->where('id', '=', $id)->update($dataOrigen);

        return back()->with('success', 'ok');
    }

    public function update3(Request $request, $id)
    {
        $restriccion = DB::table('solicitudes')->where('id', '=', $id)->value('oridate');
        if (is_null($restriccion)) {
            return back()->with('error', 'Debe registrar primero el evento de llegada a origen');
        }
        if (strtotime($restriccion) >= strtotime($request->saldate)) {
            return back()->with('error', 'La fecha del evento de salida debe ser mayor a la fecha del evento de llegada a origen');
        }
        $dataSalida = $request->only(['saluser', 'saldate', 'salnote']);
        DB::table('solicitudes')->where('id', '=', $id)->update($dataSalida);

        return back()->with('success', 'ok');
    }

    public function update4(Request $request, $id)
    {
        $restriccion = DB::table('solicitudes')->where('id', '=', $id)->value('saldate');
        if (is_null($restriccion)) {
            return back()->with('error', 'Debe registrar primero el evento de salida');
        }
        if (strtotime($restriccion) >= strtotime($request->desdate)) {
            return back()->with('error', 'La fecha del evento de llegada a destino debe ser mayor a la fecha del evento de salida');
        }
        $dataDestino = request()->only(['desuser', 'desdate', 'desnote']);
        DB::table('solicitudes')->where('id', '=', $id)->update($dataDestino);

        return back()->with('success', 'ok');
    }

    public function update5(Request $request, $id)
    {
        $request->validate([
            'finnote' => 'required|string',
            'responsable' => 'required|string',
            'cte' => 'required',
            'ays' => 'required',
        ], [
            'finnote.required' => 'El campo de nota de finalizacion de servicio es obligatorio.',
            'responsable.required' => 'El campo de responsable es obligatorio.',
            'cte.required' => 'La calificacion de tiempos de entrega es obligatoria.',
            'ays.required' => 'La calificacion de atencion y servicio es obligatoria.',
        ]);

        $incluidos = ['PM. ANTICIPAR', 'AM. ANTICIPAR', 'CONTADO', 'CONTADO AM.', 'CONTADO PM.'];

        $restricciones = DB::table('solicitudes')
            ->where('id', '=', $id)
            ->select('remesa', 'radicado', 'retorno', 'razon', 'paytype', 'confirmado', 'nota_cumplido', 'avalado', 'fecha_solicitud', 'cliente', 'fecha_descargue')
            ->first();

        // Validación: Tiempo transcurrido desde fecha_descargue (REGLA ELIMINADA DEL CIERRE)
        /* if ($restricciones->fecha_descargue) {
            $fechaDescargue = Carbon::parse($restricciones->fecha_descargue)->startOfDay();
            $hoy = Carbon::now()->startOfDay();
            $diasPasados = $fechaDescargue->diffInDays($hoy);

            $diasRequeridos = ($restricciones->cliente === 'SIMONIZ SA') ? 5 : 3;

            if ($diasPasados < $diasRequeridos) {
                return back()->with('error', "No se puede finalizar el servicio. Deben pasar al menos {$diasRequeridos} días calendario desde la fecha de descargue ({$restricciones->fecha_descargue}).");
            }
        } else {
            return back()->with('error', 'Debe registrar la fecha de descargue para poder finalizar el servicio.');
        } */

        // Validacion: paytype no puede ser NULL
        if (is_null($restricciones->paytype)) {
            return back()->with('error', 'Debe haber una condicion de pago para poder cerrar el caso.');
        }

        // Validacion: otros campos requeridos
        if (
            is_null($restricciones->remesa) ||
            is_null($restricciones->radicado) ||
            is_null($restricciones->retorno) ||
            is_null($restricciones->razon) ||
            is_null($restricciones->nota_cumplido)
        ) {
            return back()->with('error', 'Los campos pedido, remesa, manifiesto, radicado y nota cumplido (campo despu├®s de tr├ífico) no pueden estar vac├¡os.');
        }

        // Validacion para pagos anticipados: deben estar confirmados (anticipo, el saldo no participa)
        if (in_array($restricciones->paytype, $incluidos)) {
            if (! in_array($restricciones->confirmado, ['AC', 'SI'], true)) {
                return back()->with('error', 'El anticipo debe estar confirmado para poder cerrar el caso.');
            }
        }

        // SUSPENDIDO TEMPORALMENTE - Validacion de Aprobacion (Paso 5)
        // Se suspende mientras se decide si esta restriccion es funcional o no.
        // if (!$restricciones->avalado) {
        //     $fechaSolicitud = Carbon::parse($restricciones->fecha_solicitud);
        //     // diffInDays devuelve la diferencia absoluta en d├¡as
        //     if ($fechaSolicitud->diffInDays(now()) >= 5) {
        //         // Aprobar autom├íticamente
        //         DB::table('solicitudes')->where('id', $id)->update([
        //             'avalado' => true,
        //             'usercc' => 'auto',
        //             'datecc' => now()
        //         ]);
        //     } else {
        //         return back()->with('error', 'Solicitud sin aprobacion, solicite la aprobacion o espere 5 d├¡as calendario para cerrar el caso.');
        //     }
        // }

        // Actualizar los datos de cierre
        $dataFinal = $request->only(['finuser', 'findate', 'finnote', 'responsable', 'cte', 'ays', 'nota_cierre']);
        DB::table('solicitudes')->where('id', '=', $id)->update($dataFinal);

        return back()->with('success', 'Caso cerrado correctamente.');
    }

    public function update6(Request $request, $id)
    {
        $dataFinal = request()->only(['canuser', 'candate', 'cannote', 'cannotes', 'responsable']);
        DB::table('solicitudes')->where('id', '=', $id)->update($dataFinal);

        // Eliminar registros asociados en la tabla estatus
        DB::table('estatus')->where('id', '=', $id)->delete();

        return back()->with('success', 'ok');
    }

    public function update7(Request $request, $id)
    {
        $dataFinal = request()->only(['caruser', 'cardate', 'carnote']);
        DB::table('solicitudes')->where('id', '=', $id)->update($dataFinal);

        return back()->with('success', 'ok');
    }

    public function update8(Request $request, $id)
    {
        $dataFinal = request()->only(['trauser', 'tradate', 'tranote']);
        DB::table('solicitudes')->where('id', '=', $id)->update($dataFinal);

        return back()->with('success', 'ok');
    }

    public function update9(Request $request, $id)
    {
        $dataFinal = request()->only(['antuser', 'antdate', 'antnote']);
        DB::table('solicitudes')->where('id', '=', $id)->update($dataFinal);

        return back()->with('success', 'ok');
    }

    public function update10($id, Request $request)
    {
        DB::table('solicitudes')
            ->where('id', $id)
            ->update([
                'oriuser' => $request->oriuser,
                'oridate' => $request->oridate,
                'saluser' => $request->saluser,
                'saldate' => $request->saldate,
                'desuser' => $request->desuser,
                'desdate' => $request->desdate,
                'finuser' => $request->finuser,
                'findate' => $request->findate,
                'finnote' => $request->finnote,

            ]);

        return back()->with('success', 'ok');
    }

    public function update11(Request $request, Solicitud $solicitud)
    {
        if ($request->ajax()) {
            if ($request->name === 'destino_real') {
                $email = strtolower((string) (auth()->user()?->email ?? ''));

                if ($email !== 'magaly.gil@glecolombia.com') {
                    return response()->json(['success' => false, 'message' => 'No autorizado para modificar el destino.'], 403);
                }

                $valor = strtoupper(trim((string) $request->value));
                $existe = DB::table('municipios')->whereRaw('UPPER(municipio) = ?', [$valor])->exists();

                if (! $existe) {
                    return response()->json(['success' => false, 'message' => 'El destino seleccionado no es válido.'], 422);
                }

                DB::table('estatus')->where('ide', $request->pk)->update(['destino_real' => $valor]);

                return response()->json(['success' => true]);
            }

            if ($request->name != 'monto_seguro' && $request->name != 'monto_costo') {
                $value = str_replace('.', '', $request->value);
                DB::table('estatus')->where('ide', $request->pk)->update([$request->name => $value]);
            } else {
                DB::table('estatus')->where('ide', $request->pk)->update([$request->name => $request->value]);
            }

            return response()->json(['success' => true]);
        }
    }

    public function update12(Request $request, $ide)
    {
        try {
            $diario = DB::table('estatus')->where('ide', $ide)->first();
            if (! $diario) {
                return response()->json(['success' => false, 'message' => 'Registro no encontrado'], 404);
            }

            $fechaActual = Carbon::now(); // formato YYYY-MM-DD HH:MM:SS

            DB::table('estatus')
                ->where('ide', $ide)
                ->update([
                    'facturar' => $request->input('facturar', 'SI'),
                    'ffacturar' => $fechaActual,
                ]);

            return response()->json([
                'success' => true,
                'fecha' => $fechaActual->toDateTimeString(), // enviamos la fecha al frontend
            ]);
        } catch (\Exception $e) {
            Log::error('Error actualizando el registro: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Ocurrio un error: '.$e->getMessage(),
            ], 500);
        }
    }

    public function update13(Request $request, $id)
    {
        $dataFinal13 = request()->only(['recibido_cumplido', 'fenv_cumplido']);
        DB::table('solicitudes')->where('id', '=', $id)->update($dataFinal13);

        return back()->with('success', 'ok');
    }

    public function update14(Request $request, $id)
    {
        try {
            // Obt├®n el registro original antes de la actualizacion
            $diario = DB::table('peticiones')->where('id', $id)->first();
            if (! $diario) {
                return response()->json(['success' => false, 'message' => 'Registro no encontrado'], 404);
            }

            // Validar que los campos de anticipo estén completos
            if (empty($diario->pagant) || empty($diario->cpagant) || empty($diario->tpagant)) {
                return response()->json(['success' => false, 'message' => 'datos incompletos del receptor del anticipo'], 400);
            }

            // Actualiza el campo "enviado" y la fecha_envio
            DB::table('solicitudes')
                ->where('id', $id)
                ->update([
                    'enviado' => $request->input('enviado', 'SI'),
                    'fecha_envio' => now()->toDateString(),
                ]);

            // Inserta el registro en la tabla solicitudes_logs
            DB::table('solicitudes_logs')->insert([
                'solicitud_id' => $id, // ID de la solicitud
                'user_id' => auth()->id(), // Usuario autenticado
                'campo' => 'enviado', // Nombre del campo actualizado
                'razon' => $diario->razon, // Razon del campo original
                'ip_address' => request()->ip(),
                'user_agent' => request()->header('User-Agent'),
                'created_at' => now(), // Fecha y hora del evento
                'updated_at' => now(), // Fecha y hora del evento
            ]);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            // Registra cualquier error en los logs
            Log::error('Error actualizando el registro: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Ocurrio un error: '.$e->getMessage(),
            ], 500);
        }
    }

    public function update15(Request $request, $id)
    {
        $dataFinal15 = request()->only(['egreso_anticipo', 'egreso_saldo', 'fecha_saldo']);
        DB::table('solicitudes')->where('id', '=', $id)->update($dataFinal15);

        return back()->with('success', 'ok');
    }

    public function update16(Request $request, $id)
    {
        try {
            // Obt├®n el registro original antes de la actualizacion
            $diario = DB::table('peticiones')->where('id', $id)->first();
            if (! $diario) {
                return response()->json(['success' => false, 'message' => 'Registro no encontrado'], 404);
            }

            // Validar que los campos de anticipo estén completos
            if (empty($diario->pagant) || empty($diario->cpagant) || empty($diario->tpagant)) {
                return response()->json(['success' => false, 'message' => 'datos incompletos del receptor del anticipo'], 400);
            }

            // Actualizar el campo confirmado
            $nuevoValor = $request->input('confirmado', 'SI');
            DB::table('solicitudes')
                ->where('id', $id)
                ->update(['confirmado' => $nuevoValor]);

            // Registrar el cambio en solicitudes_logs
            DB::table('solicitudes_logs')->insert([
                'solicitud_id' => $id,
                'user_id' => auth()->id(), // Usuario autenticado
                'campo' => 'confirmado', // Campo modificado
                'razon' => $diario->razon, // Razon asociada al registro original
                'ip_address' => request()->ip(),
                'user_agent' => request()->header('User-Agent'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            // Registrar cualquier error en los logs
            Log::error('Error actualizando el registro: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Ocurrio un error: '.$e->getMessage(),
            ], 500);
        }
    }

    public function update17(Request $request, $id)
    {
        $request->validate([
            'placa' => 'required',
            'lpo' => 'required',
        ], [
            'placa.required' => 'El campo placa es obligatorio.',
            'lpo.required' => 'La calificacion del listado pre-operacional es obligatoria.',
        ]);

        $dataFinal17 = request()->only(['plauser', 'placa', 'lpo', 'nota_lpo']);
        DB::table('solicitudes')->where('id', '=', $id)->update($dataFinal17);

        return back()->with('success', 'ok');
    }

    public function guardarNovedad(Request $request)
    {
        $tipo = $request->input('tipo_novedad');

        try {
            $ahora = Carbon::now('America/Bogota');
            $usuario = auth()->user()->name ?? auth()->user()->email ?? 'sistema';

            if ($tipo === 'PENDIENTES') {
                $request->validate([
                    'clase_novedad' => 'required|string',
                    'excel' => 'required|file|mimes:xlsx,xls',
                ]);

                $spreadsheet = IOFactory::load($request->file('excel')->getRealPath());
                $sheet = $spreadsheet->getActiveSheet();
                $rows = $sheet->toArray();

                $insertados = 0;
                $actualizados = 0;
                $accion = $request->input('clase_novedad'); // CONGELAR o DESCONGELAR

                for ($i = 1; $i < count($rows); $i++) {
                    $manifiestoExcel = trim($rows[$i][0] ?? '');
                    $notaExcel = trim($rows[$i][1] ?? '');

                    if (empty($manifiestoExcel)) continue;

                    $solicitud = DB::table('solicitudes')->where('razon', $manifiestoExcel)->first();

                    if ($accion === 'DESCONGELAR') {
                        DB::table('novedades')
                            ->where('manifiesto', $manifiestoExcel)
                            ->where('tipo_novedad', 'PENDIENTES')
                            ->update([
                                'placa' => $solicitud ? $solicitud->placa : null,
                                'clase_novedad' => 'DESCONGELAR',
                                'nota' => $notaExcel,
                                'update_user' => $usuario,
                                'updated_at' => $ahora,
                            ]);
                        $actualizados++;
                    } else {
                        DB::table('novedades')->insert([
                            'ide' => $solicitud ? $solicitud->id : null,
                            'placa' => $solicitud ? $solicitud->placa : null,
                            'manifiesto' => $manifiestoExcel,
                            'tipo_novedad' => 'PENDIENTES',
                            'clase_novedad' => $accion,
                            'valor' => 0,
                            'nota' => $notaExcel,
                            'soporte' => null,
                            'update_user' => $usuario,
                            'created_at' => $ahora,
                            'updated_at' => $ahora,
                        ]);
                        $insertados++;
                    }
                }

                return response()->json([
                    'success' => true,
                    'message' => "Procesado: {$insertados} insertados, {$actualizados} actualizados.",
                ]);
            }

            // ---- VIAJE CANCELADO ----
            if ($tipo === 'VIAJE CANCELADO') {
                $request->validate([
                    'ide' => 'required|integer|exists:solicitudes,id',
                    'clase_novedad' => 'required|in:DEVOLUCION TOTAL,DEVOLUCION PARCIAL',
                    'nota' => 'required|string',
                    'soporte' => 'required|file|mimes:jpg,jpeg,png,pdf',
                    'valor' => 'required|integer|min:0',
                ]);

                $solicitud = DB::table('solicitudes')->where('id', $request->ide)->first();
                $anticipo = (int) ($solicitud->anticipo ?? 0);

                $soporte = base64_encode(file_get_contents($request->file('soporte')->getRealPath()));

                $clase = $request->input('clase_novedad');
                $valor = (int) $request->input('valor');

                if ($clase === 'DEVOLUCION TOTAL') {
                    $valor = $anticipo;
                    $faltante = 0;
                } else {
                    $valor = min($valor, $anticipo);
                    $faltante = $anticipo - $valor;
                }

                DB::table('novedades')->insert([
                    'ide' => $request->ide,
                    'placa' => $solicitud ? $solicitud->placa : null,
                    'manifiesto' => $request->input('manifiesto'),
                    'tipo_novedad' => 'VIAJE CANCELADO',
                    'clase_novedad' => $clase,
                    'valor' => $valor,
                    'valor_faltante' => $faltante,
                    'cuotas' => 0,
                    'nota' => $request->input('nota'),
                    'soporte' => $soporte,
                    'update_user' => $usuario,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);

                // Borrar de saldos: cambiar confirmado de AC a VC
                DB::table('solicitudes')->where('id', $request->ide)->update(['confirmado' => 'VC']);

                return response()->json(['success' => true, 'message' => 'Viaje cancelado registrado correctamente.']);
            }

            // ---- ACUERDO DE PAGO ----
            if ($tipo === 'ACUERDO DE PAGO') {
                if (! auth()->user()->can('acuerdo')) {
                    return response()->json(['success' => false, 'message' => 'No tiene permiso para esta acción.'], 403);
                }

                $ide = (int) $request->input('ide');
                $faltante = (int) DB::table('novedades')
                    ->where('ide', $ide)
                    ->where('tipo_novedad', '!=', 'ACUERDO DE PAGO')
                    ->where('valor_faltante', '>', 0)
                    ->sum('valor_faltante');

                if ($faltante <= 0) {
                    return response()->json(['success' => false, 'message' => 'No hay valor faltante para este registro.'], 422);
                }

                $cuotas = (int) $request->input('cuotas', 0);

                $tieneViajeCancelado = DB::table('novedades')
                    ->where('ide', $ide)
                    ->where('tipo_novedad', 'VIAJE CANCELADO')
                    ->where('valor_faltante', '>', 0)
                    ->exists();

                if ($tieneViajeCancelado) {
                    $cuotas = min(1, max(0, $cuotas));
                } else {
                    $cuotas = max(0, min(3, $cuotas));
                }

                $nota = $cuotas === 0 ? 'Acuerdo de pago en perdida.' : $request->input('nota');

                $solicitud = DB::table('solicitudes')->where('id', $ide)->first();
                $paytypeAcuerdo = $solicitud->paytype ?? '';
                $esContadoOrigen = in_array($paytypeAcuerdo, ['CONTADO', 'CONTADO AM.', 'CONTADO PM.']);
                $pagoCompletoAcuerdo = $esContadoOrigen
                    || (($solicitud->confirmado ?? '') === 'SI');

                // Si el pago ya se realizó completo, el descuento no se puede aplicar al mismo id.
                // 1) Si el origen es CONTADO, primero se descuenta contra los saldos sin confirmar
                //    de la misma placa (novedades DESCUENTO + confirmación automática de saldos cubiertos).
                // 2) El valor que no alcance a cubrirse se traslada al siguiente servicio (consecutivo).
                $ideAplicado = null;
                $valorAcuerdo = $faltante;
                $notaAcuerdo = $nota;

                if ($pagoCompletoAcuerdo && $solicitud && $solicitud->placa) {
                    $restante = $faltante;
                    $descontadoSaldos = 0;

                    if ($esContadoOrigen) {
                        $resultadoSaldos = $this->descontarFaltanteEnSaldosNoConfirmados($solicitud, $faltante, $ahora);
                        $descontadoSaldos = $resultadoSaldos['descontado'];
                        $restante = $resultadoSaldos['restante'];
                    }

                    if ($restante > 0) {
                        $siguiente = DB::table('solicitudes')
                            ->where('placa', $solicitud->placa)
                            ->where('id', '!=', $ide)
                            ->where('fecha_cargue', '>', $solicitud->fecha_cargue)
                            ->orderBy('fecha_cargue', 'asc')
                            ->orderBy('id', 'asc')
                            ->first();
                        $ideAplicado = $siguiente ? $siguiente->id : null;
                    }

                    if ($descontadoSaldos > 0) {
                        // Si parte del faltante se cubrió con saldos, el acuerdo solo traslada el
                        // sobrante (0 cuando todo quedó cubierto con saldos, para no descontar dos veces).
                        $valorAcuerdo = $restante;

                        $detalleSaldos = 'Faltante: $' . number_format($faltante, 0, ',', '.')
                            . ' | Descuento automático en saldos: $' . number_format($descontadoSaldos, 0, ',', '.');
                        if ($restante > 0) {
                            $detalleSaldos .= ' | Trasladado al siguiente servicio: $' . number_format($restante, 0, ',', '.');
                        }
                        $notaAcuerdo = trim(($nota ? $nota . ' | ' : '') . $detalleSaldos);
                    }
                }

                DB::table('novedades')->insert([
                    'ide' => $ide,
                    'ide_aplicado' => $ideAplicado,
                    'placa' => $solicitud ? $solicitud->placa : null,
                    'manifiesto' => $request->input('manifiesto'),
                    'tipo_novedad' => 'ACUERDO DE PAGO',
                    'clase_novedad' => null,
                    'valor' => $valorAcuerdo,
                    'valor_faltante' => (! $pagoCompletoAcuerdo && $cuotas > 0) ? $faltante : 0,
                    'cuotas' => $cuotas,
                    'nota' => $notaAcuerdo,
                    'soporte' => null,
                    'update_user' => $usuario,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);

                // Resolver el faltante de las novedades de descuento de este ide (re-habilita la placa)
                DB::table('novedades')
                    ->where('ide', $ide)
                    ->where('tipo_novedad', '!=', 'ACUERDO DE PAGO')
                    ->where('valor_faltante', '>', 0)
                    ->update(['valor_faltante' => 0]);

                // Descontar cuotas de los saldos de los servicios de la misma placa
                // (solo cuando el pago NO está completo; si está completo se traslada al siguiente servicio)
                if ($cuotas > 0 && ! $pagoCompletoAcuerdo) {
                    $this->aplicarCuotasAcuerdo($ide);
                }

                return response()->json(['success' => true, 'message' => 'Acuerdo de pago registrado correctamente.']);
            }

            $request->validate([
                'ide' => 'required|integer|exists:solicitudes,id',
                'manifiesto' => 'required|string',
                'tipo_novedad' => 'required|string',
                'valor' => 'required|integer|min:0',
            ]);

            // TRANSBORDO requiere subtipo (clase_novedad).
            // CONSIGNACION TOTAL: valor > 0 y soporte PDF obligatorios.
            // CONSIGNACION PARCIAL: valor > 0, faltante > 0, observación y soporte PDF obligatorios.
            if ($request->tipo_novedad === 'TRANSBORDO') {
                $claseTransbordo = $request->input('clase_novedad');
                $tiposTransbordo = ['CONSIGNACION TOTAL', 'CONSIGNACION PARCIAL', 'SIN DEVOLUCION', 'COSTO POR TRAMO'];

                if (! in_array($claseTransbordo, $tiposTransbordo, true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Debe seleccionar el tipo de transbordo.',
                    ], 422);
                }

                if (in_array($claseTransbordo, ['CONSIGNACION TOTAL', 'CONSIGNACION PARCIAL', 'SIN DEVOLUCION'], true) && (int) $request->input('valor') <= 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El valor es obligatorio para el transbordo de ' . $claseTransbordo . '.',
                    ], 422);
                }

                if ($claseTransbordo === 'CONSIGNACION PARCIAL') {
                    $faltanteParcial = $request->input('faltante_transbordo');
                    if (! is_numeric($faltanteParcial) || (int) $faltanteParcial <= 0) {
                        return response()->json([
                            'success' => false,
                            'message' => 'El valor faltante es obligatorio para el transbordo de CONSIGNACION PARCIAL.',
                        ], 422);
                    }

                    if (trim((string) $request->input('nota')) === '') {
                        return response()->json([
                            'success' => false,
                            'message' => 'La observación es obligatoria para el transbordo de CONSIGNACION PARCIAL.',
                        ], 422);
                    }
                } elseif ($claseTransbordo === 'SIN DEVOLUCION') {
                    if (trim((string) $request->input('nota')) === '') {
                        return response()->json([
                            'success' => false,
                            'message' => 'La observación es obligatoria para el transbordo de SIN DEVOLUCION.',
                        ], 422);
                    }
                }

                if (in_array($claseTransbordo, ['CONSIGNACION TOTAL', 'CONSIGNACION PARCIAL'], true) && ! $request->hasFile('soporte')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El soporte PDF de consignación es obligatorio.',
                    ], 422);
                }

                // TRANSBORDO solo admite soporte PDF (cualquier subtipo).
                if ($request->hasFile('soporte')) {
                    $extensionTransbordo = strtolower($request->file('soporte')->getClientOriginalExtension());
                    if ($extensionTransbordo !== 'pdf') {
                        return response()->json([
                            'success' => false,
                            'message' => 'El soporte de transbordo debe ser un archivo PDF.',
                        ], 422);
                    }
                }
            }

            $soporte = null;
            if ($request->hasFile('soporte')) {
                $file = $request->file('soporte');
                $extension = strtolower($file->getClientOriginalExtension());
                if (! in_array($extension, ['jpg', 'jpeg', 'png', 'pdf'])) {
                    return response()->json(['success' => false, 'message' => 'Formato de archivo no permitido.'], 422);
                }
                $soporte = base64_encode(file_get_contents($file->getRealPath()));
            }

            $valor = (int) $request->input('valor');
            $faltante = 0;

            // Determinar si el pago ya se realizó completo para este id.
            // CONTADO (contado, contado AM., contado PM.) se paga completo antes de la novedad.
            // Para los demás paytype (anticipo + saldo) se considera completo cuando el saldo ya fue confirmado (confirmado = 'SI').
            $solicitud = DB::table('solicitudes')->where('id', $request->ide)->first();
            $paytype = $solicitud->paytype ?? '';
            $estaConfirmado = $solicitud->confirmado ?? 'NO';
            $pagoCompleto = in_array($paytype, ['CONTADO', 'CONTADO AM.', 'CONTADO PM.']) || $estaConfirmado === 'SI';

            $novedadId = DB::table('novedades')->insertGetId([
                'ide' => $request->ide,
                'placa' => $solicitud ? $solicitud->placa : null,
                'manifiesto' => $request->manifiesto,
                'tipo_novedad' => $request->tipo_novedad,
                'clase_novedad' => $request->clase_novedad,
                'valor' => $valor,
                'valor_faltante' => 0,
                'cuotas' => 0,
                'nota' => $request->nota,
                'soporte' => $soporte,
                'update_user' => $usuario,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);

            $accionesCosto = ['AUXILIARES', 'PUNTO NO CARGADO', 'TRANSBORDO', 'TIPOLOGIA DE VEHICULO'];
            $accionesSumaCosto = ['PUNTO ADICIONAL'];
            $accionesSaldo = ['AVERIA', 'DAÑO A TERCEROS', 'ESCOLTA Y CANDADO SATELITAL', 'HURTO', 'PENALIZACIONES'];

            $esTransbordoSinDevolucion = $request->tipo_novedad === 'TRANSBORDO'
                && $request->input('clase_novedad') === 'SIN DEVOLUCION';

            if (in_array($request->tipo_novedad, $accionesSumaCosto)) {
                // PUNTO ADICIONAL siempre suma al costo
                DB::table('solicitudes')->where('id', $request->ide)->increment('costo', $valor);
            } elseif ($esTransbordoSinDevolucion) {
                // SIN DEVOLUCION no afecta el costo: el valor completo se usa como faltante
                // para descontar de los saldos seleccionados de la placa.
                $faltante = 0;
            } elseif ($pagoCompleto) {
                // El pago ya se realizó completo: el descuento no se puede aplicar al mismo id,
                // por lo que todo el valor de la novedad pasa a faltante.
                $faltante = $valor;
            } elseif (in_array($request->tipo_novedad, $accionesCosto)) {
                $costoActual = floatval($solicitud->costo ?? 0);
                $faltante = max(0, $valor - $costoActual);
                $nuevoCosto = max(0, $costoActual - $valor);
                DB::table('solicitudes')->where('id', $request->ide)->update(['costo' => $nuevoCosto]);
            } elseif (in_array($request->tipo_novedad, $accionesSaldo)) {
                $peticion = DB::table('peticiones')->where('id', $request->ide)->first();
                $valorSaldo = floatval($peticion->valor_saldo ?? 0);
                $faltante = max(0, $valor - $valorSaldo);
            }

            // TRANSBORDO (CONSIGNACION PARCIAL o SIN DEVOLUCION): descontar el faltante
            // en los saldos seleccionados de la misma placa; lo que no alcance a cubrirse
            // queda como valor_faltante.
            $claseTransbordoDescuento = $request->input('clase_novedad');
            if ($request->tipo_novedad === 'TRANSBORDO' && in_array($claseTransbordoDescuento, ['CONSIGNACION PARCIAL', 'SIN DEVOLUCION'], true)) {
                $faltanteDescuento = $claseTransbordoDescuento === 'SIN DEVOLUCION'
                    ? $valor
                    : (int) $request->input('faltante_transbordo', 0);
                $saldosSeleccionados = $request->input('saldos_ids', []);
                if (! is_array($saldosSeleccionados)) {
                    $saldosSeleccionados = [];
                }

                $resultadoDescuento = $this->aplicarDescuentosTransbordoSaldos($solicitud, $faltanteDescuento, $saldosSeleccionados, $usuario, $ahora, $claseTransbordoDescuento);
                $faltante += $resultadoDescuento['restante'];
            }

            if ($faltante > 0) {
                DB::table('novedades')->where('id', $novedadId)->update(['valor_faltante' => $faltante]);
            }

            return response()->json(['success' => true, 'message' => 'Novedad guardada correctamente.']);
        } catch (\Exception $e) {
            Log::error('Error al guardar novedad: ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => 'Error al guardar la novedad.'], 500);
        }
    }

    public function anulados(Request $request)
    {
        $userName = Auth::user()->name;
        $festivos = DB::table('festivos')->pluck('festivo')->toArray();

        $hoy = Carbon::now('America/Bogota');
        $year = (int) $request->input('year', $hoy->year);
        $month = (int) $request->input('month', $hoy->month);
        if ($month < 1 || $month > 12) {
            $month = $hoy->month;
        }

        $years = DB::table('peticiones')
            ->where('states', 'ANULADO')
            ->whereNotNull('anuldate')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM anuldate) AS year')
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->toArray();
        if (! in_array($year, $years)) {
            $years[] = $year;
            rsort($years);
        }

        $diarias = DB::table('peticiones')
            ->where('states', 'ANULADO')
            ->whereRaw('EXTRACT(YEAR FROM anuldate) = ?', [$year])
            ->whereRaw('EXTRACT(MONTH FROM anuldate) = ?', [$month])
            ->orderBy('anuldate', 'desc')
            ->get();

        $this->enriquecerAnticipos($diarias, $festivos);

        $mesesNombre = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        return view('Solicitud.registros_anulados', compact('diarias', 'userName', 'year', 'month', 'years', 'mesesNombre'));
    }

    public function anular(Request $request, $id)
    {
        $request->validate([
            'nota' => 'required|string|max:1000',
        ], [
            'nota.required' => 'La nota de anulación es obligatoria.',
        ]);

        $solicitud = DB::table('solicitudes')->where('id', $id)->first();
        if (! $solicitud) {
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => 'Solicitud no encontrada.'], 404)
                : back()->with('error', 'Solicitud no encontrada.');
        }

        if ($solicitud->anuldate !== null) {
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => 'El registro ya se encuentra anulado.'], 422)
                : back()->with('error', 'El registro ya se encuentra anulado.');
        }

        $tieneTransbordoAnulable = DB::table('novedades')
            ->where('ide', $id)
            ->where('tipo_novedad', 'TRANSBORDO')
            ->whereIn('clase_novedad', ['CONSIGNACION TOTAL', 'CONSIGNACION PARCIAL', 'SIN DEVOLUCION'])
            ->exists();

        if (! $tieneTransbordoAnulable) {
            $mensaje = 'El registro no tiene una novedad TRANSBORDO con tipo CONSIGNACION TOTAL, CONSIGNACION PARCIAL o SIN DEVOLUCION.';

            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $mensaje], 422)
                : back()->with('error', $mensaje);
        }

        $ahora = Carbon::now('America/Bogota');
        $usuario = auth()->user()->name ?? auth()->user()->email ?? 'sistema';

        DB::table('solicitudes')->where('id', $id)->update([
            'anuluser' => $usuario,
            'anuldate' => $ahora,
            'anulnote' => trim($request->nota),
        ]);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Registro anulado correctamente.']);
        }

        return back()->with('success', 'Registro anulado correctamente.');
    }

    public function detalleNovedades($manifiesto)
    {
        $novedades = DB::table('novedades')
            ->where('manifiesto', $manifiesto)
            ->select('manifiesto', 'manifiesto_origen', 'tipo_novedad', 'clase_novedad', 'valor', 'nota', 'soporte', 'update_user', 'created_at')
            ->orderBy('created_at', 'asc')
            ->get();

        // Acuerdos de pago trasladados a este servicio (vienen de un servicio anterior de la misma placa,
        // porque el pago ya estaba completo y no se podían descontar al mismo id)
        $solicitud = DB::table('solicitudes')->where('razon', $manifiesto)->first();
        if ($solicitud) {
            $traslados = DB::table('novedades')
                ->where('tipo_novedad', 'ACUERDO DE PAGO')
                ->where('ide_aplicado', $solicitud->id)
                ->select('manifiesto as manifiesto_origen', 'tipo_novedad', 'clase_novedad', 'valor', 'nota', 'soporte', 'update_user', 'created_at')
                ->orderBy('created_at', 'asc')
                ->get();

            foreach ($traslados as $t) {
                $t->manifiesto = $manifiesto; // manifiesto nuevo (al que se descuenta)
                $t->es_traslado = true;
                $novedades->push($t);
            }
        }

        foreach ($novedades as $n) {
            if (! isset($n->manifiesto_origen) || $n->manifiesto_origen === null) {
                $n->manifiesto_origen = null;
                if (! isset($n->es_traslado)) {
                    $n->es_traslado = false;
                }
            } else {
                // Novedad DESCUENTO: el valor viene de otro manifiesto y se descuenta a este.
                $n->es_traslado = true;
            }
            if ($n->soporte) {
                $firstBytes = substr($n->soporte, 0, 10);
                if (str_starts_with($firstBytes, '/9j/')) {
                    $n->soporte_tipo = 'image/jpeg';
                } elseif (str_starts_with($firstBytes, 'iVBOR')) {
                    $n->soporte_tipo = 'image/png';
                } else {
                    $n->soporte_tipo = 'application/pdf';
                }
            } else {
                $n->soporte_tipo = null;
            }
        }

        return response()->json($novedades);
    }

    public function detalleNovedadesPorPlaca($placa)
    {
        $novedades = DB::table('novedades')
            ->where('placa', $placa)
            ->select('manifiesto', 'manifiesto_origen', 'tipo_novedad', 'clase_novedad', 'valor', 'valor_faltante', 'cuotas', 'nota', 'soporte', 'update_user', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($novedades as $n) {
            $n->es_traslado = ! empty($n->manifiesto_origen);
            if ($n->soporte) {
                $firstBytes = substr($n->soporte, 0, 10);
                if (str_starts_with($firstBytes, '/9j/')) {
                    $n->soporte_tipo = 'image/jpeg';
                } elseif (str_starts_with($firstBytes, 'iVBOR')) {
                    $n->soporte_tipo = 'image/png';
                } else {
                    $n->soporte_tipo = 'application/pdf';
                }
            } else {
                $n->soporte_tipo = null;
            }
        }

        return response()->json($novedades);
    }

    /**
     * Usuario autorizado temporalmente para el menú Registro novedades.
     */
    private function usuarioPuedeRegistroNovedades(): bool
    {
        return strtolower(trim((string) (auth()->user()?->email ?? ''))) === 'sara.ortiz@glecolombia.com';
    }

    public function registroNovedades()
    {
        abort_unless($this->usuarioPuedeRegistroNovedades(), 403);

        $userName = Auth::user()->name;
        $novedades = DB::table('novedades')
            ->select(
                'id',
                'ide',
                'manifiesto',
                'estado',
                'fecha_liquidacion',
                'tipo_novedad',
                'clase_novedad',
                'valor',
                'nota',
                'valor_faltante',
                'cuotas',
                'placa',
                'ide_aplicado',
                'manifiesto_origen',
                'update_user',
                'created_at'
            )
            ->selectRaw("CASE WHEN soporte IS NOT NULL AND soporte <> '' THEN 1 ELSE 0 END AS tiene_soporte")
            ->selectRaw("CASE WHEN liquidacion IS NOT NULL AND liquidacion <> '' THEN 1 ELSE 0 END AS tiene_liquidacion")
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return view('Solicitud.registro_novedades', compact('novedades', 'userName'));
    }

    public function subirLiquidacionNovedad(Request $request, $id)
    {
        if (! $this->usuarioPuedeRegistroNovedades()) {
            return response()->json(['success' => false, 'message' => 'No autorizado para esta acción.'], 403);
        }

        $request->validate([
            'pdf' => 'required|file|mimes:pdf',
        ], [
            'pdf.required' => 'Debe seleccionar un archivo PDF.',
            'pdf.mimes' => 'El archivo debe ser un PDF válido.',
        ]);

        $novedad = DB::table('novedades')->where('id', $id)->first();
        if (! $novedad) {
            return response()->json(['success' => false, 'message' => 'Novedad no encontrada.'], 404);
        }

        $ahora = Carbon::now('America/Bogota');
        $pdf = base64_encode(file_get_contents($request->file('pdf')->getRealPath()));

        DB::table('novedades')->where('id', $id)->update([
            'liquidacion' => $pdf,
            'fecha_liquidacion' => $ahora,
            'estado' => 'Confirmado',
            'updated_at' => $ahora,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Liquidación subida correctamente. Estado: Confirmado.',
            'estado' => 'Confirmado',
            'fecha_liquidacion' => $ahora->format('Y-m-d H:i'),
        ]);
    }

    public function showSoporteNovedad($id)
    {
        abort_unless($this->usuarioPuedeRegistroNovedades(), 403);

        $novedad = DB::table('novedades')->where('id', $id)->first();
        if (! $novedad || ! $novedad->soporte) {
            abort(404);
        }

        return $this->responderArchivoBase64($novedad->soporte, 'soporte_novedad_' . $id);
    }

    public function showLiquidacionNovedad($id)
    {
        abort_unless($this->usuarioPuedeRegistroNovedades(), 403);

        $novedad = DB::table('novedades')->where('id', $id)->first();
        if (! $novedad || ! $novedad->liquidacion) {
            abort(404);
        }

        return $this->responderArchivoBase64($novedad->liquidacion, 'liquidacion_novedad_' . $id, true);
    }

    private function responderArchivoBase64($data, $nombreBase, $forzarPdf = false)
    {
        $mime = $forzarPdf ? 'application/pdf' : null;
        $contenido = $data;

        if (strpos($data, 'data:') === 0) {
            $partes = explode(',', $data, 2);
            $meta = $partes[0] ?? '';
            $contenido = $partes[1] ?? '';
            if (! $mime) {
                $mime = str_replace('data:', '', explode(';', $meta)[0]) ?: null;
            }
        }

        $binario = base64_decode($contenido);
        if ($binario === false) {
            abort(404);
        }

        if (! $mime) {
            $prefijo = substr($contenido, 0, 10);
            if (str_starts_with($prefijo, '/9j/')) {
                $mime = 'image/jpeg';
            } elseif (str_starts_with($prefijo, 'iVBOR')) {
                $mime = 'image/png';
            } else {
                $mime = 'application/pdf';
            }
        }

        $ext = $mime === 'application/pdf' ? 'pdf' : ($mime === 'image/png' ? 'png' : 'jpg');

        return response($binario)
            ->header('Content-Type', $mime)
            ->header('Content-Disposition', 'inline; filename="' . $nombreBase . '.' . $ext . '"');
    }

    private function aplicarCuotasAcuerdo($ideAcuerdo)
    {
        $incluidos = ['PM. ANTICIPAR', 'AM. ANTICIPAR', 'CONTADO', 'CONTADO AM.', 'CONTADO PM.', 'ANTICIPO NOCHE'];
        $excluidos = ['Servicio cancelado', 'ANULADO'];

        $acuerdo = DB::table('novedades')
            ->where('ide', $ideAcuerdo)
            ->where('tipo_novedad', 'ACUERDO DE PAGO')
            ->where('valor_faltante', '>', 0)
            ->orderBy('id', 'desc')
            ->first();

        if (! $acuerdo) {
            return;
        }

        $solicitud = DB::table('solicitudes')->where('id', $ideAcuerdo)->first();
        $placa = $solicitud->placa ?? null;
        if (! $placa) {
            return;
        }

        $cuotas = (int) $acuerdo->cuotas;
        if ($cuotas <= 0) {
            return;
        }

        $valorCuota = (int) round($acuerdo->valor / $cuotas);
        if ($valorCuota <= 0) {
            $valorCuota = (int) $acuerdo->valor_faltante;
        }

        $restante = (int) $acuerdo->valor_faltante;

        for ($i = 0; $i < $cuotas; $i++) {
            if ($restante <= 0) {
                break;
            }

            $servicio = DB::table('peticiones')
                ->where('placa', $placa)
                ->where('id', '!=', $ideAcuerdo)
                ->whereIn('paytype', $incluidos)
                ->whereNotIn('states', $excluidos)
                ->whereRaw('COALESCE(valor_saldo::numeric, 0) > COALESCE(deducciones::numeric, 0)')
                ->orderBy('fecha_cargue', 'asc')
                ->first();

            if (! $servicio) {
                break;
            }

            $aDescontar = min($valorCuota, $restante);

            DB::table('solicitudes')->where('id', $servicio->id)->increment('deducciones', $aDescontar);
            $restante -= $aDescontar;

            Log::info("Cuota de acuerdo aplicada: servicio {$servicio->id} deducciones +{$aDescontar}");
        }

        DB::table('novedades')->where('id', $acuerdo->id)->update(['valor_faltante' => $restante]);
    }

    private function aplicarCuotasPendientesPlaca($placa, $nuevoServicioId)
    {
        if (! $placa) {
            return;
        }

        $incluidos = ['PM. ANTICIPAR', 'AM. ANTICIPAR', 'CONTADO', 'CONTADO AM.', 'CONTADO PM.', 'ANTICIPO NOCHE'];
        $excluidos = ['Servicio cancelado', 'ANULADO'];

        $nuevoServicio = DB::table('peticiones')->where('id', $nuevoServicioId)->first();
        if (! $nuevoServicio || ! in_array($nuevoServicio->paytype, $incluidos) || in_array($nuevoServicio->states, $excluidos)) {
            return;
        }

        $saldoDisponible = floatval($nuevoServicio->valor_saldo ?? 0) - floatval($nuevoServicio->deducciones ?? 0);
        if ($saldoDisponible <= 0) {
            return;
        }

        $acuerdos = DB::table('novedades')
            ->join('solicitudes', 'novedades.ide', '=', 'solicitudes.id')
            ->where('solicitudes.placa', $placa)
            ->where('novedades.tipo_novedad', 'ACUERDO DE PAGO')
            ->where('novedades.valor_faltante', '>', 0)
            ->where('novedades.cuotas', '>', 0)
            ->select('novedades.*')
            ->orderBy('novedades.id', 'asc')
            ->get();

        foreach ($acuerdos as $acuerdo) {
            $restante = (int) $acuerdo->valor_faltante;
            if ($restante <= 0 || $saldoDisponible <= 0) {
                continue;
            }

            $cuotas = (int) $acuerdo->cuotas;
            $valorCuota = (int) round($acuerdo->valor / $cuotas);
            if ($valorCuota <= 0) {
                $valorCuota = $restante;
            }

            $aDescontar = min($valorCuota, $restante, (int) $saldoDisponible);

            DB::table('solicitudes')->where('id', $nuevoServicioId)->increment('deducciones', $aDescontar);
            $restante -= $aDescontar;
            $saldoDisponible -= $aDescontar;

            DB::table('novedades')->where('id', $acuerdo->id)->update(['valor_faltante' => $restante]);

            Log::info("Cuota pendiente aplicada a nuevo servicio {$nuevoServicioId}: deducciones +{$aDescontar}");
        }
    }

    private function aplicarAcuerdosPendientesPlaca($placa, $nuevoServicioId)
    {
        if (! $placa) {
            return;
        }

        // Acuerdos de pago de esta placa que aún no tienen servicio destino (porque el pago
        // estaba completo y el descuento no se podía aplicar al mismo id). Se enlazan al nuevo
        // servicio para descontarle el valor del acuerdo.
        DB::table('novedades')
            ->where('tipo_novedad', 'ACUERDO DE PAGO')
            ->where('placa', $placa)
            ->whereNull('ide_aplicado')
            ->where('valor', '>', 0)
            ->where('valor_faltante', 0)
            ->where('ide', '!=', $nuevoServicioId)
            ->update(['ide_aplicado' => $nuevoServicioId]);

        Log::info("Acuerdos pendientes enlazados a nuevo servicio {$nuevoServicioId} (placa {$placa})");
    }

    /**
     * Aplica el faltante de un servicio CONTADO contra los saldos sin confirmar de la misma placa.
     * Crea una novedad DESCUENTO por cada servicio afectado y confirma automáticamente los saldos
     * que quedan totalmente cubiertos.
     *
     * @param  object  $solicitudOrigen  Servicio origen del faltante (tiene placa, razon e id).
     * @param  int  $faltante  Valor a descontar.
     * @param  \Carbon\Carbon  $ahora  Fecha/hora de la operación.
     * @return array{descontado:int, restante:int}
     */
    private function descontarFaltanteEnSaldosNoConfirmados($solicitudOrigen, $faltante, $ahora)
    {
        $resultado = ['descontado' => 0, 'restante' => (int) $faltante];

        $placa = $solicitudOrigen->placa ?? null;
        if (! $placa || $faltante <= 0) {
            return $resultado;
        }

        $origenManifiesto = $solicitudOrigen->razon ?? '';
        $paytypesSaldo = ['PM. ANTICIPAR', 'AM. ANTICIPAR', 'ANTICIPO NOCHE'];

        // Servicios de la misma placa con anticipo confirmado y saldo pendiente (los visibles en /saldos).
        $destinos = DB::table('peticiones')
            ->where('placa', $placa)
            ->where('id', '!=', $solicitudOrigen->id)
            ->where('confirmado', 'AC')
            ->whereIn('paytype', $paytypesSaldo)
            ->orderBy('fecha_cargue', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $restante = (int) $faltante;

        foreach ($destinos as $destino) {
            if ($restante <= 0) {
                break;
            }

            // Saldo disponible tal como se muestra en /saldos: valor_saldo menos las
            // novedades propias y los traslados de acuerdos ya aplicados.
            $novedadesPropias = (int) DB::table('novedades')
                ->where('ide', $destino->id)
                ->where('tipo_novedad', '!=', 'ACUERDO DE PAGO')
                ->sum('valor');

            $traslados = (int) DB::table('novedades')
                ->where('tipo_novedad', 'ACUERDO DE PAGO')
                ->where('ide_aplicado', $destino->id)
                ->sum('valor');

            $saldoDisponible = (int) floatval($destino->valor_saldo ?? 0) - $novedadesPropias - $traslados;

            if ($saldoDisponible <= 0) {
                continue;
            }

            $aDescontar = min($restante, $saldoDisponible);

            DB::table('novedades')->insert([
                'ide' => $destino->id,
                'placa' => $placa,
                'manifiesto' => $destino->razon,
                'manifiesto_origen' => $origenManifiesto,
                'tipo_novedad' => 'DESCUENTO',
                'clase_novedad' => null,
                'valor' => $aDescontar,
                'valor_faltante' => 0,
                'cuotas' => 0,
                'nota' => 'Descuento automático por faltante del manifiesto ' . $origenManifiesto,
                'soporte' => null,
                'update_user' => 'sistema',
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);

            // Saldo totalmente cubierto: se confirma automáticamente y sale de Saldos.
            if ($aDescontar >= $saldoDisponible) {
                DB::table('solicitudes')->where('id', $destino->id)->update([
                    'confirmado' => 'SI',
                    'fecha_pago_saldo' => $ahora->toDateString(),
                    'nota_ps' => 'DESCUENTO AUTOMATICO',
                ]);
            }

            $restante -= $aDescontar;
            $resultado['descontado'] += $aDescontar;

            Log::info("Descuento automático aplicado: origen {$origenManifiesto} -> {$destino->razon} valor {$aDescontar}");
        }

        $resultado['restante'] = $restante;

        return $resultado;
    }

    /**
     * Endpoint: saldos pendientes (visibles en /saldos) de la misma placa de una solicitud.
     */
    public function saldosPendientesPlaca($ide)
    {
        $solicitud = DB::table('solicitudes')->where('id', $ide)->first();
        if (! $solicitud) {
            return response()->json([]);
        }

        return response()->json($this->obtenerSaldosPendientesPlaca($solicitud));
    }

    /**
     * Lista los servicios de la misma placa que están en /saldos (confirmado = AC,
     * pago_completo = NO, paytype de saldo) con su SALDO TOTAL disponible (> 0).
     */
    private function obtenerSaldosPendientesPlaca($solicitud)
    {
        $placa = $solicitud->placa ?? null;
        if (! $placa) {
            return [];
        }

        $incluidos = ['PM. ANTICIPAR', 'AM. ANTICIPAR', 'CONTADO', 'CONTADO AM.', 'CONTADO PM.', 'ANTICIPO NOCHE'];
        $excluidosPaytype = ['CONTADO', 'CONTADO AM.', 'CONTADO PM.'];
        $excluidosStates = ['Servicio cancelado', 'ANULADO'];

        $candidatos = DB::table('peticiones')
            ->where('placa', $placa)
            ->where('id', '!=', $solicitud->id)
            ->where('confirmado', 'AC')
            ->where('pago_completo', 'NO')
            ->whereNotNull('razon')
            ->whereIn('paytype', $incluidos)
            ->whereNotIn('paytype', $excluidosPaytype)
            ->whereNotIn('states', $excluidosStates)
            ->orderBy('fecha_cargue', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($candidatos->isEmpty()) {
            return [];
        }

        $ids = $candidatos->pluck('id')->all();
        $manifiestos = $candidatos->pluck('razon')->filter()->unique()->all();

        $novedadesSums = DB::table('novedades')
            ->whereIn('manifiesto', $manifiestos)
            ->where('tipo_novedad', '!=', 'ACUERDO DE PAGO')
            ->select('manifiesto', DB::raw('SUM(valor) as total_novedades'))
            ->groupBy('manifiesto')
            ->pluck('total_novedades', 'manifiesto');

        $trasladosSums = DB::table('novedades')
            ->where('tipo_novedad', 'ACUERDO DE PAGO')
            ->whereIn('ide_aplicado', $ids)
            ->select('ide_aplicado', DB::raw('SUM(valor) as total_traslado'))
            ->groupBy('ide_aplicado')
            ->pluck('total_traslado', 'ide_aplicado');

        $resultado = [];
        foreach ($candidatos as $c) {
            $totalNovedades = floatval($novedadesSums[$c->razon] ?? 0) + floatval($trasladosSums[$c->id] ?? 0);
            $saldoTotal = floatval($c->valor_saldo ?? 0) - $totalNovedades;
            if ($saldoTotal <= 0) {
                continue;
            }

            $resultado[] = [
                'id' => $c->id,
                'manifiesto' => $c->razon,
                'saldo_total' => (int) round($saldoTotal),
            ];
        }

        return $resultado;
    }

    /**
     * Aplica el faltante de un TRANSBORDO CONSIGNACION PARCIAL sobre los saldos
     * seleccionados. Crea una novedad DESCUENTO por cada saldo afectado y confirma
     * automáticamente los saldos que quedan totalmente cubiertos.
     *
     * @return array{descontado:int, restante:int}
     */
    private function aplicarDescuentosTransbordoSaldos($solicitud, $faltante, $saldosIds, $usuario, $ahora, $claseTransbordo = 'CONSIGNACION PARCIAL')
    {
        $resultado = ['descontado' => 0, 'restante' => (int) $faltante];

        if (! $solicitud || $faltante <= 0 || empty($saldosIds)) {
            return $resultado;
        }

        $saldosIds = array_map('intval', (array) $saldosIds);
        $elegibles = $this->obtenerSaldosPendientesPlaca($solicitud);
        $origenManifiesto = $solicitud->razon ?? '';
        $restante = (int) $faltante;

        foreach ($elegibles as $saldo) {
            if ($restante <= 0) {
                break;
            }
            if (! in_array((int) $saldo['id'], $saldosIds, true)) {
                continue;
            }

            $saldoTotal = (int) $saldo['saldo_total'];
            if ($saldoTotal <= 0) {
                continue;
            }

            $aDescontar = min($restante, $saldoTotal);

            DB::table('novedades')->insert([
                'ide' => $saldo['id'],
                'placa' => $solicitud->placa,
                'manifiesto' => $saldo['manifiesto'],
                'manifiesto_origen' => $origenManifiesto,
                'tipo_novedad' => 'DESCUENTO',
                'clase_novedad' => null,
                'valor' => $aDescontar,
                'valor_faltante' => 0,
                'cuotas' => 0,
                'nota' => 'Descuento por transbordo (' . $claseTransbordo . ') del manifiesto ' . $origenManifiesto,
                'soporte' => null,
                'update_user' => $usuario,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);

            if ($aDescontar >= $saldoTotal) {
                DB::table('solicitudes')->where('id', $saldo['id'])->update([
                    'confirmado' => 'SI',
                    'fecha_pago_saldo' => $ahora->toDateString(),
                    'nota_ps' => 'DESCUENTO AUTOMATICO',
                ]);
            }

            $restante -= $aDescontar;
            $resultado['descontado'] += $aDescontar;

            Log::info("Descuento por transbordo ({$claseTransbordo}) aplicado: origen {$origenManifiesto} -> {$saldo['manifiesto']} valor {$aDescontar}");
        }

        $resultado['restante'] = $restante;

        return $resultado;
    }

    public function toggleTrafico(Request $request, $id)
    {
        $solicitud = DB::table('solicitudes')->where('id', $id)->first();
        if ($solicitud) {
            $nuevoValor = $solicitud->trafico == 1 ? 0 : 1;
            DB::table('solicitudes')->where('id', $id)->update(['trafico' => $nuevoValor]);

            if ($request->ajax()) {
                return response()->json(['success' => true, 'nuevoValor' => $nuevoValor]);
            }

            return redirect()->back()->with('success', 'El valor del campo trafico ha sido actualizado.');
        }

        if ($request->ajax()) {
            return response()->json(['success' => false, 'message' => 'Solicitud no encontrada.']);
        }

        return redirect()->back()->with('error', 'Solicitud no encontrada.');
    }

    public function generarPrefacturas(Request $request)
    {
        $mmsIds = explode(',', $request->input('guia'));
        $datos = DB::table('infoestatus')->whereIn('guia', $mmsIds)
            ->select('cliente', 'guia', 'fecha_cargue', 'destinatario', 'direccion', 'remesa', 'origen', 'destino', 'valor_cobrar')->get();
        $cliente = $datos->first() ? $datos->first()->cliente : null;
        $total = $datos->sum('valor_cobrar');
        $fecha = Carbon::now()->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY');
        $primero = Carbon::now()->startOfMonth()->format('j/n/Y');
        $ultimo = Carbon::now()->endOfMonth()->format('d/m/Y');

        return view('Generar.prefacturas', compact('datos', 'cliente', 'fecha', 'primero', 'ultimo', 'total'));
    }

    public function generarFacturas(Request $request)
    {
        $mmsIds = explode(',', $request->input('guia'));
        $records = DB::table('infoestatus')->whereIn('guia', $mmsIds)
            ->select(
                'cliente', 'guia', 'fecha_cargue', 'tipo_vehiculo',
                'piezas', 'peso', 'remesa', 'radicado', 'documento_cliente',
                'destinatario', 'origen', 'destino',
                'valor_cliente', 'valor_servicios', 'valor_cobrar'
            )->get();

        $cliente = $records->first() ? $records->first()->cliente : null;

        $datos = collect();
        $total = 0;

        foreach ($records as $record) {
            $radicados = explode('-', $record->radicado ?? '');
            $remesas = preg_split('/[\s-]+/', $record->remesa ?? '', -1, PREG_SPLIT_NO_EMPTY);

            $count = max(count($radicados), count($remesas));
            if ($count < 1) {
                $count = 1;
            }

            $piezasDividido = round(($record->piezas ?? 0) / $count);
            $pesoDividido = ($record->peso ?? 0) / $count;
            $valorClienteDividido = round(($record->valor_cliente ?? 0) / $count);
            $valorServiciosDividido = round(($record->valor_servicios ?? 0) / $count);
            $valorCobrarDividido = round(($record->valor_cobrar ?? 0) / $count);

            for ($i = 0; $i < $count; $i++) {
                $dato = new \stdClass();
                $dato->guia = $record->guia;
                $dato->fecha_cargue = $record->fecha_cargue;
                $dato->tipo_vehiculo = $record->tipo_vehiculo;
                $dato->piezas = $piezasDividido;
                $dato->peso = $pesoDividido;
                $dato->remesa = $remesas[$i] ?? '';
                $dato->radicado = $radicados[$i] ?? '';
                $dato->documento_cliente = $record->documento_cliente;
                $dato->destinatario = $record->destinatario;
                $dato->origen = $record->origen;
                $dato->destino = $record->destino;
                $dato->valor_cliente = $valorClienteDividido;
                $dato->valor_servicios = $valorServiciosDividido;
                $dato->valor_cobrar = $valorCobrarDividido;
                $datos->push($dato);
                $total += $valorCobrarDividido;
            }
        }

        $fecha = Carbon::now()->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY');
        $primero = Carbon::now()->startOfMonth()->format('j/n/Y');
        $ultimo = Carbon::now()->endOfMonth()->format('d/m/Y');

        return view('Generar.facturas', compact('datos', 'cliente', 'fecha', 'primero', 'ultimo', 'total'));
    }

    public function logs(Request $request)
    {
        $year = (int) $request->input('year', Carbon::now()->year);
        $month = (int) $request->input('month', Carbon::now()->month);
        $buscar = trim((string) $request->input('buscar'));

        $query = DB::table('logs')
            ->whereRaw('EXTRACT(YEAR FROM fecha_evento::timestamp) = ?', [$year])
            ->whereRaw('EXTRACT(MONTH FROM fecha_evento::timestamp) = ?', [$month]);

        if ($buscar !== '') {
            $like = '%'.$buscar.'%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('id::text ILIKE ?', [$like])
                    ->orWhere('manifiesto', 'ILIKE', $like);
            });
        }

        $diarias = $query->orderBy('fecha_evento', 'desc')->get();

        $years = DB::table('logs')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM fecha_evento::timestamp) AS year')
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->map(fn ($y) => (int) $y);

        $months = DB::table('logs')
            ->selectRaw('DISTINCT EXTRACT(MONTH FROM fecha_evento::timestamp) AS month')
            ->whereRaw('EXTRACT(YEAR FROM fecha_evento::timestamp) = ?', [$year])
            ->orderBy('month', 'asc')
            ->pluck('month')
            ->map(fn ($m) => (int) $m);

        return view('Solicitud.logs', compact('diarias', 'years', 'months', 'year', 'month', 'buscar'));
    }

    public function aprobar(Request $request, $id)
    {
        if ($request->ajax()) {
            $solicitud = DB::table('solicitudes')->where('id', $id)->first();
            if ($solicitud) {
                if (! $solicitud->avalado) {
                    $cargaone = floatval($solicitud->cargaone ?? 0);
                    $cargatwo = floatval($solicitud->cargatwo ?? 0);
                    $standby = floatval($solicitud->standby ?? 0);
                    $desplazamiento = floatval($solicitud->costo_desplazamiento ?? 0);

                    if (($cargaone + $cargatwo + $standby + $desplazamiento) <= 0) {
                        return response()->json([
                            'success' => false,
                            'message' => 'No se puede aprobar. Al menos uno de los campos (cargue, descargue, standby o desplazamiento) debe ser mayor a 0.',
                        ], 422);
                    }

                    if (is_null($solicitud->soporte)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'No se puede aprobar. El soporte es obligatorio.',
                        ], 422);
                    }

                    DB::table('solicitudes')
                        ->where('id', $id)
                        ->update([
                            'avalado' => true,
                            'usercc' => Auth::user()->name,
                            'datecc' => Carbon::now(),
                        ]);

                    return response()->json(['success' => true]);
                }

                return response()->json(['success' => false, 'message' => 'Ya fue aprobado']);
            }

            return response()->json(['success' => false, 'message' => 'Solicitud no encontrada']);
        }

        return response()->json(['success' => false, 'message' => 'Peticion inválida']);
    }

    public function rechazar(Request $request, $id)
    {
        if ($request->ajax()) {
            $solicitud = DB::table('solicitudes')->where('id', $id)->first();
            if ($solicitud && ! $solicitud->avalado && ! is_null($solicitud->soporte)) {
                DB::table('solicitudes')
                    ->where('id', $id)
                    ->update([
                        'cargaone' => null,
                        'cargatwo' => null,
                        'standby' => null,
                        'costo_desplazamiento' => null,
                        'soporte' => null,
                    ]);

                return response()->json(['success' => true]);
            }

            return response()->json(['success' => false, 'message' => 'No se puede rechazar o solicitud no encontrada']);
        }

        return response()->json(['success' => false, 'message' => 'Peticion inválida']);
    }

    public function verificar(Request $request, $id)
    {
        if ($request->ajax()) {
            $solicitud = DB::table('solicitudes')->where('id', $id)->first();
            if ($solicitud) {
                if (! $solicitud->verificado) {
                    $cargaone = floatval($solicitud->cargaone ?? 0);
                    $cargatwo = floatval($solicitud->cargatwo ?? 0);
                    $standby = floatval($solicitud->standby ?? 0);
                    $desplazamiento = floatval($solicitud->costo_desplazamiento ?? 0);

                    if (($cargaone + $cargatwo + $standby + $desplazamiento) <= 0) {
                        return response()->json([
                            'success' => false,
                            'message' => 'No se puede verificar. Al menos uno de los campos (cargue, descargue, standby o desplazamiento) debe ser mayor a 0.',
                        ], 422);
                    }

                    if (is_null($solicitud->soporte)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'No se puede verificar. El soporte es obligatorio.',
                        ], 422);
                    }

                    DB::table('solicitudes')
                        ->where('id', $id)
                        ->update([
                            'verificado' => true,
                            'fecver' => \Carbon\Carbon::now()->format('Y-m-d'),
                            'fecha_envio' => \Carbon\Carbon::now(),
                        ]);

                    return response()->json(['success' => true]);
                }

                return response()->json(['success' => false, 'message' => 'Ya fue verificado']);
            }

            return response()->json(['success' => false, 'message' => 'Solicitud no encontrada']);
        }

        return response()->json(['success' => false, 'message' => 'Peticion inv├ílida']);
    }

    private function obtenerSiguienteConsecutivo($menu)
    {
        $fecha = Carbon::now('America/Bogota')->toDateString();

        return DB::transaction(function () use ($menu, $fecha) {
            $registro = DB::table('consecutivos_planos')
                ->where('menu', $menu)
                ->where('fecha', $fecha)
                ->lockForUpdate()
                ->first();

            if ($registro) {
                $siguiente = ($registro->ultimo_valor % 99) + 1;
                DB::table('consecutivos_planos')
                    ->where('id', $registro->id)
                    ->update([
                        'ultimo_valor' => $siguiente,
                        'updated_at' => Carbon::now('America/Bogota'),
                    ]);

                return $siguiente;
            }

            DB::table('consecutivos_planos')->insert([
                'menu' => $menu,
                'fecha' => $fecha,
                'ultimo_valor' => 1,
                'created_at' => Carbon::now('America/Bogota'),
                'updated_at' => Carbon::now('America/Bogota'),
            ]);

            return 1;
        });
    }

    public function testSms()
    {
        $smsService = new InfobipSmsService();
        $telefono = '573192997239';

        $msgSimple = "Prueba SMS desde sistema GLE - " . now()->format('H:i:s');
        $resultado = $smsService->send($telefono, $msgSimple);

        $msgAnticipo = "Estimado proveedor, GLE Colombia SAS informa que inicio un proceso de pago por concepto del anticipo correspondiente al manifiesto: TEST-001. RESUMEN: reteica: 10.000, retefuente: 50.000, seguro: 20.000, valor pagado: 500.000";
        $resultadoAnticipo = $smsService->send($telefono, $msgAnticipo);

        $msgSaldo = "Estimado proveedor, GLE Colombia SAS informa que inicio un proceso de pago por concepto del saldo correspondiente al manifiesto: TEST-002. RESUMEN: COSTO: 1.000.000, ANTICIPO: 500.000, EXTRA: 100.000, RETEFUENTE: 50.000, RETEICA: 10.000, SEGURO: 20.000, OTRAS DEDUCCIONES: 30.000, VALOR_SALDO: 490.000";
        $resultadoSaldo = $smsService->send($telefono, $msgSaldo);

        $msgCuenta = "Estimado proveedor, GLE Colombia SAS informa que inicio un proceso de pago por concepto de la cuenta de cobro relacionado al manifiesto: TEST-003. RESUMEN: CARGUE 1: 300.000, CARGUE 2: 200.000, STANDBY: 50.000, COSTO DESPLAZAMIENTO: 100.000, RETEICA: 10.000, RETEFUENTE: 50.000, VALOR TOTAL: 590.000";
        $resultadoCuenta = $smsService->send($telefono, $msgCuenta);

        return response()->json([
            'telefono' => $telefono,
            'prueba_simple' => $resultado,
            'anticipo' => $resultadoAnticipo,
            'saldo' => $resultadoSaldo,
            'cuenta_cobro' => $resultadoCuenta,
            'todos_ok' => $resultado['success'] && $resultadoAnticipo['success'] && $resultadoSaldo['success'] && $resultadoCuenta['success'],
        ]);
    }

    public function enviarPedidoAuto(Request $request, $id)
    {
        if (!$request->ajax()) {
            return response()->json(['success' => false, 'message' => 'Petición inválida'], 400);
        }

        $datapi = DB::table('datapi')->where('id', $id)->first();

        if (!$datapi) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontraron datos en datapi para el ID ' . $id,
            ], 404);
        }

        $payload = [
            'tipo_solicitud' => (int) $datapi->tipo_solicitud,
            'cliente_id' => (int) $datapi->cliente_id,
            'sede_cliente_id' => null,
            'division_id' => null,
            'plataforma_id' => 18,
            'cantidad_vehiculos' => 1,
            'responsable_cargue' => 1,
            'responsable_descargue' => 2,
            'responsable_seguro' => null,
            'referencia_cliente' => null,
            'transportadora_id' => null,
            'costo_compra' => null,
            'observacion' => 'Solicitud creada por API',
            'servicios' => [
                'cargue' => false,
                'descargue' => false,
                'entrada' => false,
                'auxiliar' => [
                    'aplica' => false,
                    'cantidad' => null,
                    'tipo_servicio_id' => null,
                    'proveedor' => null,
                    'observacion' => null,
                ],
                'escolta' => [
                    'aplica' => false,
                    'cantidad' => null,
                    'tipo_servicio_id' => null,
                    'proveedor' => null,
                    'observacion' => null,
                ],
                'acompanamiento' => [
                    'aplica' => false,
                    'cantidad' => null,
                    'tipo_servicio_id' => null,
                    'proveedor' => null,
                    'observacion' => null,
                ],
                'parada' => [
                    'aplica' => false,
                    'cantidad' => null,
                    'tipo_servicio_id' => null,
                    'observacion' => null,
                ],
                'standby' => [
                    'aplica' => false,
                    'cantidad' => null,
                    'observacion' => null,
                ],
            ],
            'detalles' => [
                [
                    'tipo_operacion' => 'G',
                    'tipo_empaque_id' => 4,
                    'naturaleza_id' => 1,
                    'descripcion_producto' => 'Mercancia general',
                    'tipo_producto_id' => 3435,
                    'cantidad' => (int) $datapi->cantidad,
                    'unidad_id' => 1,
                    'unidad_servicio' => 1,
                    'cantidad_unidades' => 0,
                    'valor_declarado' => (int) $datapi->valor_declarado,
                    'remitente_id' => null,
                    'sede_remitente_id' => null,
                    'destinatario_id' => null,
                    'sede_destinatario_id' => null,
                    'ciudad_origen_id' => (int) $datapi->ciudad_origen_id,
                    'ciudad_destino_id' => (int) $datapi->ciudad_destino_id,
                    'ruta_id' => null,
                    'tipo_vehiculo_id' => null,
                    'clase_vehiculo_id' => null,
                    'tipo_carroceria_id' => null,
                    'cantidad_vehiculos' => 1,
                    'fecha_cargue' => $datapi->fecha_cargue,
                    'hora_cargue' => $datapi->hora_cargue,
                    'tiempo_cargue' => 4,
                    'contacto_cargue' => null,
                    'celular_cargue' => null,
                    'observacion_cargue' => null,
                    'fecha_descargue' => $datapi->fecha_descargue,
                    'hora_descargue' => $datapi->hora_descargue,
                    'tiempo_descargue' => 4,
                    'contacto_descargue' => null,
                    'celular_descargue' => null,
                    'observacion_descargue' => null,
                    'tipo_tarifa' => null,
                    'tarifa_id' => null,
                    'tarifa' => null,
                    'contenedor' => [
                        'devuelve_contenedor' => null,
                        'patio_id' => null,
                        'bl' => null,
                        'booking' => null,
                        'tipo_contenedor_id' => null,
                        'tamano' => null,
                        'naviera_id' => null,
                        'peso_vacio' => null,
                    ],
                ],
            ],
        ];

        Log::info('NMV API Payload para ID ' . $id, $payload);

        $nmvService = new \App\Services\NmvApiService();
        $resultado = $nmvService->crearSolicitud($payload);

        if (!$resultado['success']) {
            return response()->json([
                'success' => false,
                'message' => $resultado['message'],
            ], 500);
        }

        $solicitud = $resultado['data']['solicitud'] ?? null;
        $pedidoNumero = $solicitud ? substr($solicitud, -5) : null;

        if (!$pedidoNumero) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo extraer el número de pedido de la respuesta.',
            ], 500);
        }

        DB::table('solicitudes')
            ->where('id', $id)
            ->update([
                'retorno' => $pedidoNumero,
                'pedido_auto' => true,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Pedido creado correctamente.',
            'pedido' => $pedidoNumero,
            'solicitud_completa' => $solicitud,
        ]);
    }
}
