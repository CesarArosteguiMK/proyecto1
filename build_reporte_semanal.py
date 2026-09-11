from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.enum.section import WD_SECTION
from docx.enum.style import WD_STYLE_TYPE
from pathlib import Path

OUT = Path(r"C:\xampp\htdocs\sparta_ledger\Reporte_General_Actividades_Semanales_Agosto_2026.docx")

NAVY = "17365D"
BLUE = "2E74B5"
PALE = "EAF2F8"
LIGHT = "F4F7FA"
GRAY = "666666"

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
    for m, v in [('top', top), ('start', start), ('bottom', bottom), ('end', end)]:
        node = tcMar.find(qn(f'w:{m}'))
        if node is None:
            node = OxmlElement(f'w:{m}')
            tcMar.append(node)
        node.set(qn('w:w'), str(v))
        node.set(qn('w:type'), 'dxa')

def set_cell_width(cell, width):
    tcPr = cell._tc.get_or_add_tcPr()
    tcW = tcPr.find(qn('w:tcW'))
    if tcW is None:
        tcW = OxmlElement('w:tcW')
        tcPr.append(tcW)
    tcW.set(qn('w:w'), str(width))
    tcW.set(qn('w:type'), 'dxa')

def set_table_fixed(table, widths):
    table.autofit = False
    tblPr = table._tbl.tblPr
    tblLayout = tblPr.first_child_found_in('w:tblLayout')
    if tblLayout is None:
        tblLayout = OxmlElement('w:tblLayout')
        tblPr.append(tblLayout)
    tblLayout.set(qn('w:type'), 'fixed')
    for row in table.rows:
        for idx, cell in enumerate(row.cells):
            set_cell_width(cell, widths[idx])
            set_cell_margins(cell)
            cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER

def mark_header_row(row):
    trPr = row._tr.get_or_add_trPr()
    tblHeader = OxmlElement('w:tblHeader')
    tblHeader.set(qn('w:val'), 'true')
    trPr.append(tblHeader)

def set_font(run, size=11, bold=None, color="000000", italic=None):
    run.font.name = 'Aptos'
    run._element.rPr.rFonts.set(qn('w:ascii'), 'Aptos')
    run._element.rPr.rFonts.set(qn('w:hAnsi'), 'Aptos')
    run.font.size = Pt(size)
    run.font.color.rgb = RGBColor.from_string(color)
    if bold is not None: run.bold = bold
    if italic is not None: run.italic = italic

def add_para(doc, text='', style=None, before=0, after=6, size=11, bold=None, color='000000', italic=None, align=None):
    p = doc.add_paragraph(style=style)
    p.paragraph_format.space_before = Pt(before)
    p.paragraph_format.space_after = Pt(after)
    p.paragraph_format.line_spacing = 1.15
    if align is not None: p.alignment = align
    r = p.add_run(text)
    set_font(r, size, bold, color, italic)
    return p

def add_bullets(doc, items):
    for text in items:
        p = doc.add_paragraph(style='List Bullet')
        p.paragraph_format.space_after = Pt(3)
        p.paragraph_format.line_spacing = 1.12
        r = p.add_run(text)
        set_font(r, 10.5)

def header_footer(section):
    header = section.header.paragraphs[0]
    header.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    header.paragraph_format.space_after = Pt(4)
    r = header.add_run('REPORTE GENERAL DE ACTIVIDADES')
    set_font(r, 8.5, True, NAVY)
    footer = section.footer.paragraphs[0]
    footer.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = footer.add_run('Uso interno | Consolidado de documentación de trabajo')
    set_font(r, 8, False, GRAY)

doc = Document()
section = doc.sections[0]
section.top_margin = Inches(0.8)
section.bottom_margin = Inches(0.75)
section.left_margin = Inches(0.9)
section.right_margin = Inches(0.9)
section.header_distance = Inches(0.35)
section.footer_distance = Inches(0.35)
header_footer(section)

styles = doc.styles
normal = styles['Normal']
normal.font.name = 'Aptos'
normal._element.rPr.rFonts.set(qn('w:ascii'), 'Aptos')
normal._element.rPr.rFonts.set(qn('w:hAnsi'), 'Aptos')
normal.font.size = Pt(11)
normal.paragraph_format.space_after = Pt(6)
normal.paragraph_format.line_spacing = 1.15
for name, size, color, before, after in [('Heading 1', 16, NAVY, 16, 7), ('Heading 2', 12.5, BLUE, 10, 5)]:
    st = styles[name]
    st.font.name = 'Aptos Display'
    st._element.rPr.rFonts.set(qn('w:ascii'), 'Aptos Display')
    st._element.rPr.rFonts.set(qn('w:hAnsi'), 'Aptos Display')
    st.font.size = Pt(size)
    st.font.color.rgb = RGBColor.from_string(color)
    st.font.bold = True
    st.paragraph_format.space_before = Pt(before)
    st.paragraph_format.space_after = Pt(after)

# Opening block
add_para(doc, 'REPORTE GENERAL DE ACTIVIDADES', before=26, after=4, size=23, bold=True, color=NAVY)
add_para(doc, 'Consolidado semanal de avances documentados', after=18, size=13, color=GRAY)

meta = doc.add_table(rows=3, cols=2)
meta.alignment = WD_TABLE_ALIGNMENT.LEFT
set_table_fixed(meta, [2000, 7360])
for row, (label, value) in zip(meta.rows, [
    ('Periodo revisado', 'Del 6 al 21 de agosto de 2026'),
    ('Cobertura', 'Capital Humano, Reclutamiento, Inducción, Biblioteca Virtual, auditoría e integraciones'),
    ('Criterio', 'Síntesis ejecutiva elaborada a partir de bitácoras, guías, informes y fechas de archivos'),
]):
    for cell in row.cells: set_cell_shading(cell, LIGHT)
    p = row.cells[0].paragraphs[0]; r = p.add_run(label); set_font(r, 9.5, True, NAVY)
    p = row.cells[1].paragraphs[0]; r = p.add_run(value); set_font(r, 9.5)
mark_header_row(meta.rows[0])

add_para(doc, 'Resumen ejecutivo', style='Heading 1')
add_para(doc, 'Durante el periodo se concentraron actividades de análisis, desarrollo, integración, validación y documentación de módulos operativos. El trabajo evidencia una evolución progresiva de capacidades para Capital Humano y Reclutamiento, acompañada de mejoras de experiencia de usuario, controles técnicos, preparación de datos y mecanismos de trazabilidad.')
add_para(doc, 'La clasificación por semana se construyó con las fechas explícitas contenidas en los documentos y, cuando éstas no estaban disponibles, con la fecha de creación o modificación del archivo. Por ello, el reporte presenta un panorama de gestión y no pretende sustituir las bitácoras técnicas originales.', after=10, size=10, italic=True, color=GRAY)

add_para(doc, 'Panorama de actividades por frente', style='Heading 1')
summary = doc.add_table(rows=1, cols=2)
summary.alignment = WD_TABLE_ALIGNMENT.LEFT
set_table_fixed(summary, [2650, 6710])
for idx, text in enumerate(['Frente de trabajo', 'Actividades observadas']):
    set_cell_shading(summary.rows[0].cells[idx], NAVY)
    r = summary.rows[0].cells[idx].paragraphs[0].add_run(text); set_font(r, 9.5, True, 'FFFFFF')
mark_header_row(summary.rows[0])
for a, b in [
    ('Capital Humano', 'Optimización de expedientes y gestión de personal; controles de permisos, rendimiento, paginación, filtros y reportes.'),
    ('Reclutamiento', 'Definición funcional, diseño de datos e interfaz, operación de vacantes, canales de difusión, mensajería y validaciones integrales.'),
    ('Inducción y Biblioteca Virtual', 'Consolidación de contenidos, estructura de datos, componentes reutilizables, permisos, catálogos y verificación de operación.'),
    ('Calidad, auditoría e integraciones', 'Revisión de carga y trazabilidad, manejo de conflictos, conectividad con servicios externos y documentación de pruebas.'),
]:
    row = summary.add_row()
    set_cell_shading(row.cells[0], PALE)
    r = row.cells[0].paragraphs[0].add_run(a); set_font(r, 9.5, True, NAVY)
    r = row.cells[1].paragraphs[0].add_run(b); set_font(r, 9.5)

weeks = [
    ('Semana 1 | 6 al 9 de agosto',
     'Planeación, diagnóstico y preparación de bases técnicas',
     [
         'Se establecieron líneas base e inventarios técnicos para el frente de Capital Humano, incluyendo revisión de dependencias, rendimiento y seguridad documental.',
         'Se definieron actividades iniciales de gestión de personal, notificaciones documentales y controles de datos sensibles.',
         'Se elaboraron cronogramas y materiales de alcance para el gestor de Reclutamiento, así como insumos de diseño funcional.',
         'Se prepararon entornos locales, respaldos y recursos de apoyo para continuar la implementación y las pruebas.'
     ],
     'Resultado: se consolidó un punto de partida documentado para orientar el desarrollo, las validaciones y la priorización de mejoras.'),
    ('Semana 2 | 10 al 16 de agosto',
     'Implementación funcional, experiencia de usuario y validación operativa',
     [
         'Se avanzó en el módulo de Reclutamiento: alcance, reglas operativas, estructura de datos, roles, métricas y comportamiento responsivo.',
         'Se habilitaron y ajustaron flujos de vacantes, prospectos, comunicación por canales, publicación de contenidos y manejo de incidencias de envío.',
         'Se desarrollaron mejoras de paginación, filtros y visualización para Gestión de Personal y Expedientes de Recursos Humanos.',
         'Se documentaron avances del módulo de Inducción y de la Biblioteca Virtual, incluyendo verificación de estructura productiva y componentes reutilizables.'
     ],
     'Resultado: se ampliaron las capacidades operativas de los módulos y se dejó evidencia de pruebas, ajustes de interfaz y criterios de operación.'),
    ('Semana 3 | 17 al 21 de agosto',
     'Consolidación, auditoría, trazabilidad y preparación de continuidad',
     [
         'Se integraron reportes consolidados, guías técnicas y guías operativas para facilitar la continuidad de los frentes de Reclutamiento y Capital Humano.',
         'Se atendieron actividades de auditoría interna, optimización de carga, revisión de trazabilidad y documentación de cambios controlados.',
         'Se actualizaron catálogos, permisos, validaciones técnicas, componentes de interfaz y mecanismos de acceso para Biblioteca Virtual.',
         'Se documentaron ajustes relacionados con estado semanal de vacantes, módulos afectados, reportes y resolución de conflictos de versiones.',
         'Se revisaron integraciones de mensajería y publicación segura de servicios, complementando la evidencia de pruebas y operación.'
     ],
     'Resultado: se fortaleció la trazabilidad de los avances, la disponibilidad de documentación de entrega y la preparación para validación o despliegue controlado.')
]

for title, subtitle, bullets, outcome in weeks:
    add_para(doc, title, style='Heading 1')
    add_para(doc, subtitle, after=7, size=11.5, bold=True, color=BLUE)
    add_bullets(doc, bullets)
    p = add_para(doc, '', before=4, after=7)
    r = p.add_run('Resultado semanal: '); set_font(r, 10.5, True, NAVY)
    r = p.add_run(outcome); set_font(r, 10.5)

add_para(doc, 'Conclusión y siguiente enfoque', style='Heading 1')
add_para(doc, 'El periodo muestra un avance integral: se combinaron actividades de construcción de módulos, fortalecimiento de la operación, control técnico y generación de documentación de apoyo. Como siguiente enfoque semanal se recomienda mantener la validación funcional por módulo, registrar incidencias y decisiones relevantes, y conservar la actualización de guías de operación y entrega conforme se realicen cambios.')

add_para(doc, 'Nota metodológica', style='Heading 2')
add_para(doc, 'Las fechas se organizaron con base en marcas explícitas de los documentos y metadatos disponibles de los archivos revisados. La relación de actividades es general y omite configuraciones, credenciales, estructuras internas y otros detalles técnicos que no son necesarios para un reporte de seguimiento semanal.', size=9.5, color=GRAY)

doc.core_properties.title = 'Reporte General de Actividades Semanales - Agosto 2026'
doc.core_properties.subject = 'Consolidado de avances documentados'
doc.core_properties.author = 'Sparta Ledger'
doc.save(OUT)
print(OUT)
