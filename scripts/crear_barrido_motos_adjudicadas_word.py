from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from pathlib import Path

OUT = Path(__file__).resolve().parents[1] / 'docs' / 'barrido_motos_adjudicadas_logica_negocio.docx'
BLUE, NAVY, GRAY, RED, AMBER = '2E74B5', '1F4E79', '666666', '9B1C1C', '7A5A00'

def font(run, size=10.5, bold=False, color='000000', italic=False):
    run.font.name = 'Calibri'
    run._element.rPr.rFonts.set(qn('w:ascii'), 'Calibri')
    run._element.rPr.rFonts.set(qn('w:hAnsi'), 'Calibri')
    run.font.size, run.bold, run.italic = Pt(size), bold, italic
    run.font.color.rgb = RGBColor.from_string(color)

def add(p, text, **kw):
    r = p.add_run(text); font(r, **kw); return r

def shade(cell, fill):
    p = cell._tc.get_or_add_tcPr(); e = OxmlElement('w:shd'); e.set(qn('w:fill'), fill); p.append(e)

def margins(cell):
    p = cell._tc.get_or_add_tcPr(); m = OxmlElement('w:tcMar')
    for side, value in [('top', 80), ('start', 120), ('bottom', 80), ('end', 120)]:
        x = OxmlElement('w:' + side); x.set(qn('w:w'), str(value)); x.set(qn('w:type'), 'dxa'); m.append(x)
    p.append(m)

def header_row(row):
    p = row._tr.get_or_add_trPr(); e = OxmlElement('w:tblHeader'); e.set(qn('w:val'), 'true'); p.append(e)

def para(doc, label, text):
    p = doc.add_paragraph(); p.paragraph_format.space_after = Pt(5); p.paragraph_format.line_spacing = 1.12
    add(p, label + ' ', bold=True, color=NAVY); add(p, text)

findings = [
    ('Alta', 'Transiciones de estado sin matriz formal',
     'Modelo: backend/models/MotosAdjudicadas.php:4289-4360. Controlador: backend/controllers/MotosAdjudicadas.php:3410-3445. Vista: backend/views/motos_adjudicadas_monitoreo.php:546-552.',
     'El endpoint generico acepta cualquier valor de ESTATUS_VALIDOS. Desde Validacion IA permite mover a Procesando IA, aunque el mismo flujo indica que debe esperar el resultado del knockout.',
     'Crear una maquina de estados central: para cada estatus origen definir destinos permitidos, condiciones de evidencia/IA y rol autorizado. El endpoint generico debe usar esa regla, no solo validar que el nombre del estatus exista.',
     'Si. Insertar una operacion sintetica en Validacion IA y llamar el endpoint o metodo con Procesando IA. La prueba debe demostrar si la transicion se acepta sin resultado de IA.'),
    ('Alta', 'Cambio de estado no atomico',
     'backend/models/MotosAdjudicadas.php:4308-4360.',
     'Primero actualiza adj_operacion, despues inserta adj_historial_estatus y despues adj_bitacora sin una transaccion comun. Un fallo intermedio puede dejar estado modificado pero historial o bitacora ausentes.',
     'Encapsular update, historial y bitacora en una transaccion. Si una sentencia falla, realizar rollback y devolver un resultado consistente.',
     'Si. En una BD local, conceder UPDATE sobre adj_operacion y negar INSERT sobre adj_historial_estatus al usuario de prueba; ejecutar el cambio y verificar si queda movimiento parcial.'),
    ('Alta', 'Eliminacion directa de operaciones',
     'Modelo: backend/models/MotosAdjudicadas.php:5632-5641. Endpoint: backend/controllers/MotosAdjudicadas.php:4439-4456.',
     'El comentario menciona una condicion por historial, pero el codigo ejecuta DELETE FROM adj_operacion sin revisar historial, evidencias, observaciones, asignaciones ni dejar auditoria de quien elimino.',
     'Eliminar el endpoint hasta definir regla de negocio. Preferible: baja logica con motivo, usuario y fecha. Si se permite borrado fisico, validar dependencias y ejecutarlo transaccionalmente solo para registros sin actividad.',
     'Si. Cargar una operacion con historial, evidencia y observacion sinteticos. Probar con la estructura real: una llave foranea revelara error; sin ella, se podran detectar posibles registros huerfanos.'),
    ('Alta', 'Alta automatica de operaciones sin validar contexto',
     'Controlador: backend/controllers/MotosAdjudicadas.php:3819-3854. Modelo: backend/models/MotosAdjudicadas.php:8238-8273.',
     'guardarDatosMoto recibe id_credito y usa obtenerOCrearOperacion. Si no existe, crea una operacion en en_transito con nombre de respaldo Credito #..., sin comprobar asignacion vigente del usuario ni si el credito debe pertenecer al pipeline.',
     'Separar consultar operacion de crear operacion. El alta debe exigir una regla explicita: credito elegible, asignacion activa y usuario autorizado. Si no existe operacion, responder con error funcional o invocar un flujo de alta controlado.',
     'Si. Con datos sinteticos, usar un credito sin asignacion y ejecutar guardarDatosMoto. Revisar si aparece una fila nueva en adj_operacion con datos incompletos.'),
    ('Alta', 'DDL ejecutado desde logica de negocio',
     'backend/models/MotosAdjudicadas.php:145, 850, 5327, 7148 y 7192.',
     'El modelo crea tablas y agrega/borra columnas mientras atiende operaciones de moto, cache S2, respaldos de evidencia y REPUVE.',
     'Mover cada CREATE TABLE y ALTER TABLE a migraciones versionadas. El modelo debe comprobar disponibilidad y responder de forma clara; no alterar estructura durante una solicitud web.',
     'Si. Con la copia de estructura, usar un usuario local sin CREATE/ALTER y ejecutar las rutas correspondientes. Se vera que el comportamiento depende de permisos de infraestructura.'),
    ('Alta', 'Errores de esquema silenciados',
     'backend/models/MotosAdjudicadas.php:850-905, especialmente 874-897.',
     'Varios ALTER TABLE de adj_s2_cache_dictamen estan dentro de catch vacios. Un error por permisos, bloqueo o columna incompatible se ignora y el flujo marca la tabla como disponible.',
     'Registrar fallo con codigo seguro y validar cada columna requerida antes de usarla. Si falta una migracion, responder SCHEMA_MIGRATION_REQUIRED y no continuar con una estructura parcial.',
     'Si. Crear o ajustar la tabla local sin una columna requerida y negar ALTER al usuario de prueba. Ejecutar la consulta que usa la cache y verificar el resultado y el log.'),
    ('Media-alta', 'Sincronizacion con Inventario no atomica ni reintentable',
     'backend/controllers/MotosAdjudicadas.php:3429-3441; backend/models/AlmacenVirtual.php:3393.',
     'Tras cambiar estatus a Recibido o en_transito, el controlador intenta crear la unidad en Almacen Virtual. Si falla, el estatus ya cambio y solo devuelve una advertencia; no existe una cola de reintento ni una marca de pendiente.',
     'Crear una integracion transaccional o una tabla de eventos pendientes. La operacion debe conservar sincronizacion_inventario_pendiente hasta recibir confirmacion, con reintento controlado.',
     'Si. En la copia local, provocar que la insercion de Inventario falle por permiso o restriccion. Confirmar que adj_operacion ya cambio mientras Inventario no tiene la unidad.'),
    ('Media-alta', 'Sincronizacion Legacy puede fallar sin evidencia operativa',
     'backend/models/MotosAdjudicadas.php:4657-4658, 4691-4693 y 4696-4732.',
     'Hay capturas de excepcion vacias o consideradas auxiliares. Si Legacy no responde, la bandeja local continua y puede quedar desfasada respecto a Dictum movil o asignaciones externas.',
     'Guardar el intento y resultado de sincronizacion: origen, fecha, operacion, error seguro y siguiente reintento. Mostrar al usuario un estado sincronizacion_pendiente, no datos aparentemente definitivos.',
     'Si. Configurar deliberadamente una conexion Legacy inexistente en local o usar un mock que responda error; comprobar que la pantalla sigue operando y si queda o no una evidencia del desfase.'),
    ('Media', 'Cola IA depende de un proceso externo',
     'Modelo: backend/models/MotosAdjudicadas.php:9078-9158. Worker: scripts/procesar_validaciones_ia_adjudicacion.php:21-25.',
     'El flujo coloca la operacion en Validacion IA y un script CLI procesa pendientes. En el repositorio solo se encontro el worker; su ejecucion periodica depende de una tarea externa del servidor.',
     'Agregar monitoreo de cola: pendientes, ultimo procesamiento, ultimo error y alerta por antiguedad. Documentar y verificar la tarea programada que invoca el worker.',
     'Si, parcialmente. Encolar una operacion sintetica y no ejecutar el worker: quedara pendiente. Para probar resultado completo se requiere API IA de prueba o un mock del cliente Anthropic.'),
    ('Media', 'Limite diario REPUVE vulnerable a concurrencia',
     'backend/models/MotosAdjudicadas.php:6840-6864, 7162-7189.',
     'El sistema cuenta consultas del dia y despues registra el uso en pasos separados. Dos solicitudes concurrentes pueden pasar el conteo antes de que cualquiera inserte su registro.',
     'Reservar el cupo dentro de una transaccion o mediante una tabla diaria con llave unica usuario-fecha y contador atomico. El llamado externo debe suceder solo despues de reservar el cupo.',
     'Si, con mock REPUVE. Configurar URL local simulada y lanzar dos o mas solicitudes concurrentes para el mismo usuario cuando queden pocos cupos.'),
    ('Media', 'Responsabilidades excesivamente concentradas',
     'Modelo: 10,285 lineas y 194 funciones. Controlador: 4,458 lineas y 137 funciones. Incluye Pipeline, Evidencias, IA, REPUVE, Legacy, Monitoreo y Almacen Virtual.',
     'Las reglas de negocio estan repartidas entre un modelo muy extenso, el controlador y otros modulos. Esto eleva la probabilidad de que una nueva regla cambie un flujo ya existente sin detectar la dependencia.',
     'Separar por servicios: FlujoAdjudicacion, Evidencias, Repuve, IntegracionLegacy, ValidacionIA y coordinacion de Inventario. No es un error ejecutable por si mismo, pero dificulta probar y mantener las reglas anteriores.',
     'No se reproduce como fallo puntual. Se valida mediante pruebas por servicio despues de extraer cada responsabilidad, comenzando por la maquina de estados.'),
]

doc = Document(); sec = doc.sections[0]
sec.top_margin, sec.bottom_margin, sec.left_margin, sec.right_margin = Inches(.85), Inches(.75), Inches(.85), Inches(.85)
sec.header_distance, sec.footer_distance = Inches(.35), Inches(.35)
normal = doc.styles['Normal']; normal.font.name='Calibri'; normal._element.rPr.rFonts.set(qn('w:ascii'),'Calibri'); normal._element.rPr.rFonts.set(qn('w:hAnsi'),'Calibri'); normal.font.size=Pt(10.5); normal.paragraph_format.space_after=Pt(5); normal.paragraph_format.line_spacing=1.12
for name,size,color,before,after in [('Heading 1',16,BLUE,16,8),('Heading 2',13,BLUE,12,6),('Heading 3',11.5,NAVY,8,4)]:
    s=doc.styles[name]; s.font.name='Calibri'; s._element.rPr.rFonts.set(qn('w:ascii'),'Calibri'); s._element.rPr.rFonts.set(qn('w:hAnsi'),'Calibri'); s.font.size=Pt(size); s.font.bold=True; s.font.color.rgb=RGBColor.from_string(color); s.paragraph_format.space_before=Pt(before); s.paragraph_format.space_after=Pt(after)
header=sec.header.paragraphs[0]; header.alignment=WD_ALIGN_PARAGRAPH.RIGHT; add(header,'SPARTA | Barrido de logica de negocio',size=8.5,color=GRAY)
footer=sec.footer.paragraphs[0]; footer.alignment=WD_ALIGN_PARAGRAPH.CENTER; add(footer,'Documento de analisis tecnico - sin cambios aplicados',size=8.5,color=GRAY)

p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER; p.paragraph_format.space_before=Pt(8); p.paragraph_format.space_after=Pt(5); add(p,'Barrido de logica de negocio',size=22,bold=True,color=NAVY)
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER; p.paragraph_format.space_after=Pt(18); add(p,'Modulo Motos Adjudicadas - hallazgos y posibilidad de reproduccion local',size=11,color=GRAY)
para(doc,'Objetivo.','Identificar reglas de negocio que puedan estar rotas, incompletas o expuestas a inconsistencias, y definir si pueden comprobarse sin produccion mediante una copia de estructura y datos sinteticos.')

doc.add_heading('Alcance y limite del analisis',level=1)
para(doc,'Alcance revisado:','modelo, controlador, vistas de Monitoreo y Atencion a Clientes, integracion con Almacen Virtual, REPUVE, Legacy y el worker de validacion IA.')
para(doc,'Resultado de sintaxis:','los archivos backend/models/MotosAdjudicadas.php y backend/controllers/MotosAdjudicadas.php pasan php -l.')
para(doc,'Limite:','es una revision estatica. Confirma rutas y reglas escritas en codigo, pero los efectos exactos en una instalacion real deben verificarse con la prueba local propuesta.')

doc.add_heading('Resumen de riesgos',level=1)
t=doc.add_table(rows=1,cols=3); t.alignment=WD_TABLE_ALIGNMENT.CENTER; t.style='Table Grid'; t.autofit=False
for cell,w,text in zip(t.rows[0].cells,[1.0,3.1,2.4],['Prioridad','Hallazgo','Prueba local']):
    cell.width=Inches(w); margins(cell); shade(cell,BLUE); cell.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER; add(cell.paragraphs[0],text,size=9,bold=True,color='FFFFFF')
header_row(t.rows[0])
for pr,title,_,_,_,test in findings:
    cells=t.add_row().cells
    for c,w in zip(cells,[1.0,3.1,2.4]): c.width=Inches(w); margins(c); c.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
    add(cells[0].paragraphs[0],pr,size=8.6,bold=True,color=RED if pr=='Alta' else AMBER)
    add(cells[1].paragraphs[0],title,size=8.6,bold=True,color=NAVY)
    add(cells[2].paragraphs[0],'Si' if test.startswith('Si') else 'Parcial',size=8.6)

doc.add_heading('Hallazgos detallados',level=1)
for i,(priority,title,evidence,current,change,test) in enumerate(findings,1):
    doc.add_heading(f'{i}. {title} ({priority})',level=2)
    p=doc.add_paragraph(); p.paragraph_format.space_after=Pt(5); add(p,'Evidencia: ',size=9.3,bold=True,color=GRAY); add(p,evidence,size=9.3,color=GRAY)
    para(doc,'Que ocurre hoy:',current)
    para(doc,'Cambio tecnico propuesto:',change)
    para(doc,'Comprobacion local:',test)

doc.add_heading('Se puede probar con una copia de estructura',level=1)
para(doc,'Respuesta corta:','si. Una copia de solo estructura, sin datos personales ni datos productivos, permite reproducir de forma segura la mayor parte de los hallazgos. Debe cargarse con datos sinteticos y usuarios locales de permisos limitados.')
doc.add_heading('Elementos minimos de la base local',level=2)
for text in [
    'Estructura de adj_operacion, adj_historial_estatus, adj_bitacora, adj_evidencia, adj_observacion y asigna_creditos_adjudicacion.',
    'Estructura de las tablas de apoyo necesarias para Inventario, REPUVE y la cola de knockout IA.',
    'Datos ficticios: creditos, una o dos personas, asignaciones, operaciones en cada estatus, evidencias aceptadas/rechazadas y registros de historial.',
    'Usuario de aplicacion local sin permisos CREATE ni ALTER para comprobar que las rutas no dependan de DDL.',
    'Usuarios de prueba por rol o modulo, segun el control de sesiones disponible en local.',
]:
    p=doc.add_paragraph(style='List Bullet'); p.paragraph_format.space_after=Pt(3); add(p,text)

doc.add_heading('Servicios que deben simularse',level=2)
para(doc,'Legacy y Dictum movil:','usar una conexion falsa o un mock local que devuelva exito, error y tiempo de espera. Esto permite ver si se registra el desfase y si la bandeja comunica el estado correcto.')
para(doc,'REPUVE/Nubarium:','configurar una URL local simulada que responda JSON controlado. Asi se pueden probar cupo diario, reintentos, errores HTTP y respuestas incompletas sin usar la API real.')
para(doc,'Anthropic/IA:','usar una clave de prueba o un adaptador simulado. Para probar la cola no se requiere IA real: basta encolar una operacion y ejecutar o detener el worker controladamente.')

doc.add_heading('Orden recomendado de pruebas locales',level=2)
for text in [
    'Comprobar primero la maquina de estados y registrar resultados esperados por transicion.',
    'Probar la creacion automatica de operaciones con credito asignado, no asignado e inexistente.',
    'Provocar de forma controlada un fallo de historial despues del update de estatus para detectar estados parciales.',
    'Probar el borrado con dependencias reales y verificar si existen huérfanos o error de llave foranea.',
    'Ejecutar rutas con usuario local sin DDL para evidenciar CREATE/ALTER durante navegacion.',
    'Simular fallos de Inventario, Legacy, REPUVE e IA y revisar que se conserve una accion pendiente o evidencia de error.',
]:
    p=doc.add_paragraph(style='List Number'); p.paragraph_format.space_after=Pt(3); add(p,text)

doc.add_heading('Conclusion',level=1)
para(doc,'Conclusion:','la copia de estructura mas datos de prueba es suficiente para confirmar los riesgos principales sin acceder a produccion. Los casos prioritarios para una primera prueba son transiciones de estatus, alta automatica de operaciones, borrado directo, DDL durante solicitudes y sincronizacion fallida con Inventario. Los servicios externos requieren mocks o configuracion de prueba, pero tambien son comprobables localmente.')

OUT.parent.mkdir(parents=True,exist_ok=True); doc.core_properties.title='Barrido Motos Adjudicadas - Logica de negocio'; doc.core_properties.author='Codex'; doc.save(OUT); print(OUT)
