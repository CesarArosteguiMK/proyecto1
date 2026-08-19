from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from pathlib import Path

OUT = Path(__file__).resolve().parents[1] / 'docs' / 'propuestas_mejora_codigo_fundamentadas.docx'

BLUE = '1F4E79'
LIGHT_BLUE = 'D9EAF7'
GRAY = '666666'

def set_cell_shading(cell, fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement('w:shd')
    shd.set(qn('w:fill'), fill)
    tc_pr.append(shd)

def set_cell_margins(cell, top=90, start=120, bottom=90, end=120):
    tc = cell._tc
    tcPr = tc.get_or_add_tcPr()
    tcMar = tcPr.first_child_found_in('w:tcMar')
    if tcMar is None:
        tcMar = OxmlElement('w:tcMar')
        tcPr.append(tcMar)
    for m, value in [('top', top), ('start', start), ('bottom', bottom), ('end', end)]:
        node = tcMar.find(qn(f'w:{m}'))
        if node is None:
            node = OxmlElement(f'w:{m}')
            tcMar.append(node)
        node.set(qn('w:w'), str(value))
        node.set(qn('w:type'), 'dxa')

def set_repeat_table_header(row):
    trPr = row._tr.get_or_add_trPr()
    tblHeader = OxmlElement('w:tblHeader')
    tblHeader.set(qn('w:val'), 'true')
    trPr.append(tblHeader)

def set_run_font(run, size=10.5, bold=False, color='000000', italic=False):
    run.font.name = 'Calibri'
    run._element.rPr.rFonts.set(qn('w:ascii'), 'Calibri')
    run._element.rPr.rFonts.set(qn('w:hAnsi'), 'Calibri')
    run.font.size = Pt(size)
    run.bold = bold
    run.italic = italic
    run.font.color.rgb = RGBColor.from_string(color)

def add_text(p, text, **kwargs):
    r = p.add_run(text)
    set_run_font(r, **kwargs)
    return r

def add_label_value(doc, label, value):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(0)
    p.paragraph_format.space_after = Pt(4)
    p.paragraph_format.line_spacing = 1.12
    add_text(p, label + ' ', bold=True, color=BLUE)
    add_text(p, value)
    return p

def add_code_ref(doc, refs):
    p = doc.add_paragraph()
    p.paragraph_format.left_indent = Inches(0.18)
    p.paragraph_format.space_before = Pt(0)
    p.paragraph_format.space_after = Pt(6)
    p.paragraph_format.line_spacing = 1.05
    add_text(p, 'Evidencia revisada: ', size=9.2, bold=True, color=GRAY)
    add_text(p, refs, size=9.2, color=GRAY)

items = [
    {
        'title': '5. Credenciales y conexiones',
        'refs': r'backend/core/EnvLoader.php (lineas 16, 73-76); backend/core/Database.php (17-24, 62); DatabaseAWS.php (18-25); DatabaseGeo.php (23-30); DatabaseLegacy.php (15-22).',
        'current': 'El sistema ya lee credenciales desde variables de entorno, no desde valores visibles en los archivos revisados. Sin embargo, existen varias clases de conexion y los mensajes de error pueden registrar esquema, host, URI y detalle de la excepcion.',
        'change': 'Mantener EnvLoader como punto central y agregar un registro de conexiones permitidas: nombre logico, proposito, ambiente y permisos esperados. Normalizar los errores para que el log conserve un identificador de conexion, pero no URI completa, host sensible ni detalle que revele configuracion.',
        'benefit': 'Reduce exposicion accidental en logs y facilita identificar que conexion utiliza cada modulo sin cambiar la logica de negocio.'
    },
    {
        'title': '6 y 15. Documentacion de endpoints y rutas visuales',
        'refs': r'backend/services/atc-temporal-api/server.php (15-18, 111-122); backend/controllers/ConfigMotosAdj.php (10-107); backend/views/config_motos_adj_rutas.php (157, 172).',
        'current': 'El servicio ATC temporal ya genera una especificacion OpenAPI y una pagina Swagger en /docs. El mismo patron no esta disponible como estandar en los modulos principales: para conocer Configuracion de Motos hay que revisar controlador, vistas y llamadas fetch.',
        'change': 'Conservar OpenAPI como contrato y usar Scalar como visor moderno de documentacion. Iniciar con ConfigMotosAdj: documentar /consulta, /rutas, /obtener y /guardar, sus permisos, parametros, respuestas y la pantalla que los consume. La documentacion se sirve como pagina interna protegida.',
        'benefit': 'Hace visibles las rutas reales y sus contratos sin modificar endpoints ni base de datos.'
    },
    {
        'title': '7. Acoplamiento entre modelo y estructura de base de datos',
        'refs': r'backend/models/ConfigMotosAdj.php (19-29); backend/models/TrackingRecoleccion.php (583-656, 812-874); backend/services/LeonidasAppearanceService.php (279, 319-343).',
        'current': 'Al instanciar ConfigMotosAdj se ejecuta asegurarTabla(); ese metodo puede crear config_motos_adj. Tracking y Leonidas tambien crean o alteran tablas desde clases que participan en el flujo funcional.',
        'change': 'Extraer la estructura a migraciones y dejar el modelo solo para consultar o guardar datos. De forma gradual, crear repositorios de acceso a datos por modulo. Ejemplo: ConfigMotosAdjRepository conserva obtener/guardar; la creacion de config_motos_adj queda en una migracion previa al despliegue.',
        'benefit': 'Una pantalla deja de requerir permiso CREATE o ALTER y el comportamiento es predecible entre ambientes.'
    },
    {
        'title': '9. Logs y auditoria',
        'refs': r'backend/controllers/TrackingRecoleccion.php (1645); backend/models/CapHum.php (3785, 4712, 6454, 7094); backend/core/Database.php (62).',
        'current': 'Existen logs utiles pero dispersos. Tracking registra telemetria como JSON y Capital Humano puede registrar detalles de excepcion, incluso trace completo. Estos modulos manejan informacion potencialmente sensible.',
        'change': 'Crear un AppLogger comun con modulo, accion, resultado, usuario, nivel e identificador de correlacion. Definir campos prohibidos: contrasena, token, domicilio, telefono, documento, ubicacion precisa y contenido de archivos. Mantener una auditoria funcional separada para accesos o cambios a datos sensibles.',
        'benefit': 'Permite diagnostico y trazabilidad sin convertir los logs en una fuente de datos personales o secretos.'
    },
    {
        'title': '13. Pantallas con varias fuentes o dependencias',
        'refs': r'backend/views/config_motos_adj.php (8-20); backend/models/AlmacenVirtual.php (201, 3162-3165, 3273-3276, 3596-3598).',
        'current': 'Configuracion de Motos concentra rutas y FAD. Almacen Virtual consulta sus tablas y tambien depende de Tracking para detectar o filtrar motos recolectadas; cuando falta una dependencia devuelve mensajes tecnicos sobre tablas o migraciones.',
        'change': 'Crear una fachada de servicio por pantalla. Ejemplo: AlmacenVirtualTrackingService devuelve tracking_disponible y datos de negocio; la vista no conoce tablas ni scripts. Separar internamente RutasConfigService y FadConfigService sin obligar a cambiar la pantalla inicial.',
        'benefit': 'Las dependencias quedan encapsuladas y los mensajes al usuario son funcionales, no instrucciones de base de datos.'
    },
    {
        'title': '17. Control de cambios estructurales',
        'refs': r'scripts/migration_almacen_virtual_inicial.sql (1); scripts/migration_leonidas_operaciones.sql (4); scripts/migration_gestion_campo_etapa2.sql (4); contraste con backend/models/ConfigMotosAdj.php (29).',
        'current': 'Ya existen scripts de migracion, pero conviven con CREATE TABLE y ALTER TABLE dentro de modelos. Por ello, la estructura de una base puede depender tanto de un script manual como de navegar en un modulo.',
        'change': 'Adoptar el directorio de migraciones existente como mecanismo unico para estructura. Cada archivo debe incluir identificador, modulo, objetivo, validacion previa y, cuando sea viable, plan de reversa. Extraer primero las sentencias de ConfigMotosAdj por ser un caso pequeno y ya probado localmente.',
        'benefit': 'Se conoce que cambio estructural se aplica, cuando y por que, sin que una peticion web modifique la BD.'
    },
    {
        'title': '18. Versionamiento de estructura',
        'refs': r'No se encontro una referencia a schema_migrations o a un registro equivalente en backend/ y scripts/. Almacen Virtual detecta ausencia de tablas en tiempo de ejecucion: backend/models/AlmacenVirtual.php (201).',
        'current': 'El sistema puede detectar que falta una tabla, pero no dispone de un registro comun que indique que version de estructura tiene una base o que migracion especifica falta.',
        'change': 'Agregar una unica tabla tecnica schema_migrations con identificador, modulo, archivo, checksum, fecha y resultado. El ejecutor de migraciones consulta ese registro antes de aplicar un cambio y deja evidencia despues.',
        'benefit': 'Complementa las migraciones: evita reaplicar cambios y permite comparar la estructura local, QA y produccion de forma objetiva.'
    },
    {
        'title': '29. Riesgo de ALTER TABLE dentro del flujo normal',
        'refs': r'backend/models/CapHum.php (1462-1505, 5718); backend/models/TrackingRecoleccion.php (840-853, 940-978).',
        'current': 'Capital Humano agrega columnas e indices en vacantes_personal y asigna_jefe. Tracking agrega columnas e indices a tablas de rutas. El propio codigo indica que CREATE y ALTER cierran implicitamente una transaccion en MySQL.',
        'change': 'Ejecutar cada ALTER como migracion fuera de una solicitud web. Aplicar cambios compatibles por etapas: agregar columna nullable, desplegar codigo compatible con version anterior/nueva, completar datos si aplica y solo despues endurecer restricciones. Validar previamente existencia de columnas e indices.',
        'benefit': 'Disminuye bloqueos, commits inesperados y riesgo de interrumpir operaciones de usuarios en tablas con volumen.'
    },
    {
        'title': '39. Fallbacks que ocultan fallos',
        'refs': r'backend/models/TrackingRecoleccion.php (850, 853, 874, 947-978); backend/models/MotosAdjudicadas.php (874-897).',
        'current': 'Hay ALTER TABLE envueltos en catch (Throwable $e) vacios. Si fallan por permisos, bloqueo, incompatibilidad o sintaxis, el flujo continua sin registrar la causa de manera util.',
        'change': 'Reemplazar catch vacios por manejo controlado: log seguro con codigo de evento, estado de capacidad no disponible y respuesta funcional. Ejemplo tecnico: SCHEMA_MIGRATION_REQUIRED; ejemplo para usuario: La funcion se encuentra en actualizacion.',
        'benefit': 'Evita que una base incompleta parezca sana y permite soporte rapido sin exponer SQL o detalles internos a usuarios.'
    },
]

doc = Document()
section = doc.sections[0]
section.top_margin = Inches(0.85)
section.bottom_margin = Inches(0.75)
section.left_margin = Inches(0.85)
section.right_margin = Inches(0.85)
section.header_distance = Inches(0.35)
section.footer_distance = Inches(0.35)

normal = doc.styles['Normal']
normal.font.name = 'Calibri'
normal._element.rPr.rFonts.set(qn('w:ascii'), 'Calibri')
normal._element.rPr.rFonts.set(qn('w:hAnsi'), 'Calibri')
normal.font.size = Pt(10.5)
normal.paragraph_format.space_after = Pt(5)
normal.paragraph_format.line_spacing = 1.12

for style_name, size, color, before, after in [
    ('Heading 1', 16, BLUE, 14, 6),
    ('Heading 2', 13, BLUE, 10, 4),
]:
    style = doc.styles[style_name]
    style.font.name = 'Calibri'
    style._element.rPr.rFonts.set(qn('w:ascii'), 'Calibri')
    style._element.rPr.rFonts.set(qn('w:hAnsi'), 'Calibri')
    style.font.size = Pt(size)
    style.font.color.rgb = RGBColor.from_string(color)
    style.font.bold = True
    style.paragraph_format.space_before = Pt(before)
    style.paragraph_format.space_after = Pt(after)

header = section.header.paragraphs[0]
header.alignment = WD_ALIGN_PARAGRAPH.RIGHT
add_text(header, 'SPARTA | Propuestas de mejora de codigo', size=8.5, color=GRAY)

footer = section.footer.paragraphs[0]
footer.alignment = WD_ALIGN_PARAGRAPH.CENTER
add_text(footer, 'Documento tecnico - evidencia en codigo revisado', size=8.5, color=GRAY)

title = doc.add_paragraph()
title.alignment = WD_ALIGN_PARAGRAPH.CENTER
title.paragraph_format.space_before = Pt(6)
title.paragraph_format.space_after = Pt(5)
add_text(title, 'Propuestas de mejora fundamentadas en codigo', size=21, bold=True, color=BLUE)

subtitle = doc.add_paragraph()
subtitle.alignment = WD_ALIGN_PARAGRAPH.CENTER
subtitle.paragraph_format.space_after = Pt(18)
add_text(subtitle, 'Sistema Sparta - hallazgos, casos concretos y cambios tecnicos sugeridos', size=11, color=GRAY)

lead = doc.add_paragraph()
lead.paragraph_format.space_after = Pt(12)
add_text(lead, 'Objetivo. ', bold=True, color=BLUE)
add_text(lead, 'Documentar propuestas de cambio unicamente donde existe evidencia en el codigo: modulo afectado, comportamiento actual, cambio sugerido y beneficio esperado. Este documento no implementa cambios ni modifica la base de datos.')

doc.add_heading('Resumen ejecutivo', level=1)
summary = doc.add_paragraph()
summary.paragraph_format.space_after = Pt(8)
add_text(summary, 'El hallazgo transversal es la coexistencia de migraciones manuales con sentencias CREATE TABLE y ALTER TABLE dentro de modelos y servicios. Esto hace que la estructura pueda depender de una solicitud web. La propuesta prioriza separar estructura, logica de negocio, documentacion de endpoints y manejo de fallos.')

table = doc.add_table(rows=1, cols=2)
table.alignment = WD_TABLE_ALIGNMENT.CENTER
table.style = 'Table Grid'
table.autofit = False
table.columns[0].width = Inches(1.9)
table.columns[1].width = Inches(4.6)
hdr = table.rows[0]
set_repeat_table_header(hdr)
for idx, text in enumerate(['Area', 'Resultado esperado']):
    cell = hdr.cells[idx]
    cell.width = Inches(1.9 if idx == 0 else 4.6)
    set_cell_shading(cell, BLUE)
    set_cell_margins(cell)
    cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
    p = cell.paragraphs[0]
    add_text(p, text, size=9.5, bold=True, color='FFFFFF')
for area, result in [
    ('Estructura BD', 'Cambios versionados y ejecutados fuera de las solicitudes web.'),
    ('Documentacion', 'Contratos OpenAPI visibles en una interfaz moderna como Scalar.'),
    ('Observabilidad', 'Logs utiles y auditables sin exponer datos sensibles.'),
    ('Dependencias', 'Pantallas con servicios de fachada y estados funcionales claros.'),
]:
    cells = table.add_row().cells
    for c in cells:
        set_cell_margins(c)
        c.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
    add_text(cells[0].paragraphs[0], area, size=9.3, bold=True, color=BLUE)
    add_text(cells[1].paragraphs[0], result, size=9.3)

doc.add_heading('Propuestas con evidencia', level=1)
for item in items:
    doc.add_heading(item['title'], level=2)
    add_code_ref(doc, item['refs'])
    add_label_value(doc, 'Que sucede hoy:', item['current'])
    add_label_value(doc, 'Cambio propuesto:', item['change'])
    add_label_value(doc, 'Beneficio esperado:', item['benefit'])

doc.add_heading('Conclusion', level=1)
conclusion = doc.add_paragraph()
add_text(conclusion, 'No se propone una reescritura total. El cambio tecnico puede iniciarse por modulos y con casos pequenos ya identificados, como Configuracion de Motos. La direccion recomendada es: migraciones versionadas para estructura, modelos enfocados en datos y negocio, contratos OpenAPI con visor moderno, logs seguros y manejo explicito de dependencias o fallos de esquema.')

OUT.parent.mkdir(parents=True, exist_ok=True)
doc.core_properties.title = 'Propuestas de mejora fundamentadas en codigo - Sparta'
doc.core_properties.subject = 'Hallazgos tecnicos y propuestas de cambio'
doc.core_properties.author = 'Codex'
doc.save(OUT)
print(OUT)
