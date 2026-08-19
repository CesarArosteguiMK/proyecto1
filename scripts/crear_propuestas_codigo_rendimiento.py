from pathlib import Path
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

OUT = Path(__file__).resolve().parents[1] / 'docs' / 'propuestas_codigo_rendimiento_fundamentadas.docx'
BLUE, GRAY = '1F4E79', '666666'

def font(run, size=10.3, bold=False, color='000000'):
    run.font.name = 'Calibri'
    run._element.rPr.rFonts.set(qn('w:ascii'), 'Calibri')
    run._element.rPr.rFonts.set(qn('w:hAnsi'), 'Calibri')
    run.font.size = Pt(size); run.bold = bold; run.font.color.rgb = RGBColor.from_string(color)

def add(p, text, **kwargs):
    r = p.add_run(text); font(r, **kwargs); return r

def shade(cell, value):
    node = OxmlElement('w:shd'); node.set(qn('w:fill'), value)
    cell._tc.get_or_add_tcPr().append(node)

def repeat_header(row):
    node = OxmlElement('w:tblHeader'); node.set(qn('w:val'), 'true')
    row._tr.get_or_add_trPr().append(node)

def ref(doc, text):
    p = doc.add_paragraph(); p.paragraph_format.left_indent = Inches(.18); p.paragraph_format.space_after = Pt(5)
    add(p, 'Evidencia: ', size=9, bold=True, color=GRAY); add(p, text, size=9, color=GRAY)

def field(doc, label, value):
    p = doc.add_paragraph(); p.paragraph_format.space_after = Pt(4); p.paragraph_format.line_spacing = 1.08
    add(p, label + ' ', bold=True, color=BLUE); add(p, value)

items = [
    {
        'title': '1. Pipeline de Motos: subconsultas correlacionadas por cada operación',
        'risk': 'Al cargar hasta 500 operaciones, la consulta calcula repetidamente historial de estatus, número de evidencias, gestor, fecha de retención y último dictamen para cada fila. Además ejecuta un COUNT separado para el total.',
        'refs': 'backend/models/MotosAdjudicadas.php, obtenerPipeline(), líneas 3264-3359. Destacan las subconsultas de 3310, 3322, 3330, 3331, 3338 y 3351.',
        'proposal': 'Reescribir la consulta con tablas derivadas o CTEs agrupadas una sola vez por id_operacion/id_credito; después unir esos resultados al pipeline. Mantener paginación del lado del servidor. Validar el plan con EXPLAIN antes y después en la copia local.',
        'db': 'Verificar índices, no agregarlos a ciegas: adj_historial_estatus(id_operacion, estatus_nuevo, fecha), adj_evidencia(id_operacion), asigna_creditos_adjudicacion(id_credito, estatus) y adj_dictamen(id_operacion, fecha_alta).',
        'benefit': 'Menos trabajo repetido por fila y menor latencia en la pantalla de monitoreo conforme crezca la operación.'
    },
    {
        'title': '2. Filtro del pipeline que pierde aprovechamiento de índices',
        'risk': 'Cuando hay búsqueda, el filtro convierte id_credito a texto y usa LIKE con comodín inicial para los tres campos. CAST(o.id_credito AS CHAR) LIKE "%texto%" impide usar eficientemente un índice numérico de id_credito; el comodín inicial también limita los índices de texto.',
        'refs': 'backend/models/MotosAdjudicadas.php, obtenerPipeline(), líneas 3276-3278.',
        'proposal': 'Separar el caso numérico: si el filtro es un ID válido, comparar o.id_credito = :id. Para folio/nombre usar búsqueda por prefijo o un mecanismo de búsqueda de texto que corresponda al volumen real. Conservar la búsqueda parcial sólo si es requisito funcional y medirla.',
        'db': 'Revisar EXPLAIN y cardinalidad. Un posible índice compuesto debe justificarse con el WHERE y ORDER BY reales, no sólo por el nombre de las columnas.',
        'benefit': 'Las búsquedas por crédito dejan de escanear o convertir innecesariamente muchas filas.'
    },
    {
        'title': '3. Abrir un detalle de Moto tiene efectos de escritura y puede descargar archivos',
        'risk': 'obtenerDetalle() inicia aseguramiento de columnas, consulta la operación y dispara sincronización de reemplazos de evidencias. Esa sincronización puede actualizar filas; si una evidencia remota debe respaldarse, descarga el archivo durante la solicitud. El timeout de esa descarga puede llegar a 90 segundos.',
        'refs': 'backend/models/MotosAdjudicadas.php: obtenerDetalle() líneas 3778 en adelante; respaldarEvidenciaDictumApp() líneas 5372-5442, en particular CURLOPT_TIMEOUT 90 en 5409-5418.',
        'proposal': 'Convertir el GET de detalle en lectura. Mover respaldo/sincronización a una cola o proceso de fondo y mostrar un estado de “respaldo pendiente/procesando”. Para correcciones históricas, usar un comando o migración de datos por lotes, no la visita de un usuario.',
        'db': 'No requiere cambiar tablas para la primera fase si ya existe un estado de evidencia. Si hace falta, una migración pequeña puede agregar fecha/estado de sincronización e índice por estado.',
        'benefit': 'Abrir una pantalla no queda bloqueado por red, almacenamiento o escrituras ajenas a la lectura.'
    },
    {
        'title': '4. Mis adjudicaciones sincroniza y agrega datos globales en la solicitud',
        'risk': 'La función sincroniza DictumApp antes de consultar. Después ejecuta una agregación de adj_evidencia para todas las operaciones (GROUP BY id_operacion), aunque la pantalla es de una persona, y no tiene LIMIT/paginación en la consulta principal.',
        'refs': 'backend/models/MotosAdjudicadas.php, obtenerMisAdjudicaciones(), líneas 5655-5657 y 5677-5733; agregado de evidencias en 5707-5720.',
        'proposal': 'Ejecutar sincronización por trabajo programado o cola, con marca de última sincronización. Limitar primero los créditos de la persona y agregar evidencias sólo de esas operaciones. Añadir paginación/cursor si el listado puede crecer.',
        'db': 'Comprobar índices en asigna_creditos_adjudicacion(id_personal_adj, estatus, fecha_alta), adj_operacion(id_credito, id) y adj_evidencia(id_operacion, slot, estatus).',
        'benefit': 'El tiempo de la pantalla depende de las adjudicaciones del usuario, no del tamaño total de adj_evidencia.'
    },
    {
        'title': '5. Consulta REPUVE: llamada externa dentro de la interacción web',
        'risk': 'El flujo asegura tablas de REPUVE y realiza una consulta HTTP a un proveedor externo. Aunque el código reutiliza resultados ya guardados, una consulta nueva queda ligada al tiempo de red, disponibilidad del proveedor y posible concurrencia de usuarios.',
        'refs': 'backend/models/MotosAdjudicadas.php, consultarRepuvePorCredito() líneas 6673-6675 y núcleo desde 6726; asegurar tablas en 6732-6733. Las tablas y cambios de esquema se observan en 7151-7236.',
        'proposal': 'Conservar la experiencia visual: al solicitar una consulta nueva, crear una tarea breve y responder “procesando”; la página consulta el resultado guardado por polling controlado. Mantener cache y límite diario actuales. Usar timeout de conexión y timeout total explícitos.',
        'db': 'Asegurar mediante migración los índices de búsqueda/estado de adj_repuve_consulta y adj_repuve_consulta_log; no ejecutar CREATE/ALTER al atender el clic.',
        'benefit': 'Una caída o lentitud externa no congela el navegador ni consume trabajadores web por demasiado tiempo.'
    },
    {
        'title': '6. Historial semanal de Tickets: hasta 15,000 filas se fusionan en PHP',
        'risk': 'La función carga tres conjuntos independientes con LIMIT 5000 cada uno, luego combina arreglos y agrupa semanas en PHP. En el peor caso materializa y procesa 15,000 registros por solicitud, más el costo de transferencia desde MySQL.',
        'refs': 'backend/models/Ticket.php, getHistorialSemanalMisTickets(), líneas 2746-2821; límites en 2765, 2779 y 2794; array_merge y agrupación en 2801-2804.',
        'proposal': 'Definir la necesidad de la pantalla: si sólo muestra resumen semanal, agrupar/contar en SQL por rango de fechas y cargar detalle bajo demanda. Si requiere detalle, paginar por semana y usar un intervalo explícito. Evitar traer históricos completos para después reducirlos en PHP.',
        'db': 'Validar índices para cada ORDER BY/WHERE: ticket_historico(tipo_accion, fecha_eliminacion), sabueso_ilocalizables_historico(activo, origen, semana_inicio) y el histórico de intentos por semana/actualización.',
        'benefit': 'Menor memoria PHP, menor transferencia y tiempos estables aun con crecimiento de históricos.'
    },
    {
        'title': '7. DDL y verificación de esquema dentro de rutas funcionales',
        'risk': 'Los modelos ejecutan CREATE TABLE, ALTER TABLE, SHOW COLUMNS o consultas a information_schema durante acciones funcionales. Esto agrega consultas de metadatos, puede bloquear por DDL y, en MySQL/MariaDB, DDL puede confirmar implícitamente transacciones.',
        'refs': 'Motos: backend/models/MotosAdjudicadas.php líneas 127, 165, 857-896, 5335-5356 y 7151-7236. Ticket: backend/models/Ticket.php líneas 2434-2481 y uso de aseguramiento previo en 2754-2755. Capital Humano: backend/models/CapHum.php líneas 89, 106, 644-680, 1432-1505.',
        'proposal': 'Extraer cada CREATE/ALTER/índice a migraciones versionadas por módulo. La aplicación sólo valida una versión ya aplicada y falla de forma controlada si falta. El primer objetivo debe ser quitar el aseguramiento de rutas de alto tráfico: detalle, pipeline, REPUVE e historial.',
        'db': 'Sí: este punto requiere ejecutar las migraciones de estructura una vez por ambiente. No implica que el código web cree tablas directamente.',
        'benefit': 'Menos consultas de metadatos por solicitud, eliminación de bloqueos inesperados y comportamiento igual entre local, QA y producción.'
    },
    {
        'title': '8. Fallos de ALTER que pueden quedar ocultos y repetirse',
        'risk': 'En el aseguramiento de cache S2 de Motos se intentan varios ALTER dentro de capturas que continúan el flujo. Si hay permisos insuficientes o incompatibilidad, la aplicación puede seguir con una estructura parcial y repetir intentos en peticiones posteriores.',
        'refs': 'backend/models/MotosAdjudicadas.php, asegurarTablaCacheS2Dictamen(), líneas 857-897; ALTER individuales dentro de bloques catch en 874-897.',
        'proposal': 'El ALTER pasa a migración. En tiempo de ejecución, sustituir el intento por una comprobación ligera/versionada y un log técnico con código de evento. No presentar SQL al usuario final.',
        'db': 'La migración debe registrar éxito y checksum en una tabla técnica de versiones. La aplicación no necesita permisos ALTER.',
        'benefit': 'Evita degradación silenciosa y repetición de excepciones o intentos de DDL bajo carga.'
    },
    {
        'title': '9. Reordenar sucursales realiza una actualización por elemento',
        'risk': 'Al guardar el orden de una ruta, se abre una transacción y se ejecuta un UPDATE por cada sucursal. La transacción es correcta para consistencia, pero en rutas largas el número de viajes a base crece linealmente.',
        'refs': 'backend/models/Atlas.php, guardarOrdenRutaSucursales(), líneas 5659-5689; foreach con actualización desde 5670.',
        'proposal': 'Para listas pequeñas puede mantenerse. Para rutas grandes, reemplazar los UPDATE individuales por una sola sentencia UPDATE ... CASE o por una tabla temporal/lote, manteniendo la misma transacción y validando que todos los IDs pertenecen a la ruta.',
        'db': 'Verificar índice atlas_ruta_sucursales(id, ruta_id) o su equivalente real antes de optimizar.',
        'benefit': 'Reduce viajes a base de datos al reordenar rutas extensas sin alterar el flujo visual.'
    },
]

doc = Document()
sec = doc.sections[0]
sec.top_margin = Inches(.75); sec.bottom_margin = Inches(.7); sec.left_margin = Inches(.8); sec.right_margin = Inches(.8)
style = doc.styles['Normal']; style.font.name = 'Calibri'; style._element.rPr.rFonts.set(qn('w:ascii'), 'Calibri'); style.font.size = Pt(10.3)
style.paragraph_format.space_after = Pt(5)
for name, size in [('Heading 1', 15), ('Heading 2', 12.5)]:
    s = doc.styles[name]; s.font.name = 'Calibri'; s._element.rPr.rFonts.set(qn('w:ascii'), 'Calibri'); s.font.size = Pt(size); s.font.color.rgb = RGBColor.from_string(BLUE); s.font.bold = True

head = sec.header.paragraphs[0]; head.alignment = WD_ALIGN_PARAGRAPH.RIGHT; add(head, 'SPARTA | Código y rendimiento', size=8.5, color=GRAY)
foot = sec.footer.paragraphs[0]; foot.alignment = WD_ALIGN_PARAGRAPH.CENTER; add(foot, 'Análisis estático: validar con datos de prueba, EXPLAIN y métricas locales', size=8.5, color=GRAY)

p = doc.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER; add(p, 'Propuestas de código y rendimiento', size=21, bold=True, color=BLUE)
p = doc.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER; add(p, 'Hallazgos fundamentados en módulos revisados — versión enfocada en ejecución', size=11, color=GRAY)

doc.add_heading('Alcance y criterio', 1)
p = doc.add_paragraph(); add(p, 'Esta versión sustituye el enfoque anterior por mejoras observables en código: consultas SQL, cantidad de datos, recorridos, operaciones de archivo/red en solicitudes web y DDL en ejecución. Excluye propuestas de documentación, diseño visual, organización del equipo o metodología. Los hallazgos son estáticos: señalan riesgo técnico; la prioridad final debe confirmarse en una copia local de estructura y datos de prueba mediante EXPLAIN, tiempo de respuesta y uso de memoria.')

doc.add_heading('Prioridad sugerida', 1)
t = doc.add_table(rows=1, cols=3); t.style = 'Table Grid'; t.alignment = WD_TABLE_ALIGNMENT.CENTER
repeat_header(t.rows[0])
for cell, txt in zip(t.rows[0].cells, ['Prioridad', 'Acción', 'Motivo técnico']):
    shade(cell, BLUE); add(cell.paragraphs[0], txt, size=9.2, bold=True, color='FFFFFF')
for row in [
    ('Alta', '1, 3, 4, 6 y 7', 'Afectan solicitudes de consulta, red/archivos, memoria o ejecución de DDL.'),
    ('Media', '2, 5 y 8', 'Reducen búsquedas costosas y comportamiento degradado por esquema incompleto.'),
    ('Condicionada al volumen', '9', 'Es útil cuando las rutas contienen suficientes sucursales para que los UPDATE individuales sean notorios.'),
]:
    cells = t.add_row().cells
    for c, value in zip(cells, row): add(c.paragraphs[0], value, size=9.1)

doc.add_heading('Propuestas fundamentadas', 1)
for it in items:
    doc.add_heading(it['title'], 2); ref(doc, it['refs']); field(doc, 'Qué sucede en código:', it['risk']); field(doc, 'Cambio técnico propuesto:', it['proposal']); field(doc, 'Validación/impacto en base de datos:', it['db']); field(doc, 'Resultado esperado:', it['benefit'])

doc.add_heading('Plan de validación local sin tocar producción', 1)
for text in [
    'Importar una copia de sólo estructura y un conjunto controlado de datos ficticios o anonimizados.',
    'Ejecutar EXPLAIN para cada consulta original y propuesta; comparar filas examinadas, uso de índices y tiempo.',
    'Medir tres casos: lista pequeña, volumen medio y volumen alto; registrar tiempo de respuesta, memoria PHP y número de consultas.',
    'Simular un proveedor lento o inaccesible para REPUVE/DictumApp y comprobar que la pantalla responde con estado de proceso, no con bloqueo.',
    'Aplicar las migraciones sólo en la base local, volver a iniciar la aplicación y comprobar que ninguna ruta funcional ejecuta CREATE o ALTER.'
]:
    p = doc.add_paragraph(style='List Bullet'); add(p, text)

doc.add_heading('Conclusión', 1)
p = doc.add_paragraph(); add(p, 'La mejora más valiosa no es una reescritura total: consiste en sacar del camino de la solicitud web aquello que escala mal —DDL, sincronización externa, descarga de archivos y agregaciones globales— y en hacer que las consultas trabajen por conjuntos, no por fila. Puede aplicarse módulo por módulo, empezando por Motos Adjudicadas y el historial de Tickets, sin cambiar la experiencia visual del usuario.')

OUT.parent.mkdir(parents=True, exist_ok=True)
doc.core_properties.title = 'Propuestas de código y rendimiento - Sparta'
doc.core_properties.author = 'Codex'
doc.save(OUT)
print(OUT)
