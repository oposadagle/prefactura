<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW public.logs AS
 SELECT a.solicitud_id AS id,
    b.name AS usuario,
    a.razon AS manifiesto,
        CASE
            WHEN a.campo::text = 'enviado'::text THEN 'Enviado para anticipar'::text
            WHEN a.campo::text = 'confirmado'::text THEN 'Anticipo confirmado'::text
            WHEN a.campo::text = 'razon'::text THEN 'MANIFIESTO modificado'::text
            WHEN a.campo::text = 'placa'::text THEN 'PLACA modificada'::text
            WHEN a.campo::text = 'costo'::text THEN 'COSTO modificado'::text
            ELSE a.campo::text
        END AS evento,
    (((a.created_at AT TIME ZONE 'UTC'::text) AT TIME ZONE 'America/Bogota'::text)) AS fecha_evento,
    a.ip_address,
    a.user_agent
   FROM solicitudes_logs a
     LEFT JOIN users b ON a.user_id = b.id
UNION ALL
 SELECT 0 AS id,
    b.name AS usuario,
    'NO APLICA'::text AS manifiesto,
    a.event AS evento,
    (((a.created_at AT TIME ZONE 'UTC'::text) AT TIME ZONE 'America/Bogota'::text)) AS fecha_evento,
    a.ip_address,
    a.user_agent
   FROM user_logs a
     LEFT JOIN users b ON a.user_id = b.id;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW public.logs AS
 SELECT a.solicitud_id AS id,
    b.name AS usuario,
    a.razon AS manifiesto,
        CASE
            WHEN a.campo::text = 'enviado'::text THEN 'Enviado para anticipar'::text
            ELSE 'Anticipo confirmado'::text
        END AS evento,
    (((a.created_at AT TIME ZONE 'UTC'::text) AT TIME ZONE 'America/Bogota'::text)) AS fecha_evento,
    a.ip_address,
    a.user_agent
   FROM solicitudes_logs a
     LEFT JOIN users b ON a.user_id = b.id
UNION ALL
 SELECT 0 AS id,
    b.name AS usuario,
    'NO APLICA'::text AS manifiesto,
    a.event AS evento,
    (((a.created_at AT TIME ZONE 'UTC'::text) AT TIME ZONE 'America/Bogota'::text)) AS fecha_evento,
    a.ip_address,
    a.user_agent
   FROM user_logs a
     LEFT JOIN users b ON a.user_id = b.id;
SQL);
    }
};
