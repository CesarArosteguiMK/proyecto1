from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.enum.style import WD_STYLE_TYPE
from docx.enum.text import WD_BREAK

OUT = r"C:\xampp\htdocs\sparta_ledger\artifacts\Informe_transicion_administrativa_Connect_Messenger.docx"

NAVY = "0B2545"
BLUE = "2E74B5"
MID_BLUE = "1F4D78"
LIGHT_BLUE = "E8EEF5"
LIGHT_GRAY = "F2F4F7"
INK = RGBColor(31, 31, 31)
MUTED = RGBColor(92, 100, 112)


def set_cell_shading(cell, fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = tc_pr.find(qn('w:shd'))
    if shd is None:
        shd = OxmlElement('w:shd')
        tc_pr.append(shd)
    shd.set(qn('w:fill'), fill)


def set_cell_margins(cell, top=80, start=120, bottom=80, end=120):
    tc = cell._tc
    tc_pr = tc.get_or_add_tcPr()
    tc_mar = tc_pr.first_child_found_in('w:tcMar')
    if tc_mar is None:
        tc_mar = OxmlElement('w:tcMar')
        tc_pr.append(tc_mar)
    for side, value in [('top', top), ('start', start), ('bottom', bottom), ('end', end)]:
        node = tc_mar.find(qn(f'w:{side}'))
        if node is None:
            node = OxmlElement(f'w:{side}')
            tc_mar.append(node)
        node.set(qn('w:w'), str(value))
        node.set(qn('w:type'), 'dxa')


def set_table_geometry(table, widths):
    table.alignment = WD_TABLE_ALIGNMENT.LEFT
    table.autofit = False
    tbl = table._tbl
    tbl_pr = tbl.tblPr
    tbl_w = tbl_pr.first_child_found_in('w:tblW')
    if tbl_w is None:
        tbl_w = OxmlElement('w:tblW')
        tbl_pr.append(tbl_w)
    tbl_w.set(qn('w:w'), str(sum(widths)))
    tbl_w.set(qn('w:type'), 'dxa')
    tbl_ind = tbl_pr.first_child_found_in('w:tblInd')
    if tbl_ind is None:
        tbl_ind = OxmlElement('w:tblInd')
        tbl_pr.append(tbl_ind)
    tbl_ind.set(qn('w:w'), '120')
    tbl_ind.set(qn('w:type'), 'dxa')
    grid = tbl.tblGrid
    for grid_col, width in zip(grid.gridCol_lst, widths):
        grid_col.set(qn('w:w'), str(width))
    for row in table.rows:
        for cell, width in zip(row.cells, widths):
            tc_pr = cell._tc.get_or_add_tcPr()
            tc_w = tc_pr.find(qn('w:tcW'))
            if tc_w is None:
                tc_w = OxmlElement('w:tcW')
                tc_pr.append(tc_w)
            tc_w.set(qn('w:w'), str(width))
            tc_w.set(qn('w:type'), 'dxa')
            set_cell_margins(cell)
            cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER


def set_repeat_table_header(row):
    tr_pr = row._tr.get_or_add_trPr()
    tbl_header = OxmlElement('w:tblHeader')
    tbl_header.set(qn('w:val'), 'true')
    tr_pr.append(tbl_header)


def set_run_font(run, size=11, color=INK, bold=None, italic=None):
    run.font.name = 'Calibri'
    run._element.rPr.rFonts.set(qn('w:ascii'), 'Calibri')
    run._element.rPr.rFonts.set(qn('w:hAnsi'), 'Calibri')
    run.font.size = Pt(size)
    run.font.color.rgb = color
    if bold is not None:
        run.bold = bold
    if italic is not None:
        run.italic = italic


def add_para(doc, text='', style=None, before=0, after=6, line=1.10, color=INK, size=11, bold=False, align=None):
    p = doc.add_paragraph(style=style)
    pf = p.paragraph_format
    pf.space_before = Pt(before)
    pf.space_after = Pt(after)
    pf.line_spacing = line
    if align is not None:
        p.alignment = align
    r = p.add_run(text)
    set_run_font(r, size=size, color=color, bold=bold)
    return p


def add_bullet(doc, text):
    p = doc.add_paragraph(style='List Bullet')
    p.paragraph_format.space_after = Pt(4)
    p.paragraph_format.line_spacing = 1.167
    p.paragraph_format.left_indent = Inches(0.5)
    p.paragraph_format.first_line_indent = Inches(-0.25)
    set_run_font(p.add_run(text))
    return p


def add_number(doc, text):
    p = doc.add_paragraph(style='List Number')
    p.paragraph_format.space_after = Pt(6)
    p.paragraph_format.line_spacing = 1.167
    p.paragraph_format.left_indent = Inches(0.5)
    p.paragraph_format.first_line_indent = Inches(-0.25)
    set_run_font(p.add_run(text))
    return p


def add_heading(doc, text, level=1):
    p = doc.add_paragraph(style=f'Heading {level}')
    r = p.add_run(text)
    if level == 1:
        set_run_font(r, size=16, color=RGBColor.from_string(BLUE), bold=True)
        p.paragraph_format.space_before = Pt(16)
        p.paragraph_format.space_after = Pt(8)
    elif level == 2:
        set_run_font(r, size=13, color=RGBColor.from_string(BLUE), bold=True)
        p.paragraph_format.space_before = Pt(12)
        p.paragraph_format.space_after = Pt(6)
    else:
        set_run_font(r, size=12, color=RGBColor.from_string(MID_BLUE), bold=True)
        p.paragraph_format.space_before = Pt(8)
        p.paragraph_format.space_after = Pt(4)
    return p


def set_keep_with_next(paragraph):
    paragraph.paragraph_format.keep_with_next = True


doc = Document()
section = doc.sections[0]
section.top_margin = Inches(1)
section.bottom_margin = Inches(1)
section.left_margin = Inches(1)
section.right_margin = Inches(1)
section.header_distance = Inches(0.492)
section.footer_distance = Inches(0.492)

styles = doc.styles
normal = styles['Normal']
normal.font.name = 'Calibri'
normal._element.rPr.rFonts.set(qn('w:ascii'), 'Calibri')
normal._element.rPr.rFonts.set(qn('w:hAnsi'), 'Calibri')
normal.font.size = Pt(11)
normal.font.color.rgb = INK
normal.paragraph_format.space_after = Pt(6)
normal.paragraph_format.line_spacing = 1.10

for name in ['Heading 1', 'Heading 2', 'Heading 3']:
    style = styles[name]
    style.font.name = 'Calibri'
    style._element.rPr.rFonts.set(qn('w:ascii'), 'Calibri')
    style._element.rPr.rFonts.set(qn('w:hAnsi'), 'Calibri')

# Header and footer
header = section.header.paragraphs[0]
header.alignment = WD_ALIGN_PARAGRAPH.LEFT
hr = header.add_run('SPARTA | CONNECT MESSENGER')
set_run_font(hr, size=8.5, color=RGBColor.from_string(MUTED.hex if hasattr(MUTED, 'hex') else '5C6470'), bold=True)
header.paragraph_format.space_after = Pt(0)
footer = section.footer.paragraphs[0]
footer.alignment = WD_ALIGN_PARAGRAPH.RIGHT
fr = footer.add_run('Uso interno - Administración de integración Meta')
set_run_font(fr, size=8, color=MUTED)

# Masthead
meta = doc.add_paragraph()
meta.paragraph_format.space_before = Pt(6)
meta.paragraph_format.space_after = Pt(4)
r = meta.add_run('INFORME OPERATIVO')
set_run_font(r, size=9, color=RGBColor.from_string(BLUE), bold=True)

title = doc.add_paragraph()
title.paragraph_format.space_before = Pt(0)
title.paragraph_format.space_after = Pt(4)
tr = title.add_run('Transición administrativa de Connect Messenger')
set_run_font(tr, size=23, color=RGBColor.from_string(NAVY), bold=True)

subtitle = doc.add_paragraph()
subtitle.paragraph_format.space_after = Pt(14)
sr = subtitle.add_run('Guía de continuidad, sustitución de administradores y operación posterior a una conexión exitosa')
set_run_font(sr, size=12, color=MUTED)

meta_table = doc.add_table(rows=3, cols=2)
set_table_geometry(meta_table, [2700, 6660])
metadata = [
    ('Canal', 'Facebook Messenger - Página Maxikash'),
    ('App de Meta', 'Sparta Comunicación Omnicanal (ID 1433121645369113)'),
    ('Fecha', '17 de agosto de 2026'),
]
for row, (label, value) in zip(meta_table.rows, metadata):
    set_cell_shading(row.cells[0], LIGHT_GRAY)
    lp = row.cells[0].paragraphs[0]
    lp.paragraph_format.space_after = Pt(0)
    set_run_font(lp.add_run(label), size=10.5, color=RGBColor.from_string(NAVY), bold=True)
    vp = row.cells[1].paragraphs[0]
    vp.paragraph_format.space_after = Pt(0)
    set_run_font(vp.add_run(value), size=10.5)

add_heading(doc, '1. Propósito', 1)
add_para(doc, 'Este informe establece cómo mantener la continuidad administrativa de Connect Messenger después de vincular exitosamente la Página Maxikash con la aplicación de Meta. Define qué accesos deben mantenerse, cómo sustituir al administrador inicial y en qué casos los responsables humanos deben usar Meta Developers.')

callout = doc.add_table(rows=1, cols=1)
set_table_geometry(callout, [9360])
set_cell_shading(callout.cell(0, 0), LIGHT_BLUE)
cp = callout.cell(0, 0).paragraphs[0]
cp.paragraph_format.space_after = Pt(0)
set_run_font(cp.add_run('Principio de continuidad. '), size=10.5, color=RGBColor.from_string(NAVY), bold=True)
set_run_font(cp.add_run('La operación diaria depende del webhook, el token de Página y el Usuario del sistema; no depende de que una persona permanezca conectada en Meta Developers.'), size=10.5, color=RGBColor.from_string(NAVY))

add_heading(doc, '2. Modelo de responsabilidades', 1)
roles = doc.add_table(rows=1, cols=3)
set_table_geometry(roles, [2300, 3000, 4060])
headers = ['Elemento', 'Responsabilidad', 'Debe conservarse']
for cell, text in zip(roles.rows[0].cells, headers):
    set_cell_shading(cell, LIGHT_GRAY)
    p = cell.paragraphs[0]; p.paragraph_format.space_after = Pt(0)
    set_run_font(p.add_run(text), size=10, color=RGBColor.from_string(NAVY), bold=True)
set_repeat_table_header(roles.rows[0])
role_rows = [
    ('Sparta Integraciones', 'Usuario del sistema que representa a la automatización y mantiene activos técnicos.', 'Sí. Debe conservar acceso total a la Página Maxikash y a la app.'),
    ('Administradores humanos', 'Gobierno de Meta, recuperación, cambios de configuración y revisión de permisos.', 'Sí. Mantener al menos dos personas activas.'),
    ('Token de Página', 'Autorización utilizada por Sparta para acciones de Messenger.', 'Sí. Guardar solo en el archivo seguro; rotar ante incidente o sustitución.'),
    ('Webhook', 'Recepción de eventos de Messenger en Sparta.', 'Sí. Mantener URL HTTPS, firma HMAC y suscripción messages.'),
]
for cells_data in role_rows:
    cells = roles.add_row().cells
    for cell, text in zip(cells, cells_data):
        p = cell.paragraphs[0]; p.paragraph_format.space_after = Pt(0)
        set_run_font(p.add_run(text), size=9.6)

add_heading(doc, '3. Accesos mínimos posteriores a la conexión', 1)
add_bullet(doc, 'Sparta Integraciones debe conservar acceso total a la Página Maxikash y a la app Sparta Comunicación Omnicanal.')
add_bullet(doc, 'Dos administradores humanos deben contar con acceso de Facebook y control total sobre la Página, además de ser miembros del portafolio comercial Maxikash.')
add_bullet(doc, 'Los mismos administradores deben tener rol Administrador o Desarrollador en la app de Meta.')
add_bullet(doc, 'El token de Página y los secretos deben permanecer fuera del repositorio, en C:\\xampp\\secure\\sparta_ledger.env.')

add_heading(doc, '4. Procedimiento para sustituir al administrador inicial', 1)
add_para(doc, 'Antes de retirar el acceso del administrador inicial, complete la siguiente transferencia. El orden evita que la integración quede sin un responsable humano capaz de recuperarla.')
steps = [
    'Designar al menos dos administradores humanos de respaldo, utilizando cuentas personales identificables y bajo control corporativo.',
    'Agregar a cada respaldo al portafolio comercial Maxikash, si aún no pertenece a él.',
    'Asignar a cada respaldo la Página Maxikash con Acceso de Facebook y Control total.',
    'Agregar a cada respaldo como Administrador o Desarrollador en la app Sparta Comunicación Omnicanal y confirmar que acepte su invitación.',
    'Validar que un respaldo pueda abrir Meta Developers, ver la app, consultar la configuración de Messenger y ver la Página Maxikash.',
    'Desde Sparta, ejecutar una prueba de recepción y una respuesta de Messenger con el token vigente.',
    'Registrar internamente quiénes son los responsables, la ubicación del archivo seguro y el procedimiento de rotación de token.',
    'Solo después de validar los puntos anteriores, retirar al administrador inicial de la Página, del portafolio comercial y de los roles de la app, según corresponda.',
]
for step in steps:
    add_number(doc, step)

add_heading(doc, '5. Acciones que sí requieren Meta Developers', 1)
add_para(doc, 'Los responsables humanos no necesitan entrar a Meta Developers para atender mensajes en Sparta. Deben usarlo únicamente cuando exista una tarea de administración o recuperación.')
actions = doc.add_table(rows=1, cols=2)
set_table_geometry(actions, [4050, 5310])
for cell, text in zip(actions.rows[0].cells, ['Tarea', '¿Requiere Meta Developers?']):
    set_cell_shading(cell, LIGHT_GRAY)
    p = cell.paragraphs[0]; p.paragraph_format.space_after = Pt(0)
    set_run_font(p.add_run(text), size=10, color=RGBColor.from_string(NAVY), bold=True)
set_repeat_table_header(actions.rows[0])
actions_rows = [
    ('Leer y responder conversaciones desde Sparta', 'No. Se realiza en la bandeja Connect Messenger.'),
    ('Cambiar URL o token de verificación del webhook', 'Sí. Un administrador debe actualizar la configuración de Messenger/Webhooks.'),
    ('Generar, revocar o sustituir el token de Página', 'Sí. Debe hacerlo una persona con control total de Página y rol en la app.'),
    ('Conectar o reconectar la Página Maxikash', 'Sí. Requiere la cuenta humana con control total de Página.'),
    ('Solicitar o atender la revisión de pages_messaging', 'Sí. Debe realizarlo un administrador de la app con la evidencia solicitada por Meta.'),
    ('Responder a una alerta de seguridad o una revocación de Meta', 'Sí. Revisar app, Página, token, permisos y registros de Sparta.'),
]
for pair in actions_rows:
    cells = actions.add_row().cells
    for cell, text in zip(cells, pair):
        p = cell.paragraphs[0]; p.paragraph_format.space_after = Pt(0)
        set_run_font(p.add_run(text), size=9.7)

add_heading(doc, '6. Operación normal y medidas de seguridad', 1)
add_bullet(doc, 'Para el uso diario, el personal opera exclusivamente desde Sparta; no se requiere acceso a Meta Developers para leer o responder mensajes.')
add_bullet(doc, 'No compartir tokens, secretos ni valores del archivo seguro por chat, correo o repositorios.')
add_bullet(doc, 'Mantener la suscripción messages activa y verificar periódicamente que el webhook responda correctamente.')
add_bullet(doc, 'Rotar el token de Página y actualizar el archivo seguro si un administrador pierde acceso, se detecta exposición de credenciales o Meta solicita una nueva autorización.')
add_bullet(doc, 'Conservar evidencias internas de los responsables autorizados, fecha de última prueba y procedimiento de recuperación.')

add_heading(doc, '7. Criterios para retirar al administrador inicial', 1)
criteria = [
    'Existen al menos dos administradores humanos alternos con control total de Página y rol de app.',
    'Al menos uno de ellos confirmó acceso a Meta Business Settings y Meta Developers.',
    'La Página Maxikash permanece conectada a Messenger y la suscripción messages está activa.',
    'Sparta recibe y permite responder un mensaje de prueba sin intervención del administrador inicial.',
    'El token de Página está resguardado y la ubicación del archivo seguro es conocida por los responsables autorizados.',
]
for criterion in criteria:
    add_bullet(doc, criterion)

add_heading(doc, '8. Conclusión', 1)
add_para(doc, 'La continuidad de Connect Messenger descansa en una combinación de automatización técnica y gobierno humano. Sparta Integraciones debe conservar los activos técnicos, mientras que al menos dos administradores humanos deben conservar control de Página y de la app. La transferencia solo debe completarse después de probar recepción y respuesta desde Sparta con los nuevos responsables habilitados.')

doc.core_properties.title = 'Informe de transición administrativa de Connect Messenger'
doc.core_properties.subject = 'Continuidad operativa y sustitución de administradores de Meta'
doc.core_properties.author = 'Sparta'
doc.core_properties.keywords = 'Messenger, Meta, administración, continuidad, Sparta'
doc.save(OUT)
print(OUT)
