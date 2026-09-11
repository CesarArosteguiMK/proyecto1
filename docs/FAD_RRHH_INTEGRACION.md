# Integración FAD para Capital Humano

## Separación obligatoria

La integración de Capital Humano es independiente de FAD Motos Adjudicadas.
No debe compartir credenciales, variables, rutas, tablas, bitácoras ni reglas de
negocio con `FAD_MOTOS_*`.

Prefijo reservado para esta integración: `FAD_RRHH_*`.

## Punto actual del flujo

El flujo de Selección de Personal ya registra al candidato como `Ingreso
programado`. Después, la interfaz pregunta manualmente si el contrato fue
firmado y ejecuta `/caphum/pasarCandidatoAGestion`.

La integración debe reemplazar esa confirmación manual por evidencia verificable
de FAD:

1. Capital Humano genera o selecciona el contrato PDF.
2. Sparta crea una solicitud de firma en la cuenta FAD RR. HH.
3. Se conserva el identificador externo, vínculo, estado y fechas de la solicitud.
4. El candidato firma en FAD.
5. Sparta recibe un webhook o consulta el estado de la solicitud.
6. Solo un estado final firmado habilita el paso del candidato a Gestión.
7. El PDF firmado y el archivo/evidencia FAD se incorporan al expediente de
   Capital Humano.

## Hallazgos verificados en el portal de Capital Humano

Inspección de solo lectura realizada el 4 de agosto de 2026 sobre
`https://clientes.firmaautografa.com`. No se enviaron, cancelaron ni modificaron
documentos reales.

- Portal: `https://clientes.firmaautografa.com`.
- API utilizada por el portal: `https://api.firmaautografa.com`.
- Versión observada del portal: `4.2.4` del 31 de julio de 2026.
- El acceso usa un token Bearer obtenido en
  `POST /authorization-server/oauth/token`.
- El portal contempla estados `PENDING`, `SIGNED`, `CANCELLED`, `EXPIRED` y
  `REJECTED`. En la interfaz se muestran como en proceso, firmados,
  cancelados/eliminados, expirados, con error o rechazados.
- El PDF final se consulta en
  `GET /cloud/getBackUp/{requisitionId}.pdf`.

### Flujo confirmado del portal

1. Registrar o seleccionar firmantes.
2. Cargar o seleccionar el documento PDF.
3. Capturar nombre, tipo, vigencia, referencia y leyenda de aceptación.
4. Definir el orden de los firmantes.
5. Colocar las áreas de firma en el PDF.
6. Colocar el área del certificado de conservación.
7. Configurar notificaciones y enviar la solicitud.

### Endpoints observados

| Operación | Método y ruta |
| --- | --- |
| Cargar PDF | `POST /clients/users/{userId}/documents` |
| Listar documentos | `GET /clients/users/{userId}/documents` |
| Registrar firmante | `POST /clients/users/{userId}/signers` |
| Listar firmantes | `GET /clients/users/{userId}/signers` |
| Crear solicitud | `POST /clients/users/{userId}/requisitions` |
| Listar solicitudes | `GET /clients/users/{userId}/requisitions` |
| Consultar solicitud | `GET /clients/requisitions/{requisitionId}/info` |
| Consultar firmantes | `GET /clients/requisitions/{requisitionId}/signers` |
| Descargar PDF final | `GET /cloud/getBackUp/{requisitionId}.pdf` |
| Descargar paquete de firmados | `POST /cloud/getSignedRequisitionsZip` |

La carga de documentos es `multipart/form-data`; el campo observado se llama
`files` y admite uno o varios PDF.

### Datos observados para registrar un firmante

```json
{
  "name": "Nombre",
  "lastName": "Apellido paterno",
  "secondLastName": "Apellido materno opcional",
  "email": "correo@ejemplo.com",
  "companyEmail": "correo@ejemplo.com",
  "phone": "5512345678",
  "securityCode": "0000",
  "countryId": "identificador-del-pais",
  "countryCode": "+52"
}
```

### Estructura observada para crear una solicitud

La solicitud referencia un PDF ya cargado y firmantes ya registrados. Las
coordenadas son decimales normalizados respecto a la página.

```json
{
  "name": "Contrato laboral - CANDIDATO",
  "requisitionTypeId": "catalogo-fad",
  "reference": "SPARTA-CANDIDATO-ID",
  "signTimeId": "catalogo-fad",
  "acceptanceLegend": "Leyenda autorizada por Capital Humano",
  "documentId": "uuid-documento",
  "cardId": null,
  "certificate": {
    "page": "1",
    "positionX1": "0.1000",
    "positionX2": "0.9000",
    "positionY1": "0.8500",
    "positionY2": "0.9500"
  },
  "localizationNotRequired": false,
  "acceptanceVideoNotRequired": false,
  "isSingleDeviceSignAvailable": false,
  "signOnWeb": true,
  "signers": [
    {
      "signerId": "uuid-firmante",
      "order": 1,
      "countryCode": "+52",
      "phone": "5512345678",
      "notification": false,
      "sendSMS": true,
      "inePictureFront": true,
      "inePictureBack": true,
      "compareIneSelfie": true,
      "compareSelfieProof": true,
      "signDevicePhone": "+525512345678",
      "status": "ACTIVE",
      "signatures": [
        {
          "signerType": "Firmante",
          "page": "1",
          "positionX1": "0.1000",
          "positionX2": "0.4000",
          "positionY1": "0.7000",
          "positionY2": "0.8000",
          "centerX": "0.2500",
          "centerY": "0.7500",
          "optional": false
        }
      ]
    }
  ]
}
```

El correo personal del colaborador **no debe registrarse como correo del
firmante en FAD**. El colaborador conserva `notification=false` y `sendSMS=true`
como configuración del canal técnico de FAD; Jurídico conserva
`notification=true` y `sendSMS=false`. Para el colaborador, Sparta registra en
FAD un alias interno no reversible y envía por su propio correo la liga personal
de firma al correo real. La confirmación interna de cierre se envía únicamente
a Capital Humano.

> **Limitación del proveedor:** `notification` y `sendSMS` seleccionan el canal
> de entrega de la invitación/QR; no permiten elegir quién recibe el documento
> final. En el flujo estándar observado, FAD envía la copia firmada a todas las
> partes. Por eso `notification=false` **no es** una medida para excluir al
> colaborador de la copia final. El modo relay evita que FAD conozca su correo
> personal; no modifica ni intercepta los correos que emite el proveedor.

### Modo relay obligatorio para el colaborador

El envío nuevo queda bloqueado de forma cerrada (`fail-closed`) salvo que las
tres variables siguientes sean válidas en el archivo seguro del servidor:

```dotenv
FAD_RRHH_CANDIDATE_RELAY_ENABLED=1
# Ejemplo: sustituir por el subdominio catch-all validado por Sistemas.
FAD_RRHH_CANDIDATE_RELAY_DOMAIN=relay-fad.maxikash.mx
# Alternativa para Google Workspace: entrega los alias +fad al buzón de CH.
FAD_RRHH_CANDIDATE_RELAY_MAILBOX=capital.humano@maxikash.mx
FAD_RRHH_CANDIDATE_RELAY_SECRET=secreto-aleatorio-de-al-menos-32-bytes
```

- `FAD_RRHH_CANDIDATE_RELAY_DOMAIN` debe ser un hostname ASCII dedicado y
  configurado como dominio *catch-all*. **Todos** sus mensajes deben entregarse
  exclusivamente a un buzón controlado por Capital Humano. Nunca debe reenviar
  al colaborador, crear respuestas automáticas hacia él ni compartir destino con
  una lista que lo incluya.
- Si se configura `FAD_RRHH_CANDIDATE_RELAY_MAILBOX`, Sparta genera direcciones
  `capital.humano+fad-<token>@maxikash.mx`. Debe comprobarse previamente que el
  proveedor de correo acepta *plus-addressing* y las entrega exclusivamente al
  buzón indicado. El modo por dominio se conserva como alternativa *catch-all*.
- `FAD_RRHH_CANDIDATE_RELAY_SECRET` debe generarse como secreto criptográfico,
  almacenarse únicamente en el gestor de secretos y mantenerse estable. No se
  guarda en Git, base de datos, logs ni documentación con su valor real.
- El alias tiene el formato `fad-<32 caracteres hexadecimales>@dominio`; esos
  caracteres proceden de un HMAC-SHA256 derivado de ámbito, persona, plantilla
  y ciclo. Así es determinista para reintentos del mismo ciclo, diferente entre
  personas/ciclos y no revela identificadores ni datos personales.
- El alias se persiste en `correo_fad_relay`, separado de
  `correo_firma_colaborador`. Antes de reutilizar una solicitud, Sparta exige que
  coincida con el alias derivado para ese ciclo.

La comprobación del relay ocurre antes de obtener el token, consultar firmantes,
cargar el PDF o crear la solicitud. Si falta configuración, el secreto es corto,
el dominio es inválido o el alias persistido no coincide, **no se hace ninguna
petición de escritura a FAD**.

El correo real se conserva localmente solo para entregar la liga inicial. Nunca
se copia a `email`, `companyEmail`, al cuerpo de la solicitud FAD, a respuestas
públicas, auditoría o logs. El representante legal no usa relay: conserva su
firmante, correo y notificación administrados por FAD.

Sparta realiza una sola emisión lógica automática al colaborador por
`ámbito + persona + plantilla + ciclo + requisición`:

- Si el colaborador firma primero, la liga se envía cuando FAD devuelve y Sparta
  persiste su URL.
- Si el colaborador firma segundo, no se anticipa el correo. La sincronización o
  el cron lo envía una sola vez cuando FAD habilita/devuelve su URL.
- Sincronizaciones y reintentos posteriores consultan la marca persistida y no
  duplican el mensaje.
- **Reenviar liga** es una acción manual protegida que reutiliza esa misma URL;
  no constituye la emisión automática ni crea otra solicitud.
- Sparta nunca envía correo local a Jurídico. Al finalizar, solo notifica a los
  destinatarios internos de Capital Humano configurados en
  `FAD_RRHH_COMPLETION_RECIPIENTS`.

Este control solo garantiza solicitudes futuras creadas después de desplegar la
migración y activar correctamente el relay. Las solicitudes históricas o ya
creadas con el correo personal dentro de FAD no se corrigen retroactivamente y
el proveedor todavía puede enviarles la copia final. Deben identificarse y
tratarse con FAD/Legal; no se debe prometer su exclusión desde Sparta.

El modo relay cambia el correo que forma parte de la evidencia del firmante en
FAD. Su uso requiere aprobación escrita de Jurídico y Capital Humano, además de
confirmación del proveedor de que el alias no invalida la evidencia. Si no existe
esa aprobación, la opción segura es mantener bloqueados los nuevos envíos.

Mientras la solicitud siga pendiente, la acción protegida **Copiar liga de
firma** permite compartir por otro medio la liga ya guardada del colaborador.
Exige el mismo permiso y Google Authenticator de documentos sensibles, valida
el ciclo y folio visibles antes y después de autorizar, y registra la consulta en
auditoría sin almacenar la URL en el evento. No consulta FAD, no envía correo y
no crea otra solicitud. La liga de Jurídico nunca se revela desde esta acción.

`FAD_RRHH_INE_VERIFICATION=1` define como activado el estado inicial del checkbox
**Solicitar verificación de INE y biometría facial**. Si permanece marcado, FAD
solicita frente y reverso de la INE y activa las comparaciones biométricas de INE
contra selfie y de selfie contra prueba únicamente para el candidato o colaborador.
La verificación de Jurídico tiene un checkbox independiente que siempre inicia
desmarcado. Solo cuando se activa expresamente, FAD solicita las mismas validaciones
a la responsable legal. Si cualquiera de los controles se desmarca antes de generar
la vista previa, no se envían esos campos al firmante correspondiente. Ambas
elecciones quedan ligadas al token de esa vista previa para impedir que cambien
silenciosamente antes del envío.

Los identificadores de tipo de solicitud, vigencia y país deben obtenerse de
los catálogos de la cuenta; no deben codificarse como valores fijos.

## Lo que todavía debe entregar o confirmar FAD

- Credenciales API oficiales y exclusivas para Capital Humano (`client_id` y
  `client_secret`), separadas del acceso humano al portal.
- Ambiente de pruebas o autorización expresa para ejecutar una solicitud de
  prueba en producción.
- Contrato oficial de autenticación. El portal usa OAuth, pero Sparta no debe
  copiar secretos internos contenidos en el frontend de FAD.
- Especificación del webhook, su firma, reintentos y lista contractual de
  estados.
- Cuerpo exacto para descargar el paquete que contiene PDF y evidencia `.FAD`.
- Límites, idempotencia, retención y tratamiento de datos personales.

Las credenciales recibidas no deben copiarse en este documento. Deben residir en
`C:\xampp\secure\sparta_ledger.env` o en el gestor de secretos del servidor.

La cuenta y contraseña recibidas permiten operar el portal. No prueban por sí
solas que el proveedor autorice su uso como credenciales de una integración
automatizada.

## Primer alcance recomendado

Integrar primero la firma del contrato laboral de un candidato en Selección de
Personal. Una vez validado el ciclo completo, reutilizar el cliente de RR. HH.
para otros documentos laborales sin mezclarlo con Motos Adjudicadas.

## Diseño propuesto dentro de Sparta

El primer cambio debe conservar el flujo actual y agregar una compuerta FAD:

1. Crear el contrato y la solicitud desde Selección de Personal.
2. Guardar `candidato_id`, `requisition_id`, `document_id`, estado, referencia,
   fechas, intentos y último error en una tabla exclusiva de RR. HH.
3. Consultar el estado de manera periódica; agregar webhook cuando FAD entregue
   su contrato oficial.
4. Al recibir `SIGNED`, descargar el PDF, validar que sea un PDF real, calcular
   SHA-256 y guardarlo como `Contrato firmado` (tipo 28).
5. Consultar el manifiesto final de FAD, validar la huella SHA-256 publicada y
   guardar el paquete monolítico de evidencias como `.FAD` sensible (tipo 29).
6. Guardar la llave y el vector como documento sensible (tipo 31) cuando FAD
   publique ambos valores para la solicitud; si llegan vacíos, registrar la
   advertencia sin fabricar credenciales ni descartar el PDF firmado.
7. Habilitar `pasarCandidatoAGestion` solo si la solicitud asociada está firmada
   y el PDF final fue incorporado correctamente al expediente.

El cliente oficial de producción sigue pendiente del contrato técnico del
proveedor. Mientras tanto existe un adaptador provisional del portal, protegido
por `FAD_RRHH_ENABLED=0` y sujeto a una prueba controlada antes de activarse.

## Flujo contractual confirmado por Capital Humano

Capital Humano confirmó el 5 de agosto de 2026 que cada solicitud utiliza dos
firmantes. El colaborador firma primero (`order=1`) y el representante legal
firma después (`order=2`). FAD genera una liga para cada persona.

| Código Sparta | Uso | Empresa | Representante legal | Páginas esperadas |
| --- | --- | --- | --- | ---: |
| `AMIGO_GENERAL_NUEVO` | Nuevo ingreso corporativo | Amigo Efectivo | Gabriela Lucero Sanchez | 8 |
| `AMIGO_ACTUALIZACION` | Actualización y reconocimiento de antigüedad | Amigo Efectivo | Gabriela Lucero Sanchez | 8 |
| `PENSIONAMAX_NUEVO` | Nuevo ingreso Pensionamax | Pensionamax | María del Carmen Jaramillo Camacho | 9 |
| `AMIGO_GESTOR_COBRANZA` | Nuevo ingreso de Cobranza | Amigo Efectivo | Gabriela Lucero Sanchez | 8 |

La empresa ya seleccionada en el expediente manda la razón social: `MaxiKash`
(`id_empresa=1`) utiliza Amigo Efectivo y `Furia Moto` (`id_empresa=2`) utiliza
Pensionamax. La interfaz filtra el catálogo con esta regla y el servidor vuelve
a validarla antes de cargar el PDF; el usuario solo elige el motivo del contrato.

Para Amigo Efectivo, cualquier puesto cuyo nombre comience con `Gestor`
(`Gestor`, `Gestor 1-7`, `Gestor 8-30`, `Gestor 30+` o `Gestor de Cobranza`)
queda asociado exclusivamente a `AMIGO_GESTOR_COBRANZA`. El servidor vuelve a
validar esta regla al enviar, de modo que un puesto Gestor no puede cargarse por
error con el contrato general.

Los contactos de emergencia se capturan por separado y el documento incluye
únicamente `nombre teléfono`; el parentesco no se imprime en el contrato.

En todas las páginas, excepto la última, se colocan dos áreas de firma en el
margen derecho. En la última página únicamente se colocan las áreas finales
sobre los nombres del patrón y del trabajador; debajo se agrega un recuadro
pequeño de autenticidad, verificación y certificado de conservación.

Cada persona firma una sola vez. La solicitud contiene un único `signerId` para
el colaborador y dentro de ese firmante se asignan tanto su área final como
todas las áreas `C` laterales. Por lo tanto, la firma capturada al colaborador
en el cierre del contrato se reutiliza en cada costado; no se crean firmantes ni
capturas independientes por página. La responsable legal se modela de la misma
forma con sus áreas `M`.

### Simulación local de posiciones (sin consumo FAD)

Antes de autorizar un envío, Sparta genera una copia temporal del PDF y dibuja
las mismas coordenadas que se mandarían a FAD. Esta vista no inicia sesión en el
proveedor, no crea una solicitud y no consume firmas. El recuadro azul `M`
representa a la responsable legal, el naranja `C` al colaborador y el verde `V`
al código de autenticidad y verificación. Los recuadros son solo una capa de
diagnóstico y no forman parte del PDF limpio que se carga al proveedor.

La simulación bloquea el flujo si la cantidad real de páginas no coincide con
`expected_pages` o si alguna hoja no contiene las dos áreas laterales. Las
posiciones laterales vigentes para todas las hojas salvo la última son: `M` en
X 88-98.5%, Y 35-44%; `C` en X 88-98.5%, Y 46-55%. La última hoja contiene
únicamente las dos áreas horizontales calibradas contra las líneas impresas y
el recuadro pequeño de verificación en X 15-33%. Su altura es 3% y su posición
vertical se calibra por machote para quedar debajo de los nombres sin cubrirlos.

Los machotes de Amigo General y Actualización recibidos contienen campos
resaltados, sustituciones pendientes y cambios controlados de Word. Por eso no
se consideran documentos listos para producción hasta que Capital Humano y
Jurídico entreguen o aprueben una versión limpia y personalizada. Cada plantilla
se habilita de forma independiente con su variable
`FAD_RRHH_TEMPLATE_*_APPROVED=1`, después de revisar visualmente las áreas en el
portal. El sistema también rechaza un PDF cuya cantidad de páginas no coincida
con la plantilla seleccionada.

## Preparación implementada en Sparta

La primera etapa ya está disponible detrás de configuración segura:

- Tabla local `candidato_fad_rrhh_solicitud`, creada al preparar el primer
  candidato, con referencia idempotente, identificadores externos, estado,
  auditoría, rutas de evidencias y SHA-256 del PDF final.
- Servicio separado `FadRrhhService`, sin dependencias de Motos Adjudicadas.
- Acción **Preparar FAD** para candidatos con ingreso programado.
- Endpoints autenticados para preparar, consultar y vincular una solicitud
  creada manualmente en el portal.
- Compuerta de seguridad en el alta a Gestión. Permanece inactiva con
  `FAD_RRHH_ENFORCE_SIGNED=0`; al activarla exige `SIGNED`, PDF final resguardado
  y hash SHA-256 válido.
- No existe un endpoint de usuario para marcar manualmente una solicitud como
  firmada. Ese estado deberá venir del adaptador API o del webhook verificado.

Con `FAD_RRHH_ENABLED=0` no se consumen firmas ni se envían PDFs. Al habilitarlo
y completar los catálogos y coordenadas, el envío se ejecuta únicamente al
pulsar **Enviar contrato a FAD** y seleccionar conscientemente un PDF.

### Adaptador provisional del portal

Se agregó un adaptador provisional solicitado para avanzar sin el manual del
proveedor. Este adaptador:

1. Descarga el `index.html` y el bundle JavaScript vigente del portal oficial.
2. Extrae únicamente en memoria la configuración pública usada por la página.
3. Cifra el inicio de sesión con AES-128-CBC igual que el portal.
4. Obtiene un token Bearer sin guardar el token en disco ni registrarlo en logs.
5. Puede consultar usuario, tipos de solicitud, vigencias y país sugerido.
6. Puede cargar un contrato PDF, registrar al candidato, recuperar de forma
   segura al representante legal ya existente y crear la solicitud con ambos
   firmantes.
7. Puede sincronizar el estado y, cuando sea `SIGNED`, descargar, validar,
   calcular SHA-256 y guardar el PDF como `Contrato firmado` (tipo 28). En
   nuevos ingresos se conserva primero en el expediente del candidato y se
   traslada al crear la persona; en renovaciones se incorpora directamente al
   expediente del colaborador. El archivo queda cifrado como documento
   sensible, se registra en auditoria y la huella evita copias duplicadas.

La sincronizacion de renovaciones nunca crea ni reenvia una solicitud: solo
consulta la existente. Se ejecuta mientras la pantalla permanece abierta y
tambien al volver a abrir la renovacion; cuando FAD entrega `SIGNED`, el PDF
final queda disponible bajo el control TOTP de documentos sensibles.

Para que el resguardo tambien ocurra cuando ningun usuario tenga abierta la
pantalla, el servidor debe programar cada cinco minutos esta tarea de solo
consulta (no consume ni crea solicitudes de firma):

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\sparta_ledger\backend\cronjobs\sincronizar_contratos_fad_rrhh.php
```

La invitación del colaborador se entrega automáticamente desde Sparta conforme
al modo relay descrito arriba. FAD conserva la entrega de Jurídico. Si la
invitación del colaborador no llega, la acción protegida **Reenviar liga** manda
manualmente la misma liga guardada, sin crear otra solicitud FAD. También puede
usarse **Copiar liga de firma** para compartirla por un canal autorizado, sin
correo ni consumo adicional. Cuando ambas firmas terminan, Sparta envía
únicamente una confirmación sin adjuntos a Capital Humano y conserva el PDF
dentro del expediente sensible. El destinatario se configura en el archivo
seguro del servidor:

```dotenv
FAD_RRHH_COMPLETION_RECIPIENTS=capital.humano@maxikash.mx
```

Si esa variable no existe, se utiliza `FAD_RRHH_USERNAME` solamente cuando sea
un correo valido.

### Orden de despliegue del relay

1. Obtener la aprobación de Jurídico, Capital Humano y, de ser posible, FAD.
2. Crear el subdominio dedicado y comprobar que el *catch-all* entrega únicamente
   al buzón de Capital Humano. Verificar también rebotes, reglas de reenvío y
   listas de distribución.
3. Desplegar la migración que agrega `correo_fad_relay` y confirmar que Apache
   puede leer el archivo seguro, pero que usuarios no autorizados no pueden leer
   el secreto.
4. Configurar las tres variables `FAD_RRHH_CANDIDATE_RELAY_*` manteniendo
   `FAD_RRHH_ENABLED=0`.
5. Ejecutar las pruebas unitarias/contractuales y una simulación local. Estas
   verificaciones no deben iniciar sesión, cargar PDFs ni consumir firmas FAD.
6. Habilitar FAD solo después de validar el relay. La primera prueba real debe
   ser expresamente autorizada, usar una persona ficticia y comprobar tanto el
   buzón relay como la ausencia del correo personal en el portal/evidencia.

No se debe rotar `FAD_RRHH_CANDIDATE_RELAY_SECRET` mientras existan solicitudes
pendientes: cambiaría el alias derivado y el sistema fallará cerrado. Si fuera
indispensable rotarlo, primero se requiere un plan de compatibilidad para los
alias ya persistidos. Deshabilitar el relay no habilita un modo anterior; bloquea
los nuevos envíos para impedir que el correo personal vuelva a FAD.

El botón **Enviar contrato a FAD** aparece junto a **Preparar FAD** cuando el
candidato está en `Ingreso programado`. Antes de usarlo se debe completar
`C:\xampp\secure\sparta_ledger.env` mediante
`scripts/configurar_fad_rrhh_seguro.ps1`.

El portal firmado expone un manifiesto de solo lectura con el PDF final y el
paquete monolítico de evidencias. Sparta descarga ambos, verifica la huella
SHA-256 anunciada por FAD y los cifra en el expediente. La llave y el vector se
guardan únicamente cuando la respuesta de la solicitud contiene valores reales;
algunas cuentas o solicitudes los devuelven vacíos y esa condición queda
registrada para seguimiento con el proveedor.

## Validación operativa local

Revisión ejecutada el 4 de agosto de 2026 sin crear solicitudes ni consumir
firmas:

- Autenticación de Capital Humano y consulta de catálogos: correctas.
- País México: `countryId=1` y código `+52`.
- Tipo contractual: `requisitionTypeId=2` (`Contrato`).
- Vigencia inicial configurada: `signTimeId=15` (`10 días`).
- Tabla `candidato_fad_rrhh_solicitud`: creada y con estructura verificada.
- Archivo de secretos: acceso restringido al usuario que ejecuta Apache,
  Administradores y `SYSTEM`.
- `FAD_RRHH_ENFORCE_SIGNED=0`: se mantiene desactivado.
- Envío real: deliberadamente inhabilitado hasta que Capital Humano apruebe de
  forma individual la versión limpia y las áreas propuestas de cada plantilla.

## Criterios mínimos de seguridad

- Nunca registrar contraseña, token, PDF completo ni datos personales sensibles.
- Usar HTTPS y validar certificados.
- Registrar auditoría por candidato y por solicitud externa.
- Aplicar idempotencia para evitar solicitudes de firma duplicadas.
- Validar criptográficamente el webhook antes de modificar un estado.
- No dar de alta al candidato en Gestión mientras FAD no confirme la firma.
