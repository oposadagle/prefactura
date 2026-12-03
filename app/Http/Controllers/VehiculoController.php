<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Exports\VehiculosExport;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class VehiculoController extends Controller
{
    private function esEdicionLimitada(): bool
    {
        return auth()->check() && auth()->user()->hasRole('Vehiculos edicion limitada');
    }

    public function index()
    {
        $vehiculos = DB::table('vehiculares')->orderBy('placa')->get();
        foreach ($vehiculos as $vehiculo) {
            $fechaCreacion = $vehiculo->fecha_creacion ? Carbon::parse($vehiculo->fecha_creacion) : null;
            $fechaEvaluacion = $vehiculo->fecha_evaluacion ? Carbon::parse($vehiculo->fecha_evaluacion) : null;
            $fechaMayor = null;
            if ($fechaCreacion && $fechaEvaluacion) {
                $fechaMayor = $fechaCreacion->greaterThan($fechaEvaluacion) ? $fechaCreacion : $fechaEvaluacion;
            } elseif ($fechaCreacion) {
                $fechaMayor = $fechaCreacion;
            } elseif ($fechaEvaluacion) {
                $fechaMayor = $fechaEvaluacion;
            }
            $vehiculo->fecha_calculada = $fechaMayor ? $fechaMayor->addYear()->format('Y-m-d') : null;
        }
        $soloLectura = auth()->user()->hasRole('Control trafico');
        $edicionLimitada = $this->esEdicionLimitada();

        return view('Vehiculo.index', compact('vehiculos', 'soloLectura', 'edicionLimitada'));
    }

    public function vehicular()
    {
        return Excel::download(new VehiculosExport, 'vehiculos.xlsx');
    }

    public function pendientesBancarios()
    {
        $vehiculos = DB::table('vehiculos')
            ->where('states', 'PENDIENTE')
            ->where('creado', false)
            ->orderBy('created_at', 'desc')
            ->get();
            
        return view('Vehiculo.pendientes', compact('vehiculos'));
    }

    public function historialBancario()
    {
        $vehiculos = DB::table('vehiculos')
            ->where('creado', true)
            ->whereNotNull('certia_base64')
            ->orderBy('created_at', 'desc')
            ->get();
            
        return view('Vehiculo.historial_bancario', compact('vehiculos'));
    }

    public function toggleCreado($id)
    {
        if ($this->esEdicionLimitada()) {
            abort(403);
        }

        $vehiculo = DB::table('vehiculos')->where('id', $id)->first();
        if ($vehiculo) {
            DB::table('vehiculos')->where('id', $id)->update(['creado' => true]);
            return back()->with('success', 'Estado modificado correctamente.');
        }
        return back()->with('error', 'Vehículo no encontrado.');
    }

    public function create()
    {
        if ($this->esEdicionLimitada()) {
            abort(403);
        }

        $tipos = DB::table('tipo_vehiculos')->get();
        return view('Vehiculo.create', compact('tipos'));
    }

    public function store(Request $request)
    {
        if ($this->esEdicionLimitada()) {
            abort(403);
        }

        //dd($request->all());
        $fields = [
            'placa' => 'required',
            'conductor' => 'required',
            'cedula_conductor' => 'required|numeric',
            'telefono_conductor' => 'required|numeric',
            'propietario' => 'required',
            'cedpro' => 'required|numeric',
            'pagant' => 'required',
            'pagsal' => 'required',
            'tipo_vehiculo' => 'required',
            'creado_contable' => 'required',
            'usuario_gps' => 'required',
            'clave_gps' => 'required',
            'empresa_gps' => 'required',
            'estudio_seguridad' => 'required',
            'ano_fabricacion' => ['digits:4', 'gte:1900'],
            'soat' => 'required',
            'tecnomecanica' => 'required',
            'simur' => 'required',
            'simit' => 'required',
            'ica' => 'required|in:SI,NO',
            'compraventa' => 'required|in:SI,NO',
            'fechacventa' => 'nullable|date',
            'certia' => 'required|file|mimes:pdf,png,jpg,jpeg|max:2048',
            'certib' => 'nullable|file|mimes:pdf,png,jpg,jpeg|max:2048',
            'refpera' => 'required|string|max:100',
            'cela' => 'required|numeric',
            'parenta' => 'required|string|max:50',
            'refperb' => 'required|string|max:100',
            'celb' => 'required|numeric',
            'parentb' => 'required|string|max:50',
            'esegcon' => 'nullable|date',
        ];

        $message = [
            'ano_fabricacion.gte' => 'El año digitado no pertenece a esta generación',
            'ica.required' => 'El campo ICA es obligatorio.',
            'refpera.required' => 'La referencia personal A es obligatoria.',
            'cela.required' => 'El celular A es obligatorio.',
            'cela.numeric' => 'El celular A debe ser un número.',
            'parenta.required' => 'El parentesco A es obligatorio.',
            'refperb.required' => 'La referencia personal B es obligatoria.',
            'celb.required' => 'El celular B es obligatorio.',
            'celb.numeric' => 'El celular B debe ser un número.',
            'parentb.required' => 'El parentesco B es obligatorio.',
            'esegcon.date' => 'La fecha ES conductor no es válida.',
            'certia.required' => 'El certificado bancario 1 es obligatorio.',
            'certia.mimes' => 'El certificado bancario 1 debe ser un archivo PDF, PNG o JPG.',
            'certib.mimes' => 'El certificado bancario 2 debe ser un archivo PDF, PNG o JPG.',
        ];

        $validator = validator($request->all(), $fields, $message);
        
        if ($validator->fails()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Error de validación',
                    'errors' => $validator->errors()
                ], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        try {
            $dataVehiculo = $request->except(['_token', 'certia', 'certib']);

            // Manejar subida de certificados bancarios (Ahora a BD)
            if ($request->hasFile('certia')) {
                $file = $request->file('certia');
                $mimeType = $file->getMimeType();
                $base64 = base64_encode(file_get_contents($file->getRealPath()));
                $dataVehiculo['certia_base64'] = 'data:' . $mimeType . ';base64,' . $base64;
            }

            if ($request->hasFile('certib')) {
                $file = $request->file('certib');
                $mimeType = $file->getMimeType();
                $base64 = base64_encode(file_get_contents($file->getRealPath()));
                $dataVehiculo['certib_base64'] = 'data:' . $mimeType . ';base64,' . $base64;
            }

            // Agregar los campos de auditoría
            $dataVehiculo['fecha_creacion'] = now();
            $dataVehiculo['create_user'] = Auth::user()->name;
            $dataVehiculo['update_user'] = Auth::user()->name;
            $dataVehiculo['created_at'] = now();
            $dataVehiculo['updated_at'] = now();

            DB::table('vehiculos')->insert($dataVehiculo);

            // Dispatch SMS notifications
            $smsService = new \App\Services\InfobipSmsService();
            $numeros = ['573148289419', '573116335766'];
            $placa = $request->input('placa');
            $mensaje = "Buen dia, Se acaba de crear un nuevo vehiculo con placa {$placa}. Por favor revisar en la opcion Datos bancarios del sistema. Atentamente, Sistema de notificaciones GLE";

            foreach ($numeros as $telefono) {
                $resultado = $smsService->send($telefono, $mensaje);
                if (! $resultado['success']) {
                    \Illuminate\Support\Facades\Log::warning("Fallo SMS vehiculo a {$telefono}. Placa: {$placa}. Error: " . ($resultado['error'] ?? 'Desconocido'));
                }
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Vehículo creado correctamente'
                ], 201);
            }

            return back()->with('success', 'Vehículo creado correctamente');
        } catch (\Exception $e) {
            \Log::error('Error al crear vehículo: ' . $e->getMessage());
            
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Error al guardar el vehículo: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->with('error', 'Error al guardar el vehículo: ' . $e->getMessage())->withInput();
        }
    }

    public function edit($id)
    {
        $datos = DB::table('vehiculos')->where('id', $id)->first();
        $tipos = DB::table('tipo_vehiculos')->get();
        $edicionLimitada = $this->esEdicionLimitada();

        return view('Vehiculo.edit', compact('tipos', 'datos', 'edicionLimitada'));
    }

    public function edit2($id)
    {
        if ($this->esEdicionLimitada()) {
            abort(403);
        }

        $datos = DB::table('vehiculares')->where('id', $id)->first();
        return view('Vehiculo.edit2', compact('datos'));
    }

    public function update(Request $request, $id)
    {
        if ($this->esEdicionLimitada()) {
            $this->validate($request, [
                'facele' => 'required|in:SI,NO',
                'ica' => 'required|in:SI,NO',
            ]);

            DB::table('vehiculos')->where('id', '=', $id)->update([
                'facele' => $request->facele,
                'ica' => $request->ica,
            ]);

            return back()->with('success', 'Vehículo actualizado correctamente');
        }

        $fields = [
            'ano_fabricacion' => ['digits:4', 'gte:1900'],
            'cedula_conductor' => 'numeric',
            'cedpro' => 'numeric',
            'cedten' => 'numeric',
            'ica' => 'required|in:SI,NO',
            'compraventa' => 'required|in:SI,NO',
            'fechacventa' => 'nullable|date',
            'certia' => 'nullable|file|mimes:pdf,png,jpg,jpeg|max:2048',
            'certib' => 'nullable|file|mimes:pdf,png,jpg,jpeg|max:2048',
            'refpera' => 'nullable|string|max:100',
            'cela' => 'nullable|numeric',
            'parenta' => 'nullable|string|max:50',
            'refperb' => 'nullable|string|max:100',
            'celb' => 'nullable|numeric',
            'parentb' => 'nullable|string|max:50',
            'esegcon' => 'nullable|date',
        ];
        $message = [
            'ano_fabricacion.gte' => 'El año digitado no pertenece a esta generación',
            'cedula_conductor.numeric' => 'La cedula del conductor corresponde a un número',
            'cedpro.numeric' => 'La cedula del propietario corresponde a un número',
            'cedten.numeric' => 'La cedula del tenedor corresponde a un número',
            'cela.numeric' => 'El celular A debe ser un número.',
            'celb.numeric' => 'El celular B debe ser un número.',
            'esegcon.date' => 'La fecha ES conductor no es válida.',
            'ica.required' => 'El campo ICA es obligatorio.',
            'certia.mimes' => 'El certificado bancario 1 debe ser un archivo PDF, PNG o JPG.',
            'certib.mimes' => 'El certificado bancario 2 debe ser un archivo PDF, PNG o JPG.',
        ];
        $this->validate($request, $fields, $message);
        $dataVehiculos = request()->except(['_token', '_method', 'placa', 'certia', 'certib']);

        // Manejar subida de certificados bancarios (Ahora a BD)
        if ($request->hasFile('certia')) {
            $file = $request->file('certia');
            $mimeType = $file->getMimeType();
            $base64 = base64_encode(file_get_contents($file->getRealPath()));
            $dataVehiculos['certia_base64'] = 'data:' . $mimeType . ';base64,' . $base64;
        } else {
            unset($dataVehiculos['certia']); // Evitar sobreescribir con nulo
        }

        if ($request->hasFile('certib')) {
            $file = $request->file('certib');
            $mimeType = $file->getMimeType();
            $base64 = base64_encode(file_get_contents($file->getRealPath()));
            $dataVehiculos['certib_base64'] = 'data:' . $mimeType . ';base64,' . $base64;
        } else {
            unset($dataVehiculos['certib']); // Evitar sobreescribir con nulo
        }

        DB::table('vehiculos')->where('id', '=', $id)->update($dataVehiculos);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Vehículo modificado correctamente'
            ]);
        }

        return back()->with('success', 'Vehiculo modificado correctamente');
    }

    public function update2(Request $request, $id)
    {
        if ($this->esEdicionLimitada()) {
            abort(403);
        }

        $fields = [
            'requisitos' => 'required',
            'estudio_seguridad' => 'required',
            'acuerdo_seguridad' => 'required',
            'evaluacion' => 'required',
            'nota_evaluacion' => 'required',
            'fecha_evaluacion' => 'required'
        ];
        $message = [
            'requisitos.required' => 'El campo requisitos es obligatorio',
            'estudio_seguridad.required' => 'El campo estudio de seguridad es obligatorio',
            'acuerdo_seguridad.required' => 'El campo acuerdo de seguridad es obligatorio',
            'evaluacion.required' => 'El campo evaluación es obligatorio',
            'nota_evaluacion.required' => 'El campo nota de evaluación es obligatorio',
            'fecha_evaluacion.required' => 'El campo fecha de evaluación es obligatorio'
        ];
        $this->validate($request, $fields, $message);
        $dataVehiculos = request()->only(['requisitos', 'estudio_seguridad', 'acuerdo_seguridad', 'evaluacion', 'nota_evaluacion', 'fecha_evaluacion']);
        DB::table('vehiculos')->where('id', '=', $id)->update($dataVehiculos);
        return back()->with('success', 'Vehiculo modificado correctamente');
    }

    public function destroy($id)
    {
        if ($this->esEdicionLimitada()) {
            abort(403);
        }

        $event = DB::table('vehiculos')->where('id', $id)->first();
        if ($event) {
            DB::table('vehiculos')->where('id', $id)->delete();
            return back()->with('success', 'Vehículo eliminado correctamente');
        } else {
            return back()->with('error', 'No se pudo encontrar el vehículo');
        }
    }

    public function getVehiculos()
    {
        $vehiculos = DB::table('vehiculos')->select('placa')->get();
        return response()->json($vehiculos);
    }

    public function getVehiculoByPlaca($placa)
    {
        $vehiculo = DB::table('vehiculos')->where('placa', $placa)->first();
        return response()->json($vehiculo);
    }
    
    public function showCertificado($id, $tipo)
    {
        $vehiculo = DB::table('vehiculos')->where('id', $id)->first();
        if (!$vehiculo) abort(404);

        $campo = $tipo == 'a' ? 'certia_base64' : 'certib_base64';
        $data = $vehiculo->$campo;

        if (!$data) abort(404);

        if (strpos($data, 'data:') === 0) {
            list($type, $data) = explode(';', $data);
            list(, $data)      = explode(',', $data);
            $mimeType = str_replace('data:', '', $type);
            $fileData = base64_decode($data);
            
            $ext = strpos($mimeType, 'pdf') !== false ? 'pdf' : 'png';

            return response($fileData)
                ->header('Content-Type', $mimeType)
                ->header('Content-Disposition', 'inline; filename="certificado_' . $tipo . '_' . $id . '.' . $ext . '"');
        }

        // Si es una ruta antigua o no está en base64
        abort(404);
    }
}
