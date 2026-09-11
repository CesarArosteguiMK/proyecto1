from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER, TA_LEFT
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle, getSampleStyleSheet
from reportlab.lib.units import cm
from reportlab.pdfbase.pdfmetrics import stringWidth
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, PageBreak, KeepTogether
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfgen import canvas

OUT = 'output/pdf/guia_calidad_pruebas_sparta_ledger.pdf'
W, H = A4
NAVY = colors.HexColor('#102A43')
BLUE = colors.HexColor('#2176AE')
TEAL = colors.HexColor('#12B8A6')
MINT = colors.HexColor('#E9FAF7')
SKY = colors.HexColor('#EAF4FB')
INK = colors.HexColor('#243B53')
MUTED = colors.HexColor('#627D98')
LINE = colors.HexColor('#D9E2EC')
GOLD = colors.HexColor('#F6C85F')
WHITE = colors.white

styles = getSampleStyleSheet()
def S(name, **kw):
    base = styles['BodyText']
    defaults = dict(fontName='Helvetica', textColor=INK, leading=14, fontSize=9.2, spaceAfter=6)
    defaults.update(kw)
    return ParagraphStyle(name, parent=base, **defaults)

title = S('Title', fontName='Helvetica-Bold', fontSize=28, leading=33, textColor=NAVY, spaceAfter=10)
subtitle = S('Subtitle', fontName='Helvetica', fontSize=12, leading=17, textColor=MUTED, spaceAfter=14)
h1 = S('H1', fontName='Helvetica-Bold', fontSize=18, leading=22, textColor=NAVY, spaceBefore=3, spaceAfter=10)
h2 = S('H2', fontName='Helvetica-Bold', fontSize=11.5, leading=14, textColor=NAVY, spaceBefore=7, spaceAfter=5)
body = S('Body')
small = S('Small', fontSize=7.7, leading=10.2, textColor=MUTED)
cardtitle = S('CardTitle', fontName='Helvetica-Bold', fontSize=11, leading=13, textColor=NAVY, spaceAfter=4)
cardbody = S('CardBody', fontSize=8.3, leading=11.5, textColor=INK)
badge = S('Badge', fontName='Helvetica-Bold', fontSize=7.2, leading=9, textColor=WHITE, alignment=TA_CENTER)
center = S('Center', alignment=TA_CENTER)
white = S('White', textColor=WHITE, fontSize=9.2, leading=13)
white_big = S('WhiteBig', textColor=WHITE, fontName='Helvetica-Bold', fontSize=17, leading=20)

def P(text, style=body): return Paragraph(text, style)
def box(content, bg=WHITE, pad=11, border=LINE):
    return Table([[content]], colWidths=[17.4*cm], style=[('BACKGROUND',(0,0),(-1,-1),bg),('BOX',(0,0),(-1,-1),0.6,border),('LEFTPADDING',(0,0),(-1,-1),pad),('RIGHTPADDING',(0,0),(-1,-1),pad),('TOPPADDING',(0,0),(-1,-1),pad),('BOTTOMPADDING',(0,0),(-1,-1),pad)])
def two_cards(left, right):
    t = Table([[left,right]], colWidths=[8.52*cm,8.52*cm], hAlign='LEFT')
    t.setStyle(TableStyle([('VALIGN',(0,0),(-1,-1),'TOP'),('LEFTPADDING',(0,0),(-1,-1),0),('RIGHTPADDING',(0,0),(-1,-1),0),('TOPPADDING',(0,0),(-1,-1),0),('BOTTOMPADDING',(0,0),(-1,-1),0)]))
    return t
def mini_card(label, name, text, color):
    inner = [P(label, badge)]
    badge_t = Table([[P(label,badge)]], colWidths=[3.2*cm], style=[('BACKGROUND',(0,0),(-1,-1),color),('LEFTPADDING',(0,0),(-1,-1),4),('RIGHTPADDING',(0,0),(-1,-1),4),('TOPPADDING',(0,0),(-1,-1),2),('BOTTOMPADDING',(0,0),(-1,-1),2)])
    c = Table([[badge_t],[P(name,cardtitle)],[P(text,cardbody)]], colWidths=[8.2*cm], style=[('BACKGROUND',(0,0),(-1,-1),WHITE),('BOX',(0,0),(-1,-1),0.6,LINE),('LEFTPADDING',(0,0),(-1,-1),10),('RIGHTPADDING',(0,0),(-1,-1),10),('TOPPADDING',(0,0),(-1,-1),8),('BOTTOMPADDING',(0,0),(-1,-1),9),('VALIGN',(0,0),(-1,-1),'TOP')])
    return c

class NumberedCanvas(canvas.Canvas):
    def __init__(self,*args,**kwargs): canvas.Canvas.__init__(self,*args,**kwargs); self.pages=[]
    def showPage(self): self.pages.append(dict(self.__dict__)); self._startPage()
    def save(self):
        count=len(self.pages)
        for state in self.pages:
            self.__dict__.update(state)
            if self._pageNumber > 1:
                self.setStrokeColor(LINE); self.setLineWidth(.5); self.line(1.8*cm,1.45*cm,W-1.8*cm,1.45*cm)
                self.setFont('Helvetica',7.5); self.setFillColor(MUTED)
                self.drawString(1.8*cm,1.0*cm,'SPARTA LEDGER  |  Guia de calidad y pruebas')
                self.drawRightString(W-1.8*cm,1.0*cm,f'Pagina {self._pageNumber} de {count}')
            canvas.Canvas.showPage(self)
        canvas.Canvas.save(self)

story=[]
# Cover
story += [Spacer(1,1.9*cm), P('SPARTA LEDGER', S('Kicker',fontName='Helvetica-Bold',fontSize=9,textColor=TEAL,leading=11,spaceAfter=10)), P('Guia visual de<br/>calidad, pruebas y<br/>liberaciones confiables', title), P('Una ruta práctica para elevar un sistema PHP, HTML, CSS y JavaScript que ya opera en producción, sin arriesgar la operación.', subtitle)]
cover_note = Table([[P('<b>OBJETIVO</b><br/>Convertir cada cambio en evidencia: pruebas repetibles, revisión técnica, controles de seguridad y una liberación trazable.', white)]], colWidths=[17.4*cm], style=[('BACKGROUND',(0,0),(-1,-1),NAVY),('LEFTPADDING',(0,0),(-1,-1),14),('RIGHTPADDING',(0,0),(-1,-1),14),('TOPPADDING',(0,0),(-1,-1),12),('BOTTOMPADDING',(0,0),(-1,-1),12)])
story += [cover_note, Spacer(1,.65*cm)]
story += [P('EL PRINCIPIO CENTRAL', h2), P('Las pruebas se escriben y ejecutan fuera de producción. El código que ya está en producción se protege mediante pruebas de caracterización: primero se documenta con pruebas cómo se comporta; después se mejora con seguridad.', body)]
story += [Spacer(1,.35*cm)]
facts = Table([[P('<b>01</b><br/>Código protegido',cardbody),P('<b>02</b><br/>Datos aislados',cardbody),P('<b>03</b><br/>Cambios verificables',cardbody)]], colWidths=[5.8*cm]*3, style=[('BACKGROUND',(0,0),(-1,-1),SKY),('BOX',(0,0),(-1,-1),.4,LINE),('INNERGRID',(0,0),(-1,-1),.4,LINE),('LEFTPADDING',(0,0),(-1,-1),11),('RIGHTPADDING',(0,0),(-1,-1),11),('TOPPADDING',(0,0),(-1,-1),11),('BOTTOMPADDING',(0,0),(-1,-1),11)])
story += [facts, Spacer(1,2.4*cm), P('Informe de referencia interna | Agosto 2026', small)]
story.append(PageBreak())

# decision
story += [P('1. La decisión recomendada', h1), P('No se busca una herramienta única. Cada tipo de riesgo necesita una capa de prueba diferente. La combinación siguiente es proporcionada para un proyecto PHP con frontend clásico.', body)]
story += [two_cards(mini_card('BACKEND - PHP','PHPUnit','Pruebas unitarias e integración para servicios, reglas de negocio, cálculos, permisos y casos de error. Ya está declarado en el proyecto.',BLUE), mini_card('FRONTEND - JAVASCRIPT','Vitest','Pruebas rápidas de funciones JS, validaciones, estados y comportamiento del DOM. Requiere Node.js como dependencia de desarrollo.',TEAL)), Spacer(1,.27*cm)]
story += [two_cards(mini_card('EXPERIENCIA EN NAVEGADOR','Playwright','Pruebas de extremo a extremo: login, formularios, flujos de negocio, roles y navegadores reales. Requiere Node.js y descarga de navegadores de prueba.',NAVY), mini_card('EVIDENCIA Y REGLAS','GitHub Actions','Ejecuta las validaciones en cada Pull Request, conserva reportes y puede impedir un merge cuando falla una regla.',GOLD)), Spacer(1,.45*cm)]
story += [box([P('Qué significa cada nivel',h2),P('<b>Unidad:</b> una función o clase. <b>Integración:</b> componentes conectados, por ejemplo API + base de datos de prueba. <b>Extremo a extremo:</b> un usuario recorre la aplicación en navegador. Una pirámide sana tiene muchas unitarias, menos integraciones y pocos flujos completos críticos.',body)], MINT, 12, TEAL)]
story.append(PageBreak())

# install table
story += [P('2. Panorama de aplicaciones y preparación',h1), P('Las herramientas viven como dependencias de desarrollo del repositorio: no se instalan en el servidor productivo y no se entregan al usuario final.', body)]
data=[[P('Herramienta',cardtitle),P('Qué revisa',cardtitle),P('¿Se descarga?',cardtitle),P('Resultado',cardtitle)],
      [P('<b>PHPUnit</b>',cardbody),P('PHP: unidades, servicios e integración.',cardbody),P('Ya está vía Composer. Requiere PHP CLI disponible localmente.',cardbody),P('Resultado de pruebas y cobertura.',cardbody)],
      [P('<b>Vitest</b>',cardbody),P('JavaScript y DOM.',cardbody),P('Sí. Se agrega a package.json con npm.',cardbody),P('Pruebas rápidas de frontend.',cardbody)],
      [P('<b>Playwright</b>',cardbody),P('Flujos de usuario y navegador real.',cardbody),P('Sí. Paquete npm y binarios de navegador para pruebas.',cardbody),P('Reporte HTML, capturas, video y trazas al fallar.',cardbody)],
      [P('<b>PHPStan</b>',cardbody),P('Errores de tipos, referencias y contratos PHP.',cardbody),P('Sí, por Composer.',cardbody),P('Hallazgos estáticos sin ejecutar la app.',cardbody)],
      [P('<b>PHP-CS-Fixer + ESLint</b>',cardbody),P('Estilo, consistencia y patrones problemáticos.',cardbody),P('Sí, Composer / npm.',cardbody),P('Código uniforme y reglas automáticas.',cardbody)],
      [P('<b>GitHub Actions</b>',cardbody),P('Automatización, evidencia y reglas de merge.',cardbody),P('No localmente: se configura un archivo de flujo en GitHub.',cardbody),P('Checks, artefactos y trazabilidad por cambio.',cardbody)]]
t=Table(data,colWidths=[3.2*cm,4.35*cm,5.1*cm,4.75*cm],repeatRows=1)
t.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,0),NAVY),('TEXTCOLOR',(0,0),(-1,0),WHITE),('GRID',(0,0),(-1,-1),.4,LINE),('VALIGN',(0,0),(-1,-1),'TOP'),('BACKGROUND',(0,1),(-1,-1),WHITE),('ROWBACKGROUNDS',(0,1),(-1,-1),[WHITE,SKY]),('LEFTPADDING',(0,0),(-1,-1),7),('RIGHTPADDING',(0,0),(-1,-1),7),('TOPPADDING',(0,0),(-1,-1),7),('BOTTOMPADDING',(0,0),(-1,-1),7)]))
story += [t, Spacer(1,.38*cm), box([P('Nota de arranque del proyecto',h2),P('Actualmente existe PHPUnit y una configuración de pruebas. Antes de medir cobertura, debe confirmarse que la ruta configurada coincide con la carpeta real de pruebas y que PHP puede ejecutarse desde la terminal. Es una condición de preparación, no una prueba de calidad.',body)],SKY,11,BLUE)]
story.append(PageBreak())

# DB and interaction
story += [P('3. Cómo interactúan las piezas',h1), P('La base de datos de pruebas es un componente obligatorio de la calidad. Permite validar inserciones, permisos, consultas y transacciones sin tocar información real ni afectar la operación.',body)]
flow = [[P('<b>Desarrollador</b><br/>crea o modifica código',center),P('<b>Chequeos locales</b><br/>PHPUnit + Vitest + estilo',center),P('<b>Pull Request</b><br/>revisión humana',center),P('<b>GitHub Actions</b><br/>valida automáticamente',center)],
        [P('Cambio pequeño y entendible',small),P('Falla rápido antes de compartir',small),P('Discusión y aprobación',small),P('Evidencia y regla de no-merge',small)]]
ft=Table(flow,colWidths=[4.35*cm]*4, rowHeights=[1.7*cm,1.0*cm])
ft.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,0),MINT),('BACKGROUND',(0,1),(-1,1),WHITE),('GRID',(0,0),(-1,-1),.5,LINE),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),7),('RIGHTPADDING',(0,0),(-1,-1),7),('TOPPADDING',(0,0),(-1,-1),6),('BOTTOMPADDING',(0,0),(-1,-1),6)]))
story += [ft, Spacer(1,.45*cm)]
story += [two_cards(box([P('Base de datos de pruebas',h2),P('Una instancia separada con el mismo esquema de producción. Sus datos deben ser ficticios o anonimizados. Se recrea o restaura antes de cada suite de integración para que cada prueba sea independiente y repetible.',body),P('<b>Nunca:</b> credenciales productivas, pagos reales, correos reales o información personal sin anonimizar.',cardbody)],SKY,11,BLUE), box([P('Servidor de aplicación local / staging',h2),P('Playwright abre la aplicación en este entorno, simula al usuario y verifica el resultado visible. PHPUnit puede probar la lógica sin navegador; cuando se conecta a BD o API, usa únicamente las configuraciones de prueba.',body),P('<b>Staging:</b> la última validación integrada antes de liberar.',cardbody)],MINT,11,TEAL))]
story += [Spacer(1,.38*cm), box([P('Regla de aislamiento',h2),P('Las variables de entorno deben distinguir explícitamente desarrollo, pruebas, staging y producción. La suite debe abortar si detecta una base de datos cuyo nombre, host o credenciales correspondan a producción.',body)],WHITE,11,LINE)]
story.append(PageBreak())

# legacy plan
story += [P('4. Plan para un sistema que ya está en producción',h1), P('La estrategia evita una reescritura peligrosa. Se avanza por riesgo y se construye una red de seguridad antes de modificar comportamiento.',body)]
steps=[('01','Inventario','Identificar módulos críticos: finanzas, permisos, datos personales, procesos masivos e integraciones.'),('02','Caracterización','Agregar pruebas que describan el comportamiento actual. Si hay un error conocido, marcarlo como caso pendiente hasta acordar la corrección.'),('03','Ambiente de prueba','Preparar la base de datos aislada, configuración por entorno y datos repetibles.'),('04','Cobertura dirigida','Priorizar reglas de negocio y rutas de riesgo. No perseguir porcentaje sin relevancia.'),('05','Automatización','Ejecutar localmente al desarrollar y en GitHub Actions en cada Pull Request.'),('06','Despliegue controlado','Validar en staging, liberar y monitorear; si existe una alerta, convertirla en una prueba de regresión.')]
for n,name,desc in steps:
    row=Table([[P(n,S('Num',fontName='Helvetica-Bold',fontSize=14,textColor=WHITE,alignment=TA_CENTER,leading=17)),P(name,cardtitle),P(desc,cardbody)]],colWidths=[1.05*cm,3.4*cm,12.95*cm],style=[('BACKGROUND',(0,0),(0,0),BLUE if int(n)%2 else TEAL),('BACKGROUND',(1,0),(-1,0),WHITE),('BOX',(0,0),(-1,-1),.5,LINE),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),9),('RIGHTPADDING',(0,0),(-1,-1),9),('TOPPADDING',(0,0),(-1,-1),8),('BOTTOMPADDING',(0,0),(-1,-1),8)])
    story += [row,Spacer(1,.15*cm)]
story += [Spacer(1,.18*cm),box([P('Meta inicial sugerida',h2),P('Automatizar primero el 100% de los flujos de alto riesgo y las reglas de negocio críticas. Después usar cobertura de código como termómetro: una meta inicial de 80% en módulos críticos es razonable, siempre revisando la calidad de los casos, no solo el número.',body)],MINT,11,TEAL)]
story.append(PageBreak())

# quality gates
story += [P('5. Cuándo se revisan las buenas prácticas',h1), P('La calidad se revisa durante todo el ciclo. Así se evita dejar los problemas para una auditoría final.',body)]
rows=[[P('Momento',cardtitle),P('Control obligatorio',cardtitle),P('Evidencia',cardtitle)],
[P('Antes de programar',cardbody),P('Definir criterio de aceptación, riesgos, datos de prueba y casos esperados.',cardbody),P('Ticket o historia con casos de prueba.',cardbody)],
[P('Mientras se programa',cardbody),P('Pruebas locales, análisis estático, formato y revisión de secretos.',cardbody),P('Salida local sin errores.',cardbody)],
[P('Al abrir Pull Request',cardbody),P('Revisión por pares, PHPUnit, Vitest, Playwright y controles de seguridad.',cardbody),P('Checks de GitHub Actions.',cardbody)],
[P('Antes de desplegar',cardbody),P('Pruebas en staging, smoke test y aprobación de la liberación.',cardbody),P('Checklist de release.',cardbody)],
[P('Después de desplegar',cardbody),P('Monitoreo, errores, rendimiento y revisión de alertas.',cardbody),P('Logs, métricas e incidencias.',cardbody)]]
qt=Table(rows,colWidths=[3.5*cm,8.3*cm,4.6*cm],repeatRows=1)
qt.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,0),NAVY),('TEXTCOLOR',(0,0),(-1,0),WHITE),('ROWBACKGROUNDS',(0,1),(-1,-1),[WHITE,SKY]),('GRID',(0,0),(-1,-1),.4,LINE),('VALIGN',(0,0),(-1,-1),'TOP'),('LEFTPADDING',(0,0),(-1,-1),8),('RIGHTPADDING',(0,0),(-1,-1),8),('TOPPADDING',(0,0),(-1,-1),8),('BOTTOMPADDING',(0,0),(-1,-1),8)]))
story += [qt,Spacer(1,.45*cm), P('Gate de calidad propuesto para permitir merge',h2)]
gates=Table([[P('1. Pruebas<br/>aprobadas',center),P('2. Análisis estático<br/>sin errores nuevos',center),P('3. Estilo y seguridad<br/>sin bloqueos',center),P('4. Revisión humana<br/>aprobada',center)]],colWidths=[4.35*cm]*4,style=[('BACKGROUND',(0,0),(0,0),MINT),('GRID',(0,0),(-1,-1),.5,TEAL),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('TOPPADDING',(0,0),(-1,-1),12),('BOTTOMPADDING',(0,0),(-1,-1),12)])
story += [gates]
story.append(PageBreak())

# certificate
story += [P('6. Certificación interna simbólica',h1),P('No afirma que una aplicación sea perfecta ni sustituye una auditoría externa. Es un sello interno de liberación responsable, sustentado en evidencia objetiva y repetible.',body)]
cert=Table([[P('SELLO INTERNO DE LIBERACIÓN CONFIABLE',white_big)],[P('Esta versión aprobó las validaciones definidas: pruebas automatizadas, análisis de calidad, revisión de código, verificación en staging y evidencia almacenada.',white)],[P('Identificador sugerido: RELEASE-AAAA-MM-DD-<versión>  |  Commit: <SHA>  |  Responsable: <nombre>',S('CertSmall',fontSize=8,textColor=WHITE,leading=10))]],colWidths=[17.4*cm],style=[('BACKGROUND',(0,0),(-1,-1),NAVY),('BOX',(0,0),(-1,-1),1.2,GOLD),('LEFTPADDING',(0,0),(-1,-1),18),('RIGHTPADDING',(0,0),(-1,-1),18),('TOPPADDING',(0,0),(-1,-1),15),('BOTTOMPADDING',(0,0),(-1,-1),15),('LINEBELOW',(0,0),(-1,0),.6,GOLD),('LINEBELOW',(0,1),(-1,1),.4,colors.HexColor('#466B8D'))])
story += [cert,Spacer(1,.5*cm), P('Requisitos para otorgarlo',h2)]
reqs=[P('La suite automática pasó y sus reportes quedaron almacenados.',cardbody),P('No hay hallazgos bloqueantes de análisis estático, estilo, secretos o dependencias.',cardbody),P('Los flujos críticos se probaron en staging con la base de datos de pruebas.',cardbody),P('Un revisor aprobó el Pull Request y se registró la versión liberada.',cardbody)]
rt=Table([[P('A',badge),reqs[0]],[P('B',badge),reqs[1]],[P('C',badge),reqs[2]],[P('D',badge),reqs[3]]],colWidths=[.8*cm,16.6*cm],style=[('BACKGROUND',(0,0),(0,-1),TEAL),('BACKGROUND',(1,0),(1,-1),WHITE),('GRID',(0,0),(-1,-1),.45,LINE),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),8),('RIGHTPADDING',(0,0),(-1,-1),8),('TOPPADDING',(0,0),(-1,-1),8),('BOTTOMPADDING',(0,0),(-1,-1),8)])
story += [rt,Spacer(1,.45*cm),box([P('Evolución futura',h2),P('Cuando el negocio requiera una certificación externa, la evidencia anterior facilita una evaluación bajo ISO/IEC/IEEE 29119 para procesos de prueba y OWASP ASVS para verificación de seguridad. La certificación formal exige alcance, auditoría y una entidad competente; el sello interno no debe presentarse como equivalente.',body)],SKY,11,BLUE)]
story.append(PageBreak())

# next 30 days
story += [P('7. Ruta de implementación: primeros 30 días',h1), P('El objetivo no es instalar todo de golpe; es establecer una práctica sostenible y visible.',body)]
plan=[[P('Semana 1',cardtitle),P('Semana 2',cardtitle),P('Semana 3',cardtitle),P('Semana 4',cardtitle)],
[P('<b>Fundación</b><br/>Alinear PHPUnit, habilitar PHP CLI, preparar el ambiente y la base de datos de pruebas. Elegir tres flujos críticos.',cardbody),P('<b>Red de seguridad</b><br/>Escribir pruebas de caracterización y primeras unitarias. Añadir formato y análisis estático.',cardbody),P('<b>Frontend y flujo</b><br/>Agregar Vitest para JS y Playwright para los flujos críticos en navegador.',cardbody),P('<b>Gobierno</b><br/>Configurar GitHub Actions, Pull Requests obligatorios, artefactos y el sello interno.',cardbody)]]
pt=Table(plan,colWidths=[4.35*cm]*4,rowHeights=[1.0*cm,4.0*cm])
pt.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,0),NAVY),('TEXTCOLOR',(0,0),(-1,0),WHITE),('BACKGROUND',(0,1),(0,1),SKY),('BACKGROUND',(1,1),(1,1),MINT),('BACKGROUND',(2,1),(2,1),SKY),('BACKGROUND',(3,1),(3,1),MINT),('GRID',(0,0),(-1,-1),.5,LINE),('VALIGN',(0,0),(-1,-1),'TOP'),('LEFTPADDING',(0,0),(-1,-1),10),('RIGHTPADDING',(0,0),(-1,-1),10),('TOPPADDING',(0,0),(-1,-1),10),('BOTTOMPADDING',(0,0),(-1,-1),10)]))
story += [pt,Spacer(1,.5*cm),box([P('Criterio de éxito al día 30',h2),P('Un desarrollador puede ejecutar las pruebas localmente con un comando; todo Pull Request ejecuta el mismo conjunto de validaciones; los resultados quedan guardados; y ninguna modificación de alto riesgo llega a producción sin evidencia.',body)],MINT,12,TEAL),Spacer(1,.35*cm),P('Referencias técnicas recomendadas',h2),P('PHPUnit Documentation - docs.phpunit.de | Vitest Guide - vitest.dev | Playwright Documentation - playwright.dev | GitHub Actions Documentation - docs.github.com | OWASP ASVS - owasp.org | ISO/IEC/IEEE 29119 - ISO/IEC SC7.',small)]

doc=SimpleDocTemplate(OUT,pagesize=A4,rightMargin=1.8*cm,leftMargin=1.8*cm,topMargin=1.65*cm,bottomMargin=1.85*cm,title='Guia de calidad y pruebas - Sparta Ledger',author='Codex')
doc.build(story,canvasmaker=NumberedCanvas)
print(OUT)
