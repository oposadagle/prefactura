<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EnviarSmsAnticipos implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 600;

    public array $ids;

    public function __construct(array $ids)
    {
        $this->ids = $ids;
    }

    public function handle(): void
    {
        $ids = array_values(array_unique(array_filter($this->ids, fn ($id) => is_numeric($id))));

        if (empty($ids)) {
            return;
        }

        $mensajes = [];

        foreach (array_chunk($ids, 500) as $chunk) {
            $registros = DB::table('peticiones')
                ->select(
                    'id', 'razon', 'tpagant', 'pago_completo',
                    'reteica', 'retefuente', 'seguro', 'valor_a_pagar'
                )
                ->whereIn('id', $chunk)
                ->get();

            foreach ($registros as $p) {
                if (empty($p->tpagant)) {
                    Log::warning("EnviarSmsAnticipos: peticion ID={$p->id} tiene tpagant vacio");
                    continue;
                }

                $telefono = trim($p->tpagant);
                if (substr($telefono, 0, 1) !== '+' && strlen($telefono) == 10) {
                    $telefono = '57'.$telefono;
                }
                $telefono = str_replace('+', '', $telefono);

                $val_reteica = number_format(floatval($p->reteica), 0, ',', '.');
                $val_retefuente = number_format(floatval($p->retefuente), 0, ',', '.');
                $val_seguro = number_format(floatval($p->seguro), 0, ',', '.');
                $val_pagar = number_format(floatval($p->valor_a_pagar), 0, ',', '.');

                if ($p->pago_completo === 'SI') {
                    $mensaje = "Estimado proveedor, GLE Colombia SAS informa que inicio un proceso de pago por concepto del anticipo correspondiente al manifiesto: {$p->razon}\n\n".
                               "RESUMEN\n".
                               "reteica: {$val_reteica}\n".
                               "retefuente: {$val_retefuente}\n".
                               "seguro: {$val_seguro}\n".
                               "valor pagado: {$val_pagar}\n\n".
                               '...no responder este mensaje...';
                } else {
                    $mensaje = "Estimado proveedor, GLE Colombia SAS informa que inicio un proceso de pago por concepto del anticipo correspondiente al manifiesto: {$p->razon}\n\n".
                               "RESUMEN\n".
                               "valor pagado: {$val_pagar}\n\n".
                               '...no responder este mensaje...';
                }

                $mensajes[] = ['telefono' => $telefono, 'mensaje' => $mensaje];
            }
        }

        foreach (array_chunk($mensajes, 100) as $lote) {
            EnviarSmsPago::dispatch($lote, 3);
        }

        Log::info('EnviarSmsAnticipos: IDs='.count($ids).', mensajes='.count($mensajes));
    }
}
