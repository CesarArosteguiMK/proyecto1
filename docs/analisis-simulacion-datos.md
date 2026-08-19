# Análisis de simulación segura de datos — Sparta Ledger

Fecha de revisión: 2026-07-31. Alcance: código versionado (sin conectarse a ninguna base ni ejecutar cronjobs).

## Resultado ejecutivo

La aplicación no debe apuntarse a la base real durante una demostración. No hay un modo *mock* transversal: los modelos construyen directamente `Database`, `DatabaseLegacy`, `DatabaseSegundometro`, `DatabaseAWS`, `DatabaseMaxiProd`, `DatabaseMaxiGuat` y `DatabaseGeo`. Por tanto, cambiar solo `DB_*` deja módulos que todavía pueden leer o escribir en otras fuentes.

La alternativa correcta es un entorno `sandbox` con **todas** las variables de conexión locales y credenciales MySQL de mínimo privilegio. JSON es adecuado para demos de pantallas y consultas aisladas; una base MySQL sandbox es necesaria para los flujos transaccionales, autenticación, permisos y módulos que relacionan varias tablas.

## Inventario de fuentes de datos

| Alias | Adaptador | Variables | Uso observado | Regla sandbox |
|---|---|---|---|---|
| Principal | `Core\\Database` | `DB_HOST`, `DB_PUERTO`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Usuarios, permisos, RRHH, Atlas, tickets, convenios, adjudicación, almacén y configuraciones | Apuntar a MySQL local exclusivamente |
| Legacy | `Core\\DatabaseLegacy` | `LEGACY_DB_*` | Motos adjudicadas, tickets, gestiones, asignación y sincronización de usuarios | Base local independiente; sin acceso de red |
| Segundometro | `Core\\DatabaseSegundometro` | `SEGUNDOMETRO_DB_*` | Estados de cuenta, primeros pagos, cartera, gastos de cobranza, métricas | Base local independiente; deshabilitar cronjobs |
| AWS operativa | `Core\\DatabaseAWS` | `AWS_DB_*` | Documentación/consulta de crédito, especialmente Estado de cuenta | Sustituir por esquema local o fixtures JSON |
| Maxi producción | `Core\\DatabaseMaxiProd` | `MAXI_*` | Validaciones financieras/crediticias | Fixture JSON o base local anonimizada |
| Maxi Guatemala | `Core\\DatabaseMaxiGuat` | `MAXI_GUAT_DB_*` | Validación de crédito en Guatemala | Fixture JSON o base local anonimizada |
| Geografía | `Core\\DatabaseGeo` | `GEO_DB_*` | Consultas territoriales | Puede ser JSON o esquema local de solo lectura |

Además hay dependencias externas que no quedan protegidas por MySQL: REPUVE/FAD, S2, Tracking, Google Maps/Chat, correo SMTP, WhatsApp, AWS/S3 y clientes IA. Todas deben quedar sin credenciales reales, con URLs locales o con funciones de envío bloqueadas.

## Clasificación de módulos y viabilidad

| Grupo funcional | Componentes principales | Dependencias | Opción recomendable | Riesgo si se configura incompleto |
|---|---|---|---|---|
| Autenticación, perfil y permisos | `Login`, `Usuarios`, `Perfil`, `Permisos`, configuración de puestos | Principal; sesión | MySQL sandbox con usuarios ficticios | Alto: controla acceso a todo el sistema |
| Capital Humano | `CapHum`, `Candidatos`, vacaciones, onboarding, departamentos, empresas, equivalencias | Principal, archivos, correo; escrituras y algunos `CREATE/ALTER` | MySQL sandbox + directorio de uploads separado | Crítico: PII, documentos, salarios, bajas y permisos |
| Tickets / Sabueso | `Ticket` y tickets especializados, `Sabueso` | Principal, Legacy, API de mensajería/mapas | Sandbox de ambas BDs; JSON solo para una pantalla de lectura | Alto: asignaciones, evidencias y comunicaciones |
| Créditos / Estado de cuenta | `EstadoCuenta`, `Gestiones`, `PrimerosPagosHistoricoSegundometro`, `SegundometroDAO` | Principal, Segundometro, AWS, Maxi, Guatemala, endpoint S2 | Fixtures JSON para consulta visual; MySQL sandbox para flujos | Crítico: muchas fuentes y datos financieros |
| Analítica / reportes | `Analitica`, `Reporteria`, `indicadores`, comparativas, avance bucket | Principal, Legacy y/o Segundometro, exportación Excel/PDF | JSON para dashboards estáticos; sandbox para filtros reales | Medio/alto: consulta cruzada y exportaciones |
| Convenios / cierre / despachos | `Convenios`, `CierreCredito`, `Despachos`, `Condonaciones` | Principal + Segundometro | MySQL sandbox con datos coherentes | Crítico: cambios de estatus y operaciones financieras |
| Motos adjudicadas y solicitudes | `MotosAdjudicadas`, `Adjudicacion`, `SolicitudAdjudicacion`, `AtencionClientes` | Principal, Legacy, Segundometro, REPUVE/FAD, archivos | Sandbox multibase y respuestas HTTP ficticias | Crítico: pipeline, asignaciones, REPUVE y evidencias |
| Almacén virtual | `AlmacenVirtual` | Principal, archivos; tablas `av_*` | MySQL sandbox + uploads aislados | Alto: inventario, traspasos, recepciones y movimientos |
| Tracking / Gestión de campo | `TrackingRecoleccion`, `GestionCampo`, `Atlas` | Principal, Tracking API, mapas, archivos | JSON para mapas/rutas; MySQL sandbox para acciones | Alto: localización, evidencias y asignaciones |
| Atlas | rutas, asistencias, presupuestos, sucursales, ventas, expedientes | Principal, API Atlas, mapas, notificaciones | Sandbox + fixtures de API | Alto: presupuestos y notificaciones |
| Organización y catálogos | países, departamentos, equivalencias, Config Motos/Tickets | Principal | MySQL sandbox; JSON si es estrictamente lectura | Medio: son catálogos que habilitan otros módulos |
| Servicios y automatizaciones | Segundometro shell, Gastos Cobranza, cronjobs | Segundometro, S2, webhooks, archivos | No habilitar en demo salvo versión explícitamente simulada | Crítico: procesos periódicos y escrituras masivas |
| Leonidas / IA | asistentes y consultas universales | Todas las BDs; OpenAI/Gemini/Qwen/WhatsApp | Desactivar herramientas de escritura y usar datos mock | Crítico: puede llegar a múltiples fuentes |

## Qué puede simularse con JSON

Reconfigurable a JSON con bajo esfuerzo, si se coloca una capa de proveedor de datos antes del modelo:

1. Dashboards, reportes, KPIs, comparativas y tablas DataTables de solo lectura.
2. Catálogos: países, puestos, sucursales, transportistas, clasificaciones y motivos.
3. Listados de motos, solicitudes, rutas, evidencias y expedientes ficticios para mostrar la interfaz.
4. Respuestas de APIs externas: REPUVE, FAD, S2, Tracking y Atlas.
5. Consultas de estado de cuenta en modo demostración, con créditos ficticios y sin acciones de actualización.

No es apropiado resolver con JSON solamente: login/permisos, creación o baja de personas, convenios/cierre, tickets con historial, almacén, pipeline de adjudicación, sincronización Legacy, procesos de primeros pagos y todo flujo que exige integridad relacional o transacciones.

## Riesgos detectados

* Las consultas están acopladas a los modelos mediante instanciación directa de adaptadores; no existe una interfaz única de repositorio ni inyección de dependencias.
* Hay DDL y escrituras dentro de modelos. Por ejemplo, Capital Humano y servicios Leonidas pueden ejecutar `CREATE TABLE` o `ALTER TABLE`; no deben ejecutarse con credenciales reales.
* Algunas rutas cruzan esquemas usando nombres calificados como `estado_cuenta.tabla`. Un único esquema vacío no bastará.
* Los cronjobs y workers escriben, consumen endpoints y pueden enviar correo/webhooks. No deben iniciarse en sandbox.
* Los uploads locales no están completamente separados por ambiente. Un demo necesita una ruta de almacenamiento distinta y archivos sintéticos.

## Diseño propuesto

```mermaid
flowchart LR
  UI[Interfaz Sparta] --> Gate{SPARTA_DATA_MODE}
  Gate -->|demo_json| Mock[Proveedores JSON / HTTP mock]
  Gate -->|sandbox_mysql| Local[(MySQL XAMPP sandbox)]
  Gate -->|production| Prod[(Fuentes reales)]
  Mock --> UI
  Local --> UI
  Prod --> UI
  Gate -. bloquea .-> Jobs[Cronjobs, correo, WhatsApp, webhooks, APIs externas]
```

Agregar `SPARTA_DATA_MODE=demo_json|sandbox_mysql|production` y una fábrica de conexiones/proveedores. En `demo_json` se devuelven fixtures para rutas permitidas y se rechaza cualquier mutación con HTTP 403/409. En `sandbox_mysql`, todas las conexiones se resuelven a `127.0.0.1` y a esquemas locales. El modo `production` debe requerir una bandera explícita adicional, por ejemplo `SPARTA_ALLOW_PRODUCTION=1`, para evitar activarlo por accidente.

## Base sandbox necesaria en XAMPP

No hay un volcado completo de los esquemas versionado en este repositorio; solo existen migraciones parciales en `scripts/migration_*`. Para una réplica funcional se necesita un `mysqldump --no-data` de cada fuente y, después, datos anonimizados o generados. El orden correcto es:

1. Extraer únicamente estructura de Principal, Legacy, Segundometro, AWS operativa, Maxi producción, Maxi Guatemala y Geografía.
2. Importar los esquemas a MySQL local con nombres `sparta_sandbox`, `legacy_sandbox`, `segundometro_sandbox`, `aws_sandbox`, `maxi_prod_sandbox`, `maxi_guat_sandbox` y `geo_sandbox`.
3. Cargar un conjunto mínimo consistente: usuarios/roles/permisos, personas/puestos, créditos y clientes ficticios, motos y operaciones, tickets/asignaciones, inventario, rutas, catálogos y una semana de primeros pagos.
4. Crear un usuario MySQL exclusivo de sandbox, sin permisos en hosts remotos. Para las pantallas que usan `estado_cuenta.*`, crear también ese esquema local o adaptar el calificador mediante una constante de esquema.
5. Ejecutar únicamente las migraciones requeridas sobre el sandbox, nunca sobre producción desde la UI.

Ejemplo de archivo `.env.sandbox` (no registrar en Git):

```dotenv
SPARTA_DATA_MODE=sandbox_mysql
SPARTA_ALLOW_PRODUCTION=0
DB_HOST=127.0.0.1
DB_PUERTO=3306
DB_NAME=sparta_sandbox
DB_USER=sparta_sandbox_user
DB_PASSWORD=una_clave_local
LEGACY_DB_HOST=127.0.0.1
LEGACY_DB_PORT=3306
LEGACY_DB_NAME=legacy_sandbox
LEGACY_DB_USER=sparta_sandbox_user
LEGACY_DB_PASSWORD=una_clave_local
SEGUNDOMETRO_DB_HOST=127.0.0.1
SEGUNDOMETRO_DB_PORT=3306
SEGUNDOMETRO_DB_NAME=segundometro_sandbox
SEGUNDOMETRO_DB_USER=sparta_sandbox_user
SEGUNDOMETRO_DB_PASSWORD=una_clave_local
AWS_DB_HOST=127.0.0.1
AWS_DB_PORT=3306
AWS_DB_DEFAULT_SCHEMA=aws_sandbox
AWS_DB_USER=sparta_sandbox_user
AWS_DB_PASSWORD=una_clave_local
WHATSAPP_CLOUD_ENABLED=0
```

Las variables `MAXI_*`, `MAXI_GUAT_*` y `GEO_*` deben seguir el mismo patrón local, o los módulos correspondientes deben quedar en JSON. Las claves de correo, IA, mapas, AWS, webhooks y tokens S2 deben estar vacías en demo.

## Recomendación de ejecución por fases

1. Implementar el bloqueo global de efectos externos y el modo de datos; verificar que ninguna conexión tenga host fuera de `127.0.0.1` en sandbox.
2. Habilitar JSON para reportes y catálogos de demostración.
3. Preparar el esquema MySQL y un seeder anonimizado para Capital Humano, tickets, convenios, motos/almacén, Atlas y Segundometro.
4. Migrar gradualmente las operaciones de cada módulo a repositorios inyectables. Empezar por Estado de cuenta, Motos adjudicadas y Capital Humano, que tienen mayor acoplamiento y riesgo.
5. Añadir pruebas que fallen si `sandbox_mysql` intenta llamar a una URL externa o si alguna conexión no es local.

## Decisión sugerida

Para una demo navegable: JSON para Analítica, catálogos, rutas/mapas y consultas de crédito; MySQL sandbox para login, permisos, RRHH, tickets, almacén, Atlas y flujos operativos. Para pruebas de integración completas, usar solo MySQL sandbox multibase y mocks HTTP.
