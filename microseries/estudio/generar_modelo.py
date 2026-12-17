#!/usr/bin/env python3
"""Genera estudio/vertigo-modelo-financiero.xlsx (capítulo 10).

Uso: python3 generar_modelo.py <salida.xlsx>
Todas las cifras de resultado son fórmulas; los supuestos están en la hoja Supuestos.
"""
import sys
from openpyxl import Workbook
from openpyxl.comments import Comment
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.utils import get_column_letter as L

SALIDA = sys.argv[1]
AZUL = Font(name='Arial', size=10, color='0000FF')
NEGRO = Font(name='Arial', size=10)
NEGRITA = Font(name='Arial', size=10, bold=True)
VERDE = Font(name='Arial', size=10, color='008000')
TITULO = Font(name='Arial', size=14, bold=True)
SUB = Font(name='Arial', size=11, bold=True, color='FFFFFF')
AMARILLO = PatternFill('solid', fgColor='FFFF00')
GRIS = PatternFill('solid', fgColor='E7E6EC')
OSCURO = PatternFill('solid', fgColor='1F1A2E')
LINEA = Border(top=Side(style='thin', color='999999'))
USD = '$#,##0;($#,##0);-'
COP = '#,##0;(#,##0);-'
PCT = '0.0%;(0.0%);-'
NUM = '#,##0.00;(#,##0.00);-'

ESC = ['E1', 'E2', 'E3']
NOMBRE_ESC = {'E1': 'Escenario 1 · Productora independiente', 'E2': 'Escenario 2 · Productora y distribuidora', 'E3': 'Escenario 3 · Plataforma propia'}
CASOS = [('Cons', 'Conservador', 'C'), ('Base', 'Base', 'D'), ('Opt', 'Optimista', 'E')]
MESES = 36

# (clave, etiqueta, unidad, conservador, base, optimista, nota)
GENERALES = [
    ('trm', 'Tasa de cambio', 'COP por USD', 3507, 3507, 3507, 'TRM vigente 12–14-dic-2026 (dolar-colombia.com). Confirmar con Superfinanciera.'),
    ('impuesto', 'Impuesto de renta (aprox., sobre EBITDA positivo del mes)', '%', 0.35, 0.35, 0.35, 'Tarifa general de sociedades. Simplificación: no descuenta depreciación ni pérdidas de meses anteriores. Confirmar con contador.'),
    ('mes_venta', 'Mes de la primera serie entregada por encargo', 'mes', 6, 4, 3, 'HIPÓTESIS: después del piloto y de la primera negociación.'),
    ('ser_a1', 'Series por encargo entregadas por mes, año 1', 'series/mes', 0.25, 0.4, 0.6, 'HIPÓTESIS. Serie = 60 episodios de 90 s. Valor promedio (0,5 = una serie cada 2 meses).'),
    ('ser_a2', 'Series por encargo entregadas por mes, año 2', 'series/mes', 0.5, 0.75, 1.0, 'HIPÓTESIS.'),
    ('ser_a3', 'Series por encargo entregadas por mes, año 3', 'series/mes', 0.75, 1.0, 1.5, 'HIPÓTESIS.'),
    ('precio', 'Precio de venta por serie por encargo', 'USD', 15000, 22000, 35000, 'HIPÓTESIS. En EE. UU. se reportan USD 150.000–300.000 por serie con actores (cap. 3, POR VERIFICAR); una serie con IA en español se pagaría mucho menos. Validar con productoras colombianas.'),
    ('costo', 'Costo de producción por serie (IA, equipo pequeño)', 'USD', 15200, 12000, 9000, 'Capítulo 6: cálculo propio USD 7.700–15.200; estudios de IA reportan USD 8.000–25.000. HIPÓTESIS hasta el piloto.'),
    ('pct_creativos', 'Participación de creativos a riesgo (guion y dirección)', '% del ingreso de la serie', 0.05, 0.05, 0.05, 'Capítulo 9: propuesta 3–5 % guion + bono. HIPÓTESIS.'),
    ('mes_propias', 'Mes de lanzamiento de la primera serie propia', 'mes', 8, 6, 5, 'HIPÓTESIS (escenarios 2 y 3).'),
    ('redes_serie', 'Ingreso mensual en redes por cada serie propia publicada', 'USD/mes', 100, 300, 800, 'HIPÓTESIS: YouTube (45 % de la publicidad, series con episodios pagos), Facebook y marcas. TikTok no paga en Colombia (cap. 8).'),
    ('lic_serie', 'Licencias por idioma vendidas por cada serie propia', 'licencias', 0.5, 1.0, 2.0, 'HIPÓTESIS: vender inglés o portugués a otra app con doblaje IA (cap. 8, modelo E).'),
    ('lic_precio', 'Precio de cada licencia por idioma', 'USD', 5000, 8000, 15000, 'HIPÓTESIS. Sin datos públicos.'),
    ('doblaje', 'Costo de doblaje y adaptación por idioma (serie completa)', 'USD', 2000, 1500, 1000, 'HIPÓTESIS (cap. 7 pendiente).'),
    ('comision', 'Comisión de tiendas de apps y pagos', '% del ingreso de la app', 0.18, 0.18, 0.18, 'Media Partners Asia: 18 centavos de cada dólar (cap. 8). ESTIMACIÓN.'),
    ('mes_app', 'Mes de lanzamiento de la app propia', 'mes', 12, 10, 9, 'HIPÓTESIS (escenario 3).'),
    ('ua', 'Publicidad mensual para conseguir usuarios de la app', 'USD/mes', 15000, 20000, 30000, 'HIPÓTESIS (escenario 3).'),
    ('roas', 'Ingreso bruto de la app por cada dólar de publicidad', 'veces', 0.9, 1.15, 1.4, 'HIPÓTESIS. Fuera de China la publicidad se come ≈ 56 % del ingreso (MPA); fuentes reportan retornos de 0,8–1,2 veces en presupuestos pequeños (cap. 8).'),
    ('app_org', 'Ingreso orgánico mensual de la app por cada serie propia en catálogo', 'USD/mes', 50, 150, 400, 'HIPÓTESIS (escenario 3).'),
    ('app_op', 'Operación mensual de la app (servidores, mantenimiento)', 'USD/mes', 5000, 4000, 3000, 'HIPÓTESIS.'),
]
# por escenario: clave -> {E1: (c,b,o), ...}
POR_ESC = [
    ('inversion', 'Inversión inicial (constitución, equipos, piloto, marca)', 'USD',
     {'E1': (13000, 11000, 9000), 'E2': (15000, 13000, 11000), 'E3': (95000, 73000, 61000)},
     'E1: S.A.S. y legal ≈ 1.500, 2 computadores ≈ 5.000, piloto de 10 episodios ≈ 3.000, marca y propuesta ≈ 1.500. E2 suma lanzamiento de canales. E3 suma el desarrollo de la app (≈ 50.000–80.000). HIPÓTESIS.'),
    ('propias', 'Series propias por año', 'series/año',
     {'E1': (0, 0, 0), 'E2': (2, 4, 6), 'E3': (6, 12, 18)}, 'HIPÓTESIS. E3 necesita catálogo para la app.'),
    ('equipo', 'Equipo interno (costo empresa, todo incluido)', 'COP/mes',
     {'E1': (12000000, 12000000, 12000000), 'E2': (16000000, 16000000, 16000000), 'E3': (24000000, 24000000, 24000000)},
     'E1: productor ejecutivo-comercial y director creativo-IA (≈ COP 6 M c/u). E2 suma responsable de marketing y comunidad. E3 suma responsable de producto/app. Salario mínimo 2026: COP 1.750.905. HIPÓTESIS (cap. 11).'),
    ('admin', 'Administración (contador, legal, oficina virtual)', 'COP/mes',
     {'E1': (2500000, 2500000, 2500000), 'E2': (3000000, 3000000, 3000000), 'E3': (4000000, 4000000, 4000000)}, 'HIPÓTESIS.'),
    ('herr', 'Herramientas de IA y software', 'USD/mes',
     {'E1': (300, 300, 300), 'E2': (400, 400, 400), 'E3': (500, 500, 500)}, 'Capítulo 6: ≈ USD 150–300/mes para un equipo; más usuarios en E2 y E3.'),
    ('mkt', 'Marketing y ventas (viajes, ferias, pauta en redes)', 'USD/mes',
     {'E1': (500, 500, 500), 'E2': (1500, 1500, 1500), 'E3': (2000, 2000, 2000)}, 'HIPÓTESIS. La publicidad de la app va aparte.'),
]

wb = Workbook()

# ---------- Léame ----------
ws = wb.active; ws.title = 'Leeme'
textos = [
    ('Vértigo Studios · Modelo financiero (capítulo 10)', TITULO),
    ('Borrador 1 · 17-dic-2026 · Todas las cifras son HIPÓTESIS hasta validarlas con el piloto y con productoras colombianas.', NEGRO),
    ('', NEGRO),
    ('Cómo se usa', NEGRITA),
    ('1. Cambie solo las celdas azules con fondo amarillo de la hoja Supuestos (columnas Conservador, Base y Optimista).', NEGRO),
    ('2. Las hojas E1_Cons … E3_Opt calculan mes a mes (36 meses) cada escenario en cada caso. No se editan.', NEGRO),
    ('3. La hoja Resumen compara los 9 resultados: inversión, capital necesario, ingresos, EBITDA, mes de equilibrio y recuperación.', NEGRO),
    ('', NEGRO),
    ('Colores', NEGRITA),
    ('Azul = dato que se puede cambiar · Negro = fórmula · Verde = viene de otra hoja · Fondo amarillo = supuesto clave.', NEGRO),
    ('', NEGRO),
    ('Escenarios', NEGRITA),
    ('E1 · Productora independiente: produce series por encargo y las vende a apps y productoras.', NEGRO),
    ('E2 · Productora y distribuidora: E1 + series propias en redes (YouTube, Facebook, Reels) + licencias por idioma.', NEGRO),
    ('E3 · Plataforma propia: E2 + app propia con monedas y suscripción, con publicidad para conseguir usuarios.', NEGRO),
    ('', NEGRO),
    ('Simplificaciones', NEGRITA),
    ('• Los ingresos se cobran el mismo mes en que se entrega la serie (en la práctica suele haber anticipo y saldo).', NEGRO),
    ('• El impuesto se aproxima como 35 % del EBITDA positivo de cada mes; no descuenta depreciación ni pérdidas anteriores.', NEGRO),
    ('• Las series por mes son promedios (0,5 = una serie cada dos meses).', NEGRO),
    ('• No incluye IVA: la exportación de servicios está exenta con requisitos (capítulo 9).', NEGRO),
    ('', NEGRO),
    ('Ejemplo de lectura: si en Supuestos el precio por serie (Base) pasa de 22.000 a 30.000, todas las hojas y el Resumen se recalculan solos.', NEGRO),
]
for i, (t, f) in enumerate(textos, 1):
    c = ws.cell(i, 1, t); c.font = f
ws.column_dimensions['A'].width = 130

# ---------- Supuestos ----------
sp = wb.create_sheet('Supuestos')
sp['A1'] = 'Supuestos del modelo'; sp['A1'].font = TITULO
sp['A2'] = 'Cambie solo las celdas azules con fondo amarillo. Fuente y estado de cada dato en la columna F.'; sp['A2'].font = NEGRO
for j, h in enumerate(['Variable', 'Unidad', 'Conservador', 'Base', 'Optimista', 'Fuente / nota'], 1):
    c = sp.cell(4, j, h); c.font = SUB; c.fill = OSCURO
FILA = {}
r = 5
def fmt_de(unidad):
    if unidad.startswith('%'):
        return PCT
    if unidad == 'COP/mes' or unidad == 'COP por USD':
        return COP
    if unidad in ('series/mes', 'veces', 'licencias'):
        return NUM
    if unidad in ('mes', 'series/año'):
        return '0'
    return USD
sp.cell(r, 1, 'Generales (iguales en los tres escenarios)').font = NEGRITA; sp.cell(r, 1).fill = GRIS; r += 1
for k, et, u, c_, b_, o_, nota in GENERALES:
    sp.cell(r, 1, et).font = NEGRO; sp.cell(r, 2, u).font = NEGRO
    for col, v in zip((3, 4, 5), (c_, b_, o_)):
        cell = sp.cell(r, col, v); cell.font = AZUL; cell.fill = AMARILLO; cell.number_format = fmt_de(u)
    sp.cell(r, 6, nota).font = NEGRO
    FILA[k] = r; r += 1
for e in ESC:
    r += 1
    sp.cell(r, 1, NOMBRE_ESC[e]).font = NEGRITA; sp.cell(r, 1).fill = GRIS; r += 1
    for k, et, u, vals, nota in POR_ESC:
        sp.cell(r, 1, et).font = NEGRO; sp.cell(r, 2, u).font = NEGRO
        for col, v in zip((3, 4, 5), vals[e]):
            cell = sp.cell(r, col, v); cell.font = AZUL; cell.fill = AMARILLO; cell.number_format = fmt_de(u)
        sp.cell(r, 6, nota).font = NEGRO
        FILA[(k, e)] = r; r += 1
for col, w in zip('ABCDEF', (58, 22, 14, 14, 14, 120)):
    sp.column_dimensions[col].width = w
sp.freeze_panes = 'C5'

# ---------- Hojas de cálculo mensual ----------
FILAS = {}  # nombre de fila -> número (igual en todas las hojas)
def hoja(e, caso_corto, caso_largo, col):
    ws = wb.create_sheet(f'{e}_{caso_corto}')
    ws['A1'] = f'{NOMBRE_ESC[e]} · caso {caso_largo}'; ws['A1'].font = TITULO
    ws['A2'] = 'Cifras en USD salvo donde dice COP. Todo es fórmula a partir de la hoja Supuestos.'; ws['A2'].font = NEGRO
    def S(k):  # referencia a supuesto
        fila = FILA[k] if k in FILA else FILA[(k, e)]
        return f'Supuestos!${col}${fila}'
    C0 = 3  # columna del mes 1
    filas = [
        ('mes', 'Mes'), ('anio', 'Año'),
        ('h_ing', 'INGRESOS (USD)'),
        ('ser_enc', 'Series por encargo entregadas'), ('ing_enc', 'Ingreso por encargo'),
        ('ser_prop', 'Series propias lanzadas'), ('acum_prop', 'Series propias acumuladas'),
        ('ing_redes', 'Ingreso en redes'), ('ing_lic', 'Ingreso por licencias por idioma'),
        ('ing_app', 'Ingreso bruto de la app'), ('ing_tot', 'Total ingresos'),
        ('h_cv', 'COSTOS VARIABLES (USD)'),
        ('c_enc', 'Producción de series por encargo'), ('c_prop', 'Producción de series propias'),
        ('c_creat', 'Participación de creativos a riesgo'), ('c_dob', 'Doblaje y adaptación de licencias'),
        ('c_com', 'Comisiones de tiendas de apps'), ('c_ua', 'Publicidad para usuarios de la app'),
        ('h_cf', 'COSTOS FIJOS (USD)'),
        ('c_equipo', 'Equipo interno'), ('c_admin', 'Administración'), ('c_herr', 'Herramientas de IA y software'),
        ('c_mkt', 'Marketing y ventas'), ('c_appop', 'Operación de la app'), ('c_tot', 'Total costos'),
        ('h_res', 'RESULTADO (USD)'),
        ('ebitda', 'EBITDA'), ('margen', 'Margen EBITDA'), ('imp', 'Impuesto aproximado'),
        ('inv', 'Inversión inicial'), ('flujo', 'Flujo de caja'), ('caja', 'Caja acumulada'),
        ('h_cop', 'EN PESOS (COP)'),
        ('ing_cop', 'Total ingresos (COP)'), ('ebitda_cop', 'EBITDA (COP)'), ('caja_cop', 'Caja acumulada (COP)'),
        ('h_aux', 'AUXILIARES'),
        ('aux_eq', 'Mes si EBITDA > 0'), ('aux_rec', 'Mes si caja acumulada ≥ 0 (después del mes 1)'),
    ]
    for i, (k, et) in enumerate(filas):
        rr = 4 + i; FILAS[k] = rr
        c = ws.cell(rr, 1, et)
        c.font = NEGRITA if k.startswith('h_') or k in ('ing_tot', 'c_tot', 'ebitda', 'caja') else NEGRO
        if k.startswith('h_'):
            for cc in range(1, C0 + MESES): ws.cell(rr, cc).fill = GRIS
    R = FILAS
    for m in range(1, MESES + 1):
        cl = L(C0 + m - 1); prev = L(C0 + m - 2)
        def put(k, formula, fmt=USD, font=NEGRO):
            c = ws[f'{cl}{R[k]}']; c.value = formula; c.number_format = fmt; c.font = font
        put('mes', m, '0', AZUL)
        put('anio', f'=ROUNDUP({cl}{R["mes"]}/12,0)', '0')
        put('ser_enc', f'=IF({cl}{R["mes"]}<{S("mes_venta")},0,CHOOSE({cl}{R["anio"]},{S("ser_a1")},{S("ser_a2")},{S("ser_a3")}))', NUM, VERDE)
        put('ing_enc', f'={cl}{R["ser_enc"]}*{S("precio")}')
        put('ser_prop', f'=IF({cl}{R["mes"]}<{S("mes_propias")},0,{S("propias")}/12)', NUM, VERDE)
        put('acum_prop', f'={cl}{R["ser_prop"]}' if m == 1 else f'={prev}{R["acum_prop"]}+{cl}{R["ser_prop"]}', NUM)
        put('ing_redes', f'={cl}{R["acum_prop"]}*{S("redes_serie")}')
        put('ing_lic', f'={cl}{R["ser_prop"]}*{S("lic_serie")}*{S("lic_precio")}')
        app = 1 if e == 'E3' else 0
        put('ing_app', f'=IF(AND({app}=1,{cl}{R["mes"]}>={S("mes_app")}),{S("ua")}*{S("roas")}+{cl}{R["acum_prop"]}*{S("app_org")},0)')
        put('ing_tot', f'={cl}{R["ing_enc"]}+{cl}{R["ing_redes"]}+{cl}{R["ing_lic"]}+{cl}{R["ing_app"]}')
        put('c_enc', f'={cl}{R["ser_enc"]}*{S("costo")}')
        put('c_prop', f'={cl}{R["ser_prop"]}*{S("costo")}')
        put('c_creat', f'=({cl}{R["ing_enc"]}+{cl}{R["ing_redes"]}+{cl}{R["ing_lic"]})*{S("pct_creativos")}')
        put('c_dob', f'={cl}{R["ser_prop"]}*{S("lic_serie")}*{S("doblaje")}')
        put('c_com', f'={cl}{R["ing_app"]}*{S("comision")}')
        put('c_ua', f'=IF(AND({app}=1,{cl}{R["mes"]}>={S("mes_app")}),{S("ua")},0)')
        put('c_equipo', f'={S("equipo")}/{S("trm")}')
        put('c_admin', f'={S("admin")}/{S("trm")}')
        put('c_herr', f'={S("herr")}')
        put('c_mkt', f'={S("mkt")}')
        put('c_appop', f'=IF(AND({app}=1,{cl}{R["mes"]}>={S("mes_app")}),{S("app_op")},0)')
        put('c_tot', f'=SUM({cl}{R["c_enc"]}:{cl}{R["c_ua"]})+SUM({cl}{R["c_equipo"]}:{cl}{R["c_appop"]})')
        put('ebitda', f'={cl}{R["ing_tot"]}-{cl}{R["c_tot"]}')
        put('margen', f'=IF({cl}{R["ing_tot"]}=0,0,{cl}{R["ebitda"]}/{cl}{R["ing_tot"]})', PCT)
        put('imp', f'=MAX(0,{cl}{R["ebitda"]})*{S("impuesto")}')
        put('inv', f'={S("inversion")}' if m == 1 else 0, USD, VERDE if m == 1 else AZUL)
        put('flujo', f'={cl}{R["ebitda"]}-{cl}{R["imp"]}-{cl}{R["inv"]}')
        put('caja', f'={cl}{R["flujo"]}' if m == 1 else f'={prev}{R["caja"]}+{cl}{R["flujo"]}')
        put('ing_cop', f'={cl}{R["ing_tot"]}*{S("trm")}', COP)
        put('ebitda_cop', f'={cl}{R["ebitda"]}*{S("trm")}', COP)
        put('caja_cop', f'={cl}{R["caja"]}*{S("trm")}', COP)
        put('aux_eq', f'=IF({cl}{R["ebitda"]}>0,{cl}{R["mes"]},999)', '0')
        put('aux_rec', f'=IF(AND({cl}{R["mes"]}>1,{cl}{R["caja"]}>=0),{cl}{R["mes"]},999)', '0')
    for rr in (R['ebitda'], R['caja']):
        for cc in range(1, C0 + MESES): ws.cell(rr, cc).border = LINEA
    ws.column_dimensions['A'].width = 46; ws.column_dimensions['B'].width = 2
    for m in range(MESES): ws.column_dimensions[L(C0 + m)].width = 11
    ws.freeze_panes = 'C6'
    return ws

for e in ESC:
    for corto, largo, col in CASOS:
        hoja(e, corto, largo, col)

# ---------- Resumen ----------
rs = wb.create_sheet('Resumen', 1)
rs['A1'] = 'Resumen · tres escenarios y tres casos (USD salvo donde dice COP)'; rs['A1'].font = TITULO
rs['A2'] = 'Todo viene de las hojas de cálculo mensual. HIPÓTESIS hasta validar con el piloto.'; rs['A2'].font = NEGRO
R = FILAS
pri, ult = L(3), L(3 + MESES - 1)
def rango(fila, anio=None):
    return f'{pri}{fila}:{ult}{fila}'
indicadores = [
    ('Inversión inicial', lambda h: f"={h}!{pri}{R['inv']}", USD),
    ('Capital necesario (caja más baja del periodo)', lambda h: f"=-MIN(0,MIN({h}!{rango(R['caja'])}))", USD),
    ('Capital necesario (COP)', lambda h: f"=-MIN(0,MIN({h}!{rango(R['caja_cop'])}))", COP),
    ('Ingresos año 1', lambda h: f"=SUMIF({h}!{rango(R['anio'])},1,{h}!{rango(R['ing_tot'])})", USD),
    ('Ingresos año 2', lambda h: f"=SUMIF({h}!{rango(R['anio'])},2,{h}!{rango(R['ing_tot'])})", USD),
    ('Ingresos año 3', lambda h: f"=SUMIF({h}!{rango(R['anio'])},3,{h}!{rango(R['ing_tot'])})", USD),
    ('EBITDA año 1', lambda h: f"=SUMIF({h}!{rango(R['anio'])},1,{h}!{rango(R['ebitda'])})", USD),
    ('EBITDA año 2', lambda h: f"=SUMIF({h}!{rango(R['anio'])},2,{h}!{rango(R['ebitda'])})", USD),
    ('EBITDA año 3', lambda h: f"=SUMIF({h}!{rango(R['anio'])},3,{h}!{rango(R['ebitda'])})", USD),
    ('Margen EBITDA año 3', None, PCT),
    ('EBITDA año 3 (COP)', None, COP),
    ('Caja acumulada al mes 36', lambda h: f"={h}!{ult}{R['caja']}", USD),
    ('Caja acumulada al mes 36 (COP)', lambda h: f"={h}!{ult}{R['caja_cop']}", COP),
    ('Primer mes con EBITDA positivo (999 = no ocurre)', lambda h: f"=MIN({h}!{rango(R['aux_eq'])})", '0'),
    ('Mes en que se recupera la inversión (999 = no en 36 meses)', lambda h: f"=MIN({h}!{rango(R['aux_rec'])})", '0'),
    ('Retorno a 3 años (caja final / capital necesario)', None, '0.0x'),
]
rs.cell(4, 1, 'Indicador').font = SUB; rs.cell(4, 1).fill = OSCURO
col = 2
cols_hoja = {}
for e in ESC:
    for corto, largo, _ in CASOS:
        h = f'{e}_{corto}'
        c = rs.cell(4, col, f'{e} {largo}'); c.font = SUB; c.fill = OSCURO; c.alignment = Alignment(horizontal='center', wrap_text=True)
        cols_hoja[h] = col; col += 1
fila_ind = {}
for i, (et, f, fmt) in enumerate(indicadores):
    rr = 5 + i; fila_ind[et] = rr
    rs.cell(rr, 1, et).font = NEGRO
for h, cc in cols_hoja.items():
    cl = L(cc)
    for et, f, fmt in indicadores:
        rr = fila_ind[et]
        if et == 'Margen EBITDA año 3':
            v = f"=IF({cl}{fila_ind['Ingresos año 3']}=0,0,{cl}{fila_ind['EBITDA año 3']}/{cl}{fila_ind['Ingresos año 3']})"
        elif et == 'EBITDA año 3 (COP)':
            v = f"={cl}{fila_ind['EBITDA año 3']}*Supuestos!$D${FILA['trm']}"
        elif et == 'Retorno a 3 años (caja final / capital necesario)':
            v = f"=IF({cl}{fila_ind['Capital necesario (caja más baja del periodo)']}=0,0,{cl}{fila_ind['Caja acumulada al mes 36']}/{cl}{fila_ind['Capital necesario (caja más baja del periodo)']})"
        else:
            v = f(h)
        c = rs.cell(rr, cc, v); c.number_format = fmt
        c.font = NEGRO if et in ('Margen EBITDA año 3', 'EBITDA año 3 (COP)', 'Retorno a 3 años (caja final / capital necesario)') else VERDE
rs.column_dimensions['A'].width = 56
for cc in cols_hoja.values(): rs.column_dimensions[L(cc)].width = 15
rs.row_dimensions[4].height = 32
rs.freeze_panes = 'B5'
nota = rs.cell(5 + len(indicadores) + 1, 1, 'Nota: el retorno compara la caja acumulada al mes 36 con el capital máximo que hubo que poner (inversión + pérdidas de los primeros meses).')
nota.font = NEGRO

wb.save(SALIDA)
print('guardado', SALIDA)
