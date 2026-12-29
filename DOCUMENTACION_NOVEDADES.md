# Documentación funcional — Novedades (GLE Prefactura)

**Aplicación:** Laravel + PostgreSQL (Prefactura / Masivos)  
**Fecha:** 28/12/2026  
**Código principal:** `app/Http/Controllers/SolicitudController.php`
- `guardarNovedad()` — creación de novedades
- `descontarFaltanteEnSaldosNoConfirmados()` — descuento automático contra saldos
- `aplicarCuotasAcuerdo()`, `aplicarCuotasPendientesPlaca()`, `aplicarAcuerdosPendientesPlaca()` — manejo de acuerdos de pago
- `registroNovedades()` — vista administrativa (solo `sara.ortiz@glecolombia.com`)

**Vistas donde se reflejan:** `/solicitud`, `/historico`, `/anticipos`, `/anticipo`, `/saldos`, `/historico-saldos`, `/infoestatus`, `/congelado`, `/registro-novedades`.

---

## 1. Conceptos generales

### 1.1 Campos de la tabla `novedades`

| Campo | Descripción |
|---|---|
| `id` | Consecutivo de la novedad |
| `ide` | Id de la solicitud/servicio afectado (`solicitudes.id`) |
| `placa` | Placa del servicio al crear la novedad |
| `manifiesto` | Manifiesto (`razon`) del servicio donde se registra la novedad |
| `manifiesto_origen` | Manifiesto desde donde viene un `DESCUENTO` automático |
| `estado` | `Pendiente` (default) / `Confirmado` (cuando se sube la liquidación PDF) |
| `liquidacion` | PDF de liquidación en base64 |
| `fecha_liquidacion` | Fecha/hora en que se subió la liquidación |
| `tipo_novedad` | Uno de los 12 tipos documentados abajo |
| `clase_novedad` | Subclase: `DEVOLUCION TOTAL` / `DEVOLUCION PARCIAL` (VIAJE CANCELADO) |
| `valor` | Valor de la novedad (su significado depende del tipo) |
| `valor_faltante` | Parte del valor que no se pudo descontar y queda como deuda |
| `cuotas` | Cuotas del acuerdo de pago (0–3; 0–1 si hay viaje cancelado con faltante) |
| `ide_aplicado` | Servicio destino al que se traslada un `ACUERDO DE PAGO` (pago completo) |
| `nota` | Observación |
| `soporte` | Archivo de soporte en base64 (jpg/png/pdf) |
| `update_user` | Usuario que registra (o `sistema` en descuentos automáticos) |
| `created_at` / `updated_at` | Fecha de creación / actualización |

### 1.2 Grupos de novedades

| Grupo | Tipos | Efecto base |
|---|---|---|
| **Costo (resta)** | `AUXILIARES`, `PUNTO NO CARGADO`, `TRANSBORDO`, `TIPOLOGIA DE VEHICULO` | Restan de `solicitudes.costo` |
| **Costo (suma)** | `PUNTO ADICIONAL` | Suma a `solicitudes.costo` |
| **Saldo (resta)** | `AVERIA`, `DAÑO A TERCEROS`, `ESCOLTA Y CANDADO SATELITAL`, `HURTO`, `PENALIZACIONES` | Restan del `VALOR SALDO` (se reflejan como NOVEDADES en las vistas) |
| **Especiales** | `ACUERDO DE PAGO`, `VIAJE CANCELADO` | Lógica propia (ver secciones 3.1 y 3.11) |
| **Sistema (no está en el selector)** | `DESCUENTO`, `PENDIENTES` | Ver sección 5 |

### 1.3 ¿Cuándo se considera que el pago ya está completo?

Al crear una novedad (distinta de `ACUERDO DE PAGO` y `VIAJE CANCELADO`, que tienen su propio flujo) el sistema evalúa:

```php
$pagoCompleto = in_array($paytype, ['CONTADO', 'CONTADO AM.', 'CONTADO PM.'])
    || $confirmado === 'SI';
```

- **Pago completo** (`CONTADO`, `CONTADO AM.`, `CONTADO PM.` o saldo ya confirmado `confirmado = 'SI'`):
  - La novedad **no descuenta el servicio actual** (salvo `PUNTO ADICIONAL`, que siempre suma al costo).
  - **Todo el `valor` pasa a `valor_faltante`**.
  - La placa queda bloqueada hasta que se registre un `ACUERDO DE PAGO`.
- **Pago pendiente** (anticipo/saldo aún no confirmados):
  - Tipos de costo → restan de `solicitudes.costo`.
  - Tipos de saldo → se descuentan del `VALOR SALDO` en las vistas; si el valor supera el `valor_saldo`, el excedente pasa a `valor_faltante`.

### 1.4 Faltante

- Se guarda en `novedades.valor_faltante`.
- **Faltante por servicio** = `SUM(valor_faltante)` de novedades con `valor_faltante > 0` y `tipo_novedad != 'ACUERDO DE PAGO'`.
- Se muestra en:
  - Botón NOVEDAD de `/solicitud` e `/historico` (`data-faltante`).
  - Columna **FALTANTE** de `/infoestatus`.
- **Bloqueo de placa:** si una placa tiene alguna novedad con `valor_faltante > 0` (excluyendo `ACUERDO DE PAGO`), la placa **se excluye del selector editable PLACA** en `/solicitud`. Se rehabilita cuando un `ACUERDO DE PAGO` resuelve el faltante (lo pone en 0).

### 1.5 Cómo se calculan las NOVEDADES en las vistas

En general, las vistas calculan:

```
NOVEDADES propias = SUM(novedades.valor) del manifiesto/ide
                    donde tipo_novedad != 'ACUERDO DE PAGO'
```

Es decir, **todos los tipos excepto `ACUERDO DE PAGO`** entran en la suma de NOVEDADES (incluidos los de costo, los de saldo, `VIAJE CANCELADO`, `DESCUENTO` y `PUNTO ADICIONAL`).

Además, los **traslados de ACUERDO DE PAGO** se suman aparte:

```
total_traslado = SUM(novedades.valor) donde tipo_novedad = 'ACUERDO DE PAGO'
                 e ide_aplicado = id del servicio
```

Y en `/anticipos`, `/anticipo` y `/saldos`:

```
total_novedades = NOVEDADES propias + total_traslado
```

### 1.6 Permisos y requisitos del botón NOVEDAD

- Permiso Spatie **`novedades`**: muestra la columna NOVEDAD y habilita el botón `+`.
- Permiso Spatie **`acuerdo`**: muestra la opción `ACUERDO DE PAGO` en el modal.
- El botón `+` se habilita si:
  1. `razon` no vacía,
  2. `costo > 0`,
  3. `paytype` ∈ `PM. ANTICIPAR`, `AM. ANTICIPAR`, `CONTADO`, `CONTADO AM.`, `CONTADO PM.`, `ANTICIPO NOCHE`,
  4. `states != 'Servicio cancelado'`.

### 1.7 Campos del modal según el tipo

| Tipo | Valor | Clase | Nota | Soporte | Cuotas |
|---|---|---|---|---|---|
| Costo / Saldo (resta) | Manual (obligatorio) | No | Opcional | Opcional (jpg/png/pdf) | No |
| `PUNTO ADICIONAL` | Manual | No | Opcional | Opcional | No |
| `VIAJE CANCELADO` | Prellenado con el anticipo (editable solo si es parcial) | Obligatoria: `DEVOLUCION TOTAL` / `DEVOLUCION PARCIAL` | Obligatoria | Obligatorio | No |
| `ACUERDO DE PAGO` | Prellenado con el faltante (no editable) | No | Opcional; si cuotas = 0 se fuerza `"Acuerdo de pago en perdida."` | No | 0–3 (0–1 si hay viaje cancelado con faltante) |

---

## 2. Tabla resumen de los 12 tipos

| Tipo | Qué representa el `valor` | Pago pendiente | Pago completo | Dónde se descuenta / suma | ¿Genera faltante? |
|---|---|---|---|---|---|
| `ACUERDO DE PAGO` | Faltante a resolver / trasladar | Resuelve el faltante del servicio; con cuotas > 0 descuenta cuotas en `deducciones` de otros servicios de la placa | Va a saldos sin confirmar de la placa (`DESCUENTO`) y/o se traslada al siguiente servicio (`ide_aplicado`) | No entra en suma NOVEDADES del origen; en el destino trasladado descuenta según sección 3.1 | No (el faltante queda en 0 en el origen) |
| `AUXILIARES` | Valor del auxiliar | Resta de `solicitudes.costo` | Todo a `valor_faltante` | **COSTO** (`solicitudes.costo`) y por ende el `VALOR SALDO` derivado; en NOVEDADES de las vistas | Sí: excedente sobre el costo actual (o todo el valor si pago completo) |
| `AVERIA` | Valor del descuento | Se refleja en NOVEDADES y resta en `SALDO TOTAL` | Todo a `valor_faltante` | **VALOR SALDO / SALDO TOTAL** vía columna NOVEDADES | Sí: excedente sobre `valor_saldo` (o todo el valor si pago completo) |
| `DAÑO A TERCEROS` | Valor del descuento | Igual que AVERIA | Todo a `valor_faltante` | **VALOR SALDO / SALDO TOTAL** vía NOVEDADES | Igual que AVERIA |
| `ESCOLTA Y CANDADO SATELITAL` (se muestra como **ESCOLTA**) | Valor del descuento | Igual que AVERIA | Todo a `valor_faltante` | **VALOR SALDO / SALDO TOTAL** vía NOVEDADES | Igual que AVERIA |
| `HURTO` | Valor del descuento | Igual que AVERIA | Todo a `valor_faltante` | **VALOR SALDO / SALDO TOTAL** vía NOVEDADES | Igual que AVERIA |
| `PENALIZACIONES` | Valor del descuento | Igual que AVERIA | Todo a `valor_faltante` | **VALOR SALDO / SALDO TOTAL** vía NOVEDADES | Igual que AVERIA |
| `PUNTO ADICIONAL` | Valor adicional | **Suma** a `solicitudes.costo` | **También suma** a `solicitudes.costo` | **COSTO** (`solicitudes.costo`) y en NOVEDADES de las vistas | No |
| `PUNTO NO CARGADO` | Valor del descuento | Resta de `solicitudes.costo` | Todo a `valor_faltante` | **COSTO** (`solicitudes.costo`) | Sí: excedente sobre el costo actual (o todo si pago completo) |
| `TRANSBORDO` | Valor del descuento | Resta de `solicitudes.costo` | Todo a `valor_faltante` | **COSTO** (`solicitudes.costo`) | Sí: excedente sobre el costo actual (o todo si pago completo) |
| `TIPOLOGIA DE VEHICULO` | Valor del descuento | Resta de `solicitudes.costo` (observación en `nota`) | Todo a `valor_faltante` | **COSTO** (`solicitudes.costo`) | Sí: excedente sobre el costo actual (o todo si pago completo) |
| `VIAJE CANCELADO` | Valor del anticipo devuelto | No aplica (flujo propio) | No aplica | Saca el servicio de Saldos (`confirmado = 'VC'`); el valor queda como referencia de la devolución | Sí, en devolución parcial: `anticipo − valor` |

---

## 3. Detalle por tipo de novedad

### 3.1 ACUERDO DE PAGO

- **Requisito:** permiso `acuerdo`. Solo se puede registrar si el servicio tiene faltante (`SUM(valor_faltante)` de novedades del `ide` excluyendo `ACUERDO DE PAGO` > 0); si es 0 devuelve error.
- **Valor:** se prellena con el faltante (no editable).
- **Cuotas:** 0 a 3. Si el servicio tiene un `VIAJE CANCELADO` con faltante, máximo 1. Si `cuotas = 0`, la nota se fuerza a `"Acuerdo de pago en perdida."`.
- **Al guardar:** se resuelve el faltante del servicio origen (todas sus novedades con `valor_faltante > 0` pasan a 0) → la placa se rehabilita en `/solicitud`.

#### Caso A — Pago pendiente (no CONTADO y `confirmado != 'SI'`)

- Se guarda `ACUERDO DE PAGO` con:
  - `valor = faltante`
  - `valor_faltante = faltante` si `cuotas > 0`, o `0` si `cuotas = 0`
  - `cuotas = cuotas`
- Si `cuotas > 0`: `aplicarCuotasAcuerdo()` busca **servicios de la misma placa** (distintos del `ide` del acuerdo, con `paytype` en `PM. ANTICIPAR`, `AM. ANTICIPAR`, `CONTADO`, `CONTADO AM.`, `CONTADO PM.`, `ANTICIPO NOCHE`, no cancelados y con `valor_saldo > deducciones`), ordenados por `fecha_cargue` ascendente. Por cada cuota:
  - Calcula `valorCuota = round(valor / cuotas)`.
  - Toma el primer servicio que cumpla y le **incrementa `solicitudes.deducciones`** en `min(valorCuota, restante)`.
  - Reduce el `valor_faltante` del acuerdo en lo aplicado.
  - Efecto visible: `deducciones` es la columna **OTROS** en `/anticipo` y se resta en el **SALDO TOTAL** de `/anticipo` y `/anticipos`.
- Al asignar una placa a un servicio nuevo (`/solicitud/update`, campo `placa`), `aplicarCuotasPendientesPlaca()` aplica una cuota de los acuerdos pendientes de la placa (`valor_faltante > 0` y `cuotas > 0`) a `deducciones` del nuevo servicio, si su `valor_saldo > deducciones`.

#### Caso B — Pago completo (CONTADO/AM/PM o `confirmado = 'SI'`)

El descuento no puede aplicarse al mismo servicio. Se ejecuta en dos pasos:

1. **Si el origen es CONTADO** (`CONTADO`, `CONTADO AM.`, `CONTADO PM.`): `descontarFaltanteEnSaldosNoConfirmados()` descuenta primero contra **saldos sin confirmar de la misma placa**:
   - Busca servicios de la placa con `confirmado = 'AC'` y `paytype` en `PM. ANTICIPAR`, `AM. ANTICIPAR`, `ANTICIPO NOCHE` (los que se ven en `/saldos`), ordenados por `fecha_cargue` ascendente.
   - Por cada uno calcula: `disponible = valor_saldo − novedades propias (excepto ACUERDO DE PAGO) − traslados de acuerdos (ide_aplicado)`.
   - Crea una novedad **`DESCUENTO`** en el servicio destino por `min(restante, disponible)`:
     - `ide` = servicio destino, `manifiesto` = manifiesto destino, `manifiesto_origen` = manifiesto origen, `valor` = monto descontado, `update_user = 'sistema'`, fecha/hora actual, `valor_faltante = 0`.
   - Si el descuento cubre **todo** el disponible → **confirmación automática del saldo** del destino: `confirmado = 'SI'`, `fecha_pago_saldo = hoy`, `nota_ps = 'DESCUENTO AUTOMATICO'`.
   - Si el descuento es **menor** al disponible → el destino permanece en `/saldos` con el saldo restante.
   - Continúa con los demás servicios de la placa hasta agotar el faltante.
   - El `DESCUENTO` se descuenta del `SALDO TOTAL` del destino (es una novedad más del destino) y se muestra en su DETALLE como `origen → destino`.
2. **Sobrante (o todo el faltante si el origen no es CONTADO):** se busca el **siguiente servicio de la misma placa** con `fecha_cargue >` la del origen, ordenado por `fecha_cargue` y `id` ascendente, y se guarda su `id` en `ide_aplicado`.
   - Si aún no existe, `ide_aplicado = null`. Al asignar la placa a un servicio nuevo, `aplicarAcuerdosPendientesPlaca()` enlaza los acuerdos pendientes (`ide_aplicado IS NULL`, `valor > 0`, `valor_faltante = 0`) a ese nuevo servicio.
   - El `ACUERDO DE PAGO` se guarda con `valor = sobrante` (0 si todo se cubrió con saldos), `valor_faltante = 0`, y en la nota registra: `Faltante | Descuento automático en saldos | Trasladado al siguiente servicio`.
   - **En el servicio destino** (donde `ide_aplicado = id` del destino):
     - `/anticipos` y `/anticipo`: si el destino es **CONTADO**, el traslado resta del **VALOR A PAGAR**; si es **no CONTADO**, resta del **SALDO TOTAL** (como parte de NOVEDADES).
     - `/saldos`: resta del **SALDO TOTAL** (como NOVEDADES).
     - El modal DETALLE muestra `manifiesto_origen → manifiesto` (ej. `202607310089262 → 123456789101234`).
- El `ACUERDO DE PAGO` **no se incluye** en la suma de NOVEDADES del origen; en el origen solo queda como registro del acuerdo/traslado.

---

### 3.2 AUXILIARES

- **Grupo:** costo (resta).
- **Valor:** valor del auxiliar.
- **Pago pendiente:**
  - Resta el valor de `solicitudes.costo`: `nuevoCosto = max(0, costo − valor)`.
  - Faltante: `max(0, valor − costo actual)`.
  - Ejemplo: costo 1.000.000, novedad 150.000 → costo 850.000, faltante 0. Novedad 1.200.000 → costo 0, faltante 200.000.
- **Pago completo:** no modifica `costo`; `valor_faltante = valor`.
- **Dónde se ve:** columna COSTO / costo del servicio; el costo alimenta el `valor_saldo` de la vista `peticiones`; también aparece en la columna NOVEDADES de las vistas que suman novedades del manifiesto.

### 3.3 AVERIA

- **Grupo:** saldo (resta).
- **Valor:** valor a descontar del saldo.
- **Pago pendiente:**
  - No modifica columnas de `solicitudes` directamente; el descuento se refleja en las vistas por la suma de NOVEDADES del manifiesto.
  - Faltante: `max(0, valor − valor_saldo)` (se compara contra el `valor_saldo` actual de la vista `peticiones`).
- **Pago completo:** todo el valor a `valor_faltante`; no descuenta el servicio actual.
- **Dónde se ve:** `NOVEDADES` y `SALDO TOTAL` de `/anticipo`, `/anticipos`, `/saldos`, `/infoestatus`, `/congelado`; DETALLE en los modales. En `/solicitud` el valor queda en el detalle y el faltante en `data-faltante`.

### 3.4 DAÑO A TERCEROS

- Igual funcionamiento que AVERIA (grupo saldo, resta del VALOR SALDO / SALDO TOTAL vía NOVEDADES; excedente sobre `valor_saldo` → faltante; pago completo → todo a faltante).

### 3.5 ESCOLTA Y CANDADO SATELITAL (se muestra como ESCOLTA)

- **Valor en BD:** `ESCOLTA Y CANDADO SATELITAL` (es el mismo que se muestra en el selector como **ESCOLTA**; el valor guardado no cambia).
- Igual funcionamiento que AVERIA (grupo saldo, resta del VALOR SALDO / SALDO TOTAL vía NOVEDADES; excedente → faltante; pago completo → todo a faltante).

### 3.6 HURTO

- Igual funcionamiento que AVERIA (grupo saldo, resta del VALOR SALDO / SALDO TOTAL vía NOVEDADES; excedente → faltante; pago completo → todo a faltante).

### 3.7 PENALIZACIONES

- Igual funcionamiento que AVERIA (grupo saldo, resta del VALOR SALDO / SALDO TOTAL vía NOVEDADES; excedente → faltante; pago completo → todo a faltante).

### 3.8 PUNTO ADICIONAL

- **Grupo:** costo (suma).
- **Valor:** valor adicional a reconocer.
- **Siempre suma:** `solicitudes.costo += valor` (también cuando el pago ya está completo; es el único tipo que no sigue la regla de faltante por pago completo).
- **No genera faltante.**
- **Dónde se ve:** aumenta el COSTO del servicio y el `valor_saldo` derivado; aparece en NOVEDADES de las vistas.

### 3.9 PUNTO NO CARGADO

- **Grupo:** costo (resta).
- Igual funcionamiento que AUXILIARES:
  - Pago pendiente: resta de `solicitudes.costo`; excedente → faltante.
  - Pago completo: todo a `valor_faltante`, sin tocar `costo`.

### 3.10 TRANSBORDO

- **Grupo:** costo (resta).
- Al elegirlo en el modal aparece el select **Tipo** (`clase_novedad`) con 4 opciones: `CONSIGNACION TOTAL`, `CONSIGNACION PARCIAL`, `SIN DEVOLUCION`, `COSTO POR TRAMO`.
- **Efecto en costo/saldo** (igual que AUXILIARES):
  - Pago pendiente: resta de `solicitudes.costo`; excedente → `valor_faltante`.
  - Pago completo: todo a `valor_faltante`, sin tocar `costo`.
- **`CONSIGNACION TOTAL`**:
  - Se usa cuando el conductor devuelve todo el dinero.
  - **Valor obligatorio y mayor a 0**.
  - **Soporte PDF obligatorio** (archivo de consignación).
  - **Nota no obligatoria**.
  - Al guardarse, el registro queda habilitado en `/solicitud` para aplicar la **anulación** (botón ANULAR).
- **`CONSIGNACION PARCIAL`**:
  - **Valor mayor a 0**, **Faltante mayor a 0**, **observación (nota) obligatoria** y **soporte PDF obligatorio**.
  - Aparece el campo **Faltante** debajo de Valor. Al escribir el faltante se carga la lista de **saldos pendientes de la misma placa** (los visibles en `/saldos`: `confirmado = 'AC'`, `pago_completo = 'NO'`, paytype de saldo, no anulados) con dos columnas: **MANIFIESTO** (con checkbox) y **SALDO TOTAL**.
  - Se pueden seleccionar varios manifiestos (`saldos_ids[]`). Al guardar, por cada saldo seleccionado se crea una novedad **`DESCUENTO`** en ese manifiesto (con `manifiesto_origen` = manifiesto que origina el transbordo) por el monto necesario hasta cubrir el faltante.
  - Si el descuento cubre todo el SALDO TOTAL del manifiesto seleccionado, ese saldo se confirma automáticamente (`confirmado = 'SI'`, `fecha_pago_saldo`, `nota_ps = 'DESCUENTO AUTOMATICO'`); si queda saldo, permanece en `/saldos` con el nuevo saldo.
  - Lo que el faltante no alcance a cubrir (o si no se seleccionan saldos) queda en `novedades.valor_faltante` del TRANSBORDO → bloquea la placa hasta un `ACUERDO DE PAGO`.
  - También habilita el botón **ANULAR** del registro en `/solicitud`.
- **`SIN DEVOLUCION`**:
  - El conductor no devuelve dinero. **No modifica `solicitudes.costo`** ni aplica la regla general de costo/faltante de TRANSBORDO.
  - **Valor mayor a 0** y **observación (`nota`) obligatorios**. Soporte PDF **no obligatorio** (si se sube, debe ser PDF).
  - El **Valor completo se usa como faltante**: al digitarlo se carga la misma lista de saldos pendientes de la placa (checkbox + MANIFIESTO + SALDO TOTAL), se crean novedades `DESCUENTO` en los manifiestos seleccionados y se confirman automáticamente los saldos totalmente cubiertos.
  - Si queda faltante sin cubrir, se guarda en `novedades.valor_faltante` → bloquea la placa hasta un `ACUERDO DE PAGO`.
  - Habilita el botón **ANULAR** del registro en `/solicitud`.
- `COSTO POR TRAMO` se guarda en `clase_novedad` pero por ahora no tiene validaciones ni lógica adicional específica.

### 3.11 VIAJE CANCELADO

- **Flujo propio** (no aplica la regla general de pago completo).
- **Clase obligatoria:**
  - `DEVOLUCION TOTAL`: `valor = anticipo del servicio`; `valor_faltante = 0`.
  - `DEVOLUCION PARCIAL`: `valor = min(valor ingresado, anticipo)`; `valor_faltante = anticipo − valor`.
- **Validaciones:** nota obligatoria y soporte obligatorio (jpg/jpeg/png/pdf).
- **Efecto en la solicitud:** actualiza `solicitudes.confirmado = 'VC'` → el servicio sale de **Saldos** (y de las vistas que filtran `confirmado = 'AC'` / `'NO'`).
- **Dónde se descuenta/suma:** no descuenta el costo ni el saldo del servicio. El `valor` representa el anticipo devuelto; el `valor_faltante` (solo en devolución parcial) queda como deuda del servicio y bloquea la placa hasta su acuerdo de pago.
- Si existe un `VIAJE CANCELADO` con `valor_faltante > 0`, el `ACUERDO DE PAGO` del servicio permite máximo 1 cuota.

### 3.12 TIPOLOGIA DE VEHICULO

- **Grupo:** costo (resta).
- **Valor:** valor a descontar por tipología de vehículo.
- **Observación:** se permite guardar una observación/nota en el campo `nota` (opcional), igual que en los demás tipos (y soporte opcional jpg/png/pdf).
- **Pago pendiente:**
  - Resta el valor de `solicitudes.costo`: `nuevoCosto = max(0, costo − valor)`.
  - Excedente sobre el costo actual → `valor_faltante`.
- **Pago completo:** no modifica `costo`; `valor_faltante = valor`.
- **Dónde se ve:** COSTO del servicio; el costo alimenta el `valor_saldo` de la vista `peticiones`; también se incluye en la columna NOVEDADES de las vistas y en el ajuste de `COSTO TOTAL` de `/infoestatus` cuando el pago no está completo (igual que AUXILIARES, PUNTO NO CARGADO y TRANSBORDO).

---

## 4. Cómo impacta cada tipo en cada vista

| Vista | Columnas / regla |
|---|---|
| `/solicitud` | Botón NOVEDAD (permiso `novedades`) con `data-faltante = SUM(valor_faltante)`. No recalcula totales. Placa bloqueada en el selector si hay faltante. |
| `/anticipos` (Anticipos diarios) | `NOVEDADES = novedades propias (todas excepto ACUERDO DE PAGO) + traslados`. Si el servicio es CONTADO: `VALOR A PAGAR = valor_a_pagar − total_traslado` (solo traslados; las novedades propias no restan del VALOR A PAGAR). |
| `/anticipo` (Contable y tesorería) | Columnas: `OTROS = deducciones`, `NOVEDADES = total_novedades`, `SALDO TOTAL`. Si es CONTADO: `SALDO TOTAL = valor_saldo − deducciones − novedadesPropias` y `VALOR A PAGAR −= total_traslado`. Si no es CONTADO: `SALDO TOTAL = valor_saldo − deducciones − total_novedades`. |
| `/saldos` | Solo paytypes distintos a CONTADO y `confirmado = 'AC'`. `NOVEDADES = total_novedades`; `SALDO TOTAL = valor_saldo − total_novedades`. El `DESCUENTO` automático aparece aquí como novedad del servicio destino. |
| `/historico-saldos` | Misma base de cálculo de saldos (`total_novedades` y `saldo_total`). |
| `/infoestatus` | `NOVEDADES = SUM(valor)` por `ide` (excepto ACUERDO DE PAGO). `FALTANTE = SUM(valor_faltante > 0)`. `COSTO TOTAL` se ajusta con las novedades de costo y saldo (los 10 tipos: suma `PUNTO ADICIONAL`, resta los otros 9) **solo si el pago NO está completo**; si está completo el valor fue a faltante y no se ajusta. |
| `/congelado` (Histórico estatus) | `NOVEDADES = SUM(valor)` por `ide` (excepto ACUERDO DE PAGO). |
| `/historico` | Botón NOVEDAD con faltante y modal DETALLE; no recalcula totales. |
| `/registro-novedades` | Tabla plana de todas las novedades con `estado`, `liquidacion`, `fecha_liquidacion` y demás campos (solo `sara.ortiz@glecolombia.com`). |
| `/registros-anulados` | Registros con estado **ANULADO**, filtrados por año y mes de `anuldate` (por defecto año/mes actual). Mismas columnas de Contable y tesorería (sin columnas de edición/acción), ESTADO = ANULADO y al final NOTA ANULACION, FECHA ANULACION y USUARIO ANULACION. |

---

## 5. Tipos generados por el sistema / legados

### 5.1 DESCUENTO (automático, no aparece en el selector)

- Lo crea `descontarFaltanteEnSaldosNoConfirmados()` al registrar un `ACUERDO DE PAGO` de un servicio **CONTADO** con pago completo.
- Se inserta una novedad por cada servicio de la placa que tenga saldo sin confirmar (`confirmado = 'AC'`, paytype de saldos):
  - `ide` / `manifiesto` = servicio destino
  - `manifiesto_origen` = manifiesto del servicio que originó el faltante
  - `valor` = monto descontado a ese destino
  - `valor_faltante = 0`, `cuotas = 0`
  - `update_user = 'sistema'`, `created_at/updated_at` = fecha y hora del proceso
  - `nota = 'Descuento automático por faltante del manifiesto <origen>'`
- Si el monto cubre todo el saldo disponible del destino, el destino se confirma automáticamente (`confirmado = 'SI'`, `fecha_pago_saldo`, `nota_ps = 'DESCUENTO AUTOMATICO'`).
- Se muestra en el DETALLE como `manifiesto_origen → manifiesto` y resta en NOVEDADES / SALDO TOTAL del destino.

### 5.2 PENDIENTES (legado, oculto del selector)

- El backend aún soporta `PENDIENTES` (Excel con manifiesto y nota; `CONGELAR` / `DESCONGELAR`), pero **la opción ya no está en el selector** de `/solicitud`.
- `valor = 0`; en `/saldos` marca el servicio como `CONGELADO` (badge azul) si existe una novedad `PENDIENTES` con `clase_novedad = 'CONGELAR'`.

---

## 6. Estados y liquidación de novedades (módulo Registro novedades)

- Toda novedad nace con `estado = 'Pendiente'` (default en BD).
- En `/registro-novedades` (menú **Masivos > Operaciones > Registro novedades**, visible solo para `sara.ortiz@glecolombia.com`) se listan todas las novedades.
- En la columna **LIQUIDACIÓN**:
  - Si ya existe PDF: ícono 📄 para verlo (`GET /registro-novedades/liquidacion/{id}`).
  - Botón 📤 para subir/reemplazar un `.pdf` (`POST /registro-novedades/{id}/liquidacion`).
- Al subir el PDF se guarda en `novedades.liquidacion` (base64), se registra `fecha_liquidacion` (hora Colombia) y `estado` pasa a **`Confirmado`**.
- El campo `soporte` de cada novedad se muestra con ícono 📄 que abre el archivo (`GET /registro-novedades/soporte/{id}`).

---

## 7. Notas técnicas para tener en cuenta

1. **Tipos de costo vs NOVEDADES en las vistas:** al crear una novedad de costo (`AUXILIARES`, `PUNTO NO CARGADO`, `TRANSBORDO`, `TIPOLOGIA DE VEHICULO`) se resta directamente `solicitudes.costo` (que alimenta el `valor_saldo` de la vista `peticiones`), y además su `valor` se incluye en la suma de NOVEDADES de las vistas (`/anticipo`, `/anticipos`, `/congelado`, `/infoestatus`, etc.) porque éstas solo excluyen `ACUERDO DE PAGO`. Es el comportamiento actual del sistema.
2. **Tipos de saldo:** no modifican `solicitudes` ni `valor_saldo` en base de datos; el descuento es virtual en las vistas mediante la suma de NOVEDADES del manifiesto. Si `valor > valor_saldo`, el excedente se guarda en `valor_faltante`, pero la vista resta el `valor` completo.
3. **Pago completo:** para todos los tipos distintos de `PUNTO ADICIONAL`, `ACUERDO DE PAGO` y `VIAJE CANCELADO`, si el pago ya está completo todo el valor va a `valor_faltante` y no se modifica `costo`. La placa queda bloqueada hasta el acuerdo de pago.
4. **`SEMANAL` vs `OPERACIONES`:** en `/solicitud` el selector de `paytype` ya no ofrece `SEMANAL`; las nuevas selecciones se guardan como `OPERACIONES`. Los registros históricos con `SEMANAL` no se modificaron.

---

## 8. Anulación de servicios (estado ANULADO)

- **Habilitación:** en `/solicitud` (Registros activos) existe la columna **ANULAR** (color `#45f0df`, ícono `far fa-window-close`). El botón está deshabilitado por defecto y se habilita únicamente si el registro tiene una novedad `TRANSBORDO` con `clase_novedad = 'CONSIGNACION TOTAL'`, `'CONSIGNACION PARCIAL'` o `'SIN DEVOLUCION'`.
- **Modal:** campo **NOTA ANULACION** obligatorio.
- **Al guardar** (`PUT /solicitud/{id}/anular` → `SolicitudController@anular`):
  - `solicitudes.anuluser` = usuario autenticado.
  - `solicitudes.anuldate` = fecha/hora (America/Bogota).
  - `solicitudes.anulnote` = nota ingresada.
- **Estado ANULADO:** `solicitudes.states`/`state` son columnas generadas y no se actualizan directamente; la vista `peticiones` devuelve `state` y `states` = `'ANULADO'` cuando `anuldate IS NOT NULL` (además expone `anuluser`, `anuldate`, `anulnote`).
- **Exclusión:** los registros anulados dejan de mostrarse en `/solicitud`, `/historico` y demás vistas operativas que filtran `states` (se incluyó `'ANULADO'` en los `$excluidos`).
- **Nuevo menú:** **Masivos > Operaciones > Registros anulados** (debajo de Registro histórico), ruta `GET /registros-anulados` → `SolicitudController@anulados`, filtrado por año y mes de `anuldate` (por defecto el año y mes actuales).
