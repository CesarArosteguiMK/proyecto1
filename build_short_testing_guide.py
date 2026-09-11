from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle, getSampleStyleSheet
from reportlab.lib.units import cm
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, PageBreak
from reportlab.pdfgen import canvas

OUT = 'output/pdf/guia_herramientas_pruebas_y_calidad.pdf'
W, H = A4
NAVY=colors.HexColor('#102A43'); BLUE=colors.HexColor('#2176AE'); TEAL=colors.HexColor('#12B8A6')
SKY=colors.HexColor('#EAF4FB'); MINT=colors.HexColor('#E9FAF7'); INK=colors.HexColor('#243B53'); MUTED=colors.HexColor('#627D98'); LINE=colors.HexColor('#D9E2EC'); GOLD=colors.HexColor('#F6C85F'); WHITE=colors.white
base=getSampleStyleSheet()['BodyText']
def st(name, **kw):
    d=dict(fontName='Helvetica',fontSize=9.2,leading=13,textColor=INK,spaceAfter=6); d.update(kw); return ParagraphStyle(name,parent=base,**d)
TITLE=st('title',fontName='Helvetica-Bold',fontSize=27,leading=32,textColor=NAVY,spaceAfter=11)
SUB=st('sub',fontSize=12,leading=17,textColor=MUTED,spaceAfter=15)
H1=st('h1',fontName='Helvetica-Bold',fontSize=18,leading=22,textColor=NAVY,spaceAfter=10)
H2=st('h2',fontName='Helvetica-Bold',fontSize=11.5,leading=14,textColor=NAVY,spaceAfter=5)
BODY=st('body'); SMALL=st('small',fontSize=7.6,leading=10,textColor=MUTED); CARD=st('card',fontSize=8.25,leading=11.2); CT=st('ct',fontName='Helvetica-Bold',fontSize=11,leading=13,textColor=NAVY,spaceAfter=4); CENTER=st('center',alignment=TA_CENTER,fontSize=8.4,leading=11.5); WHITEP=st('wp',textColor=WHITE); WHITEH=st('wh',textColor=WHITE,fontName='Helvetica-Bold',fontSize=17,leading=20)
def P(x,s=BODY): return Paragraph(x,s)
def card(label,name,text,color):
    lab=Table([[P(label,st('b'+label,fontName='Helvetica-Bold',fontSize=7.2,leading=9,textColor=WHITE,alignment=TA_CENTER))]],colWidths=[3.2*cm],style=[('BACKGROUND',(0,0),(-1,-1),color),('TOPPADDING',(0,0),(-1,-1),2),('BOTTOMPADDING',(0,0),(-1,-1),2)])
    return Table([[lab],[P(name,CT)],[P(text,CARD)]],colWidths=[8.2*cm],style=[('BACKGROUND',(0,0),(-1,-1),WHITE),('BOX',(0,0),(-1,-1),.6,LINE),('LEFTPADDING',(0,0),(-1,-1),10),('RIGHTPADDING',(0,0),(-1,-1),10),('TOPPADDING',(0,0),(-1,-1),8),('BOTTOMPADDING',(0,0),(-1,-1),9)])
def pair(a,b): return Table([[a,b]],colWidths=[8.52*cm,8.52*cm],style=[('VALIGN',(0,0),(-1,-1),'TOP'),('LEFTPADDING',(0,0),(-1,-1),0),('RIGHTPADDING',(0,0),(-1,-1),0),('TOPPADDING',(0,0),(-1,-1),0),('BOTTOMPADDING',(0,0),(-1,-1),0)])
def note(head,text,bg=MINT,edge=TEAL): return Table([[P(head,H2)],[P(text,BODY)]],colWidths=[17.4*cm],style=[('BACKGROUND',(0,0),(-1,-1),bg),('BOX',(0,0),(-1,-1),.6,edge),('LEFTPADDING',(0,0),(-1,-1),12),('RIGHTPADDING',(0,0),(-1,-1),12),('TOPPADDING',(0,0),(-1,-1),10),('BOTTOMPADDING',(0,0),(-1,-1),10)])
class C(canvas.Canvas):
 def __init__(self,*a,**k): canvas.Canvas.__init__(self,*a,**k); self.states=[]
 def showPage(self): self.states.append(dict(self.__dict__)); self._startPage()
 def save(self):
  n=len(self.states)
  for state in self.states:
   self.__dict__.update(state)
   if self._pageNumber>1:
    self.setStrokeColor(LINE); self.line(1.8*cm,1.45*cm,W-1.8*cm,1.45*cm); self.setFont('Helvetica',7.5); self.setFillColor(MUTED); self.drawString(1.8*cm,1.0*cm,'GUIA DE PRUEBAS Y CALIDAD'); self.drawRightString(W-1.8*cm,1.0*cm,f'Pagina {self._pageNumber} de {n}')
   canvas.Canvas.showPage(self)
  canvas.Canvas.save(self)

s=[]
s += [Spacer(1,1.9*cm),P('GUÍA PRÁCTICA',st('k',fontName='Helvetica-Bold',fontSize=9,textColor=TEAL,leading=11,spaceAfter=10)),P('Pruebas, calidad y<br/>liberaciones confiables',TITLE),P('Herramientas recomendadas para proyectos PHP con HTML, CSS y JavaScript.',SUB)]
cover=Table([[P('<b>PROPÓSITO</b><br/>Construir evidencia de que cada cambio fue probado, revisado y validado antes de llegar a producción.',WHITEP)]],colWidths=[17.4*cm],style=[('BACKGROUND',(0,0),(-1,-1),NAVY),('LEFTPADDING',(0,0),(-1,-1),15),('RIGHTPADDING',(0,0),(-1,-1),15),('TOPPADDING',(0,0),(-1,-1),13),('BOTTOMPADDING',(0,0),(-1,-1),13)])
s += [cover,Spacer(1,.7*cm),P('La idea esencial',H2),P('No existe una herramienta que garantice código perfecto. Una práctica madura combina pruebas automatizadas, revisión técnica, análisis de código, datos de prueba aislados y una regla de no liberar cuando faltan evidencias.',BODY),Spacer(1,2.7*cm),P('Documento de referencia interna | Agosto 2026',SMALL),PageBreak()]

s += [P('1. Herramientas recomendadas',H1),P('Cada una cubre un tipo de riesgo. Se complementan, no se reemplazan.',BODY)]
s += [pair(card('PRUEBAS PHP','PHPUnit','Prueba funciones, clases, reglas de negocio, cálculos, permisos y errores del backend PHP. Se instala como dependencia de desarrollo con Composer.',BLUE),card('PRUEBAS JAVASCRIPT','Vitest','Prueba funciones JavaScript, validaciones y comportamiento del DOM. Se instala con npm como dependencia de desarrollo.',TEAL)),Spacer(1,.25*cm)]
s += [pair(card('FLUJOS REALES','Playwright','Abre la aplicación en un navegador de prueba y recorre acciones como login, formularios y permisos. Se instala con npm; descarga navegadores de prueba.',NAVY),card('EJECUCIÓN Y EVIDENCIA','GitHub Actions','Ejecuta el mismo conjunto de validaciones cuando se abre un Pull Request. No requiere instalación local: se configura en el repositorio de GitHub.',GOLD)),Spacer(1,.42*cm)]
s += [note('Para buenas prácticas: PHPStan, PHP-CS-Fixer y ESLint','PHPStan encuentra errores de tipos y contratos en PHP. PHP-CS-Fixer y ESLint verifican reglas de estilo y patrones de riesgo. Son complementos recomendados: analizan el código antes de que llegue a pruebas o revisión.',SKY,BLUE),PageBreak()]

s += [P('2. Cómo se usan e interactúan',H1),P('El flujo ideal es el mismo para todos los cambios, pequeños o grandes.',BODY)]
flow=Table([[P('<b>1. Desarrollo</b><br/>Se escribe el cambio y su prueba.',CENTER),P('<b>2. Local</b><br/>PHPUnit, Vitest y estilo.',CENTER),P('<b>3. Pull Request</b><br/>Revisión de otra persona.',CENTER),P('<b>4. Automático</b><br/>GitHub Actions repite todo.',CENTER)],[P('Código + casos esperados',SMALL),P('Falla rápido y barato',SMALL),P('Valida intención y diseño',SMALL),P('Guarda resultados y bloquea merge',SMALL)]],colWidths=[4.35*cm]*4,rowHeights=[1.65*cm,1*cm],style=[('BACKGROUND',(0,0),(-1,0),MINT),('BACKGROUND',(0,1),(-1,1),WHITE),('GRID',(0,0),(-1,-1),.5,LINE),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),7),('RIGHTPADDING',(0,0),(-1,-1),7),('TOPPADDING',(0,0),(-1,-1),7),('BOTTOMPADDING',(0,0),(-1,-1),7)])
s += [flow,Spacer(1,.48*cm),P('Base de datos de pruebas',H2),P('Las pruebas que validan persistencia, consultas, transacciones, permisos o integraciones necesitan una base de datos de pruebas separada. Debe tener el mismo esquema que producción, pero con datos ficticios o anonimizados. Así las pruebas pueden crear, modificar y borrar registros sin afectar la operación ni exponer información real.',BODY)]
db=Table([[P('<b>Base de datos de pruebas</b><br/>Entorno aislado y reiniciable.',CENTER),P('<b>Aplicación local o staging</b><br/>Usa exclusivamente esas credenciales.',CENTER),P('<b>Suites automatizadas</b><br/>Preparan datos, ejecutan y limpian.',CENTER)]],colWidths=[5.8*cm]*3,style=[('BACKGROUND',(0,0),(-1,-1),SKY),('GRID',(0,0),(-1,-1),.5,BLUE),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('TOPPADDING',(0,0),(-1,-1),13),('BOTTOMPADDING',(0,0),(-1,-1),13),('LEFTPADDING',(0,0),(-1,-1),8),('RIGHTPADDING',(0,0),(-1,-1),8)])
s += [db,Spacer(1,.36*cm),note('Regla de seguridad','Las variables de entorno de prueba deben ser distintas y la suite debe negarse a ejecutarse si identifica host, nombre de base o credenciales de producción.',MINT,TEAL),PageBreak()]

s += [P('3. Pasos para elevar la calidad',H1),P('Aplicable también a código que ya está en producción: primero se protege el comportamiento actual con pruebas y después se mejora.',BODY)]
steps=[('01','Definir prioridades','Seleccionar primero flujos críticos: dinero, permisos, información sensible, procesos masivos e integraciones.'),('02','Preparar entorno','Tener aplicación local o staging y una base de datos de pruebas aislada y repetible.'),('03','Crear pruebas','PHPUnit para backend, Vitest para JavaScript y Playwright para los recorridos críticos de usuario.'),('04','Aplicar buenas prácticas','Ejecutar PHPStan, PHP-CS-Fixer y ESLint durante el desarrollo y exigir revisión de Pull Request.'),('05','Automatizar','Configurar GitHub Actions para correr todo en cada Pull Request y conservar reportes, capturas y cobertura.'),('06','Liberar con control','Probar en staging, aprobar la liberación, desplegar y monitorear. Cada incidente debe convertirse en una nueva prueba de regresión.')]
for n,head,txt in steps:
    row=Table([[P(n,st('n'+n,fontName='Helvetica-Bold',fontSize=13,textColor=WHITE,alignment=TA_CENTER,leading=16)),P(head,CT),P(txt,CARD)]],colWidths=[1.05*cm,3.45*cm,12.9*cm],style=[('BACKGROUND',(0,0),(0,0),BLUE if int(n)%2 else TEAL),('BACKGROUND',(1,0),(-1,0),WHITE),('BOX',(0,0),(-1,-1),.5,LINE),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),8),('RIGHTPADDING',(0,0),(-1,-1),8),('TOPPADDING',(0,0),(-1,-1),7),('BOTTOMPADDING',(0,0),(-1,-1),7)])
    s += [row,Spacer(1,.13*cm)]
s += [Spacer(1,.18*cm),note('Cuándo se revisan las buenas prácticas','Antes de programar se define el caso esperado. Durante el desarrollo se ejecutan validaciones locales. En el Pull Request se revisan cambios y pruebas. Antes de liberar se verifica staging. Después se monitorea producción.',SKY,BLUE),PageBreak()]

s += [P('4. Certificación interna simbólica',H1),P('El objetivo no es declarar que el software es infalible. El sello interno comunica que una versión cumplió los controles acordados y cuenta con evidencia consultable.',BODY)]
seal=Table([[P('SELLO INTERNO DE LIBERACIÓN CONFIABLE',WHITEH)],[P('La versión aprobó pruebas automatizadas, análisis de calidad, revisión de código, verificación en staging y resguardo de evidencias.',WHITEP)],[P('Versión: ______  |  Commit: ______  |  Fecha: ______  |  Aprobó: ______',st('seal',fontSize=8,textColor=WHITE,leading=10))]],colWidths=[17.4*cm],style=[('BACKGROUND',(0,0),(-1,-1),NAVY),('BOX',(0,0),(-1,-1),1.2,GOLD),('LINEBELOW',(0,0),(-1,0),.6,GOLD),('LEFTPADDING',(0,0),(-1,-1),18),('RIGHTPADDING',(0,0),(-1,-1),18),('TOPPADDING',(0,0),(-1,-1),15),('BOTTOMPADDING',(0,0),(-1,-1),15)])
s += [seal,Spacer(1,.5*cm),P('El sello se otorga solo si:',H2)]
check=[P('Las pruebas automatizadas aprobadas quedan visibles en GitHub Actions.',CARD),P('No hay errores bloqueantes de análisis estático, estilo, secretos o dependencias.',CARD),P('Los escenarios críticos se validaron en staging con la base de datos de pruebas.',CARD),P('El Pull Request recibió revisión y aprobación antes del merge.',CARD)]
chk=Table([[P('A',st('a',fontName='Helvetica-Bold',fontSize=9,textColor=WHITE,alignment=TA_CENTER)),check[0]],[P('B',st('b',fontName='Helvetica-Bold',fontSize=9,textColor=WHITE,alignment=TA_CENTER)),check[1]],[P('C',st('c',fontName='Helvetica-Bold',fontSize=9,textColor=WHITE,alignment=TA_CENTER)),check[2]],[P('D',st('d',fontName='Helvetica-Bold',fontSize=9,textColor=WHITE,alignment=TA_CENTER)),check[3]]],colWidths=[.8*cm,16.6*cm],style=[('BACKGROUND',(0,0),(0,-1),TEAL),('BACKGROUND',(1,0),(1,-1),WHITE),('GRID',(0,0),(-1,-1),.45,LINE),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),8),('RIGHTPADDING',(0,0),(-1,-1),8),('TOPPADDING',(0,0),(-1,-1),8),('BOTTOMPADDING',(0,0),(-1,-1),8)])
s += [chk,Spacer(1,.4*cm),note('Resultado esperado','Cada cambio importante tendrá una historia verificable: qué se modificó, qué pruebas se ejecutaron, quién revisó, qué versión se liberó y qué evidencia quedó guardada.',MINT,TEAL),Spacer(1,.45*cm),P('Fuentes recomendadas: PHPUnit Documentation, Vitest Guide, Playwright Documentation, GitHub Actions Documentation y OWASP ASVS.',SMALL)]

doc=SimpleDocTemplate(OUT,pagesize=A4,leftMargin=1.8*cm,rightMargin=1.8*cm,topMargin=1.65*cm,bottomMargin=1.85*cm,title='Guia de pruebas y calidad')
doc.build(s,canvasmaker=C)
print(OUT)
