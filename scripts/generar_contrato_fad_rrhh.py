#!/usr/bin/env python3
"""Genera contratos FAD RRHH desde los machotes oficiales sin tocar el original."""

from __future__ import annotations

import argparse
import copy
import hashlib
import json
import re
import shutil
import tempfile
import zipfile
import xml.etree.ElementTree as ET
from pathlib import Path


W_NS = "http://schemas.openxmlformats.org/wordprocessingml/2006/main"
NS = {"w": W_NS}
W = "{%s}" % W_NS
ROOT = Path(__file__).resolve().parents[1]
SOURCE_NAMESPACES: dict[int, list[tuple[str, str]]] = {}

TEMPLATES = {
    "AMIGO_GENERAL_NUEVO": {
        "path": ROOT / "backend/storage/fad_rrhh_templates/amigo_general_nuevo.docx",
        "sha256": "4ebb3a6d9eba638cad8996ae99cbf063d6b8c0813fa6f4becdc0ef593c831399",
    },
    "PENSIONAMAX_NUEVO": {
        "path": ROOT / "backend/storage/fad_rrhh_templates/pensionamax_nuevo.docx",
        "sha256": "1a428d8c6159100388039d986fd7a80fdc5b8874e3eac25fc54b8e3d9ee6cc55",
    },
    "AMIGO_ACTUALIZACION": {
        "path": ROOT / "backend/storage/fad_rrhh_templates/amigo_actualizacion.docx",
        "sha256": "1d986258bb113f3b75bac41b294f9182d8eb4bc632eebad7084c69b048ea7186",
    },
    "AMIGO_GESTOR_COBRANZA": {
        "path": ROOT / "backend/storage/fad_rrhh_templates/amigo_gestor_cobranza.docx",
        "sha256": "e361c70d456fceffa628dc60b5b9b599f8271b7761e65ba54ff8a4fb081d8563",
    },
}


def sha256(path: Path) -> str:
    h = hashlib.sha256()
    with path.open("rb") as stream:
        for block in iter(lambda: stream.read(1024 * 1024), b""):
            h.update(block)
    return h.hexdigest()


def parse_xml(path: Path) -> ET.Element:
    """Parsea XML de Word conservando los prefijos declarados por el machote."""
    raw = path.read_text(encoding="utf-8")
    root_match = re.search(r'<(?!\?)[^>]+>', raw)
    root_tag = root_match.group(0) if root_match else raw
    declarations = [
        (match.group(1) or "", match.group(2))
        for match in re.finditer(r'\s+xmlns(?::([A-Za-z_][\w.-]*))?="([^"]+)"', root_tag)
    ]
    for _, namespace in ET.iterparse(path, events=("start-ns",)):
        prefix, uri = namespace
        if prefix == "xml":
            continue
        try:
            ET.register_namespace(prefix or "", uri)
        except ValueError:
            # ElementTree reserva algunos prefijos internos; Word no depende
            # del nombre del prefijo mientras la URI permanezca declarada.
            pass
    root = ET.parse(path).getroot()
    SOURCE_NAMESPACES[id(root)] = declarations
    return root


def write_xml(path: Path, root: ET.Element) -> None:
    declaration = b'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>\n'
    xml = ET.tostring(root, encoding="unicode")
    root_tag_end = xml.find(">")
    if root_tag_end < 0:
        raise RuntimeError("El XML generado no contiene un elemento raíz válido.")
    root_tag = xml[:root_tag_end]
    additions = []
    for prefix, uri in SOURCE_NAMESPACES.pop(id(root), []):
        attribute = "xmlns" + ((":" + prefix) if prefix else "")
        if re.search(rf'\s{re.escape(attribute)}=', root_tag):
            continue
        additions.append(f' {attribute}="{uri}"')
    if additions:
        xml = root_tag + "".join(additions) + xml[root_tag_end:]
    path.write_bytes(declaration + xml.encode("utf-8"))


def text_nodes(element: ET.Element) -> list[ET.Element]:
    return list(element.iter(W + "t"))


def element_text(element: ET.Element) -> str:
    return "".join(node.text or "" for node in text_nodes(element))


def preserve_space(node: ET.Element) -> None:
    value = node.text or ""
    xml_space = "{http://www.w3.org/XML/1998/namespace}space"
    if value.startswith(" ") or value.endswith(" "):
        node.set(xml_space, "preserve")
    else:
        node.attrib.pop(xml_space, None)


def replace_across_nodes(element: ET.Element, old: str, new: str, required: bool = True) -> int:
    count = 0
    while True:
        nodes = text_nodes(element)
        full = "".join(node.text or "" for node in nodes)
        start = full.find(old)
        if start < 0:
            break
        end = start + len(old)
        cursor = 0
        first_index = last_index = None
        first_offset = last_offset = 0
        for index, node in enumerate(nodes):
            length = len(node.text or "")
            # Si el reemplazo comienza exactamente al final de un nodo, el
            # estilo correcto es el del nodo siguiente. Tomar el anterior
            # hacía que texto normal heredara, por ejemplo, la negrita del
            # puesto o del número de cláusula.
            if first_index is None and start < cursor + length:
                first_index = index
                first_offset = start - cursor
            if end <= cursor + length:
                last_index = index
                last_offset = end - cursor
                break
            cursor += length
        if first_index is None or last_index is None:
            raise RuntimeError(f"No se pudo reemplazar el marcador {old!r}.")
        first = nodes[first_index]
        last = nodes[last_index]
        first_value = first.text or ""
        last_value = last.text or ""
        if first_index == last_index:
            first.text = first_value[:first_offset] + new + first_value[last_offset:]
            preserve_space(first)
        else:
            first.text = first_value[:first_offset] + new
            preserve_space(first)
            for index in range(first_index + 1, last_index):
                nodes[index].text = ""
            last.text = last_value[last_offset:]
            preserve_space(last)
        count += 1
        break
    if required and count == 0:
        raise RuntimeError(f"No se encontró el marcador requerido {old!r}.")
    return count


def replace_whole_text(element: ET.Element, value: str) -> None:
    nodes = text_nodes(element)
    if not nodes:
        run = ET.SubElement(element, W + "r")
        node = ET.SubElement(run, W + "t")
        nodes = [node]
    nodes[0].text = value
    preserve_space(nodes[0])
    for node in nodes[1:]:
        node.text = ""


def replace_styled_text(element: ET.Element, parts: list[tuple[str, bool]]) -> None:
    """Reemplaza un párrafo conservando los prototipos normal/negrita del machote."""
    runs = list(element.iter(W + "r"))
    prototypes: dict[bool, ET.Element | None] = {False: None, True: None}
    for run in runs:
        properties = run.find(W + "rPr")
        bold = False
        if properties is not None:
            mark = properties.find(W + "b")
            bold = mark is not None and mark.get(W + "val", "true").lower() not in {
                "0", "false", "off", "none", "nil"
            }
        if prototypes[bold] is None:
            prototypes[bold] = properties

    paragraph_properties = element.find(W + "pPr")
    for child in list(element):
        if child is not paragraph_properties:
            element.remove(child)

    for text, bold in parts:
        if not text:
            continue
        run = ET.SubElement(element, W + "r")
        prototype = prototypes[bold] if prototypes[bold] is not None else prototypes[not bold]
        if prototype is not None:
            properties = copy.deepcopy(prototype)
            run.append(properties)
        else:
            properties = ET.SubElement(run, W + "rPr")

        for tag in (W + "b", W + "bCs"):
            for mark in list(properties.findall(tag)):
                properties.remove(mark)
        if bold:
            ET.SubElement(properties, W + "b")
            ET.SubElement(properties, W + "bCs")

        node = ET.SubElement(run, W + "t")
        node.text = text
        preserve_space(node)


def replace_numbered_clause(
    paragraph: ET.Element,
    number: str,
    parts: list[tuple[str, bool]],
) -> None:
    replace_styled_text(paragraph, [(number, True), *parts])


def parent_map(root: ET.Element) -> dict[ET.Element, ET.Element]:
    return {child: parent for parent in root.iter() for child in parent}


def accept_tracked_changes(root: ET.Element) -> None:
    parents = parent_map(root)
    for tag in ("del", "moveFrom"):
        for node in list(root.iter(W + tag)):
            parent = parents.get(node)
            if parent is not None:
                parent.remove(node)
    parents = parent_map(root)
    for tag in ("ins", "moveTo"):
        for node in list(root.iter(W + tag)):
            parent = parents.get(node)
            if parent is None:
                continue
            index = list(parent).index(node)
            for child in list(node):
                parent.insert(index, child)
                index += 1
            parent.remove(node)


def remove_struck_deletions(root: ET.Element) -> None:
    """Elimina texto que el machote conserva visiblemente tachado."""
    parents = parent_map(root)
    for run in list(root.iter(W + "r")):
        run_properties = run.find(W + "rPr")
        if run_properties is None:
            continue
        marks = [mark for mark in run_properties if mark.tag in {W + "strike", W + "dstrike"}]
        active = any(mark.get(W + "val", "true").lower() not in {"0", "false", "off", "none"} for mark in marks)
        if active:
            parent = parents.get(run)
            if parent is not None:
                parent.remove(run)


def remove_highlights(root: ET.Element) -> None:
    parents = parent_map(root)
    for node in list(root.iter(W + "highlight")):
        parent = parents.get(node)
        if parent is not None:
            parent.remove(node)


def remove_leading_empty_page_breaks(root: ET.Element) -> int:
    """Evita hojas vacías cuando Word guardó saltos antes del contrato."""
    body = root.find(W + "body")
    if body is None:
        return 0
    removed = 0
    while len(body):
        paragraph = body[0]
        if paragraph.tag != W + "p" or element_text(paragraph).strip():
            break
        page_breaks = [
            node for node in paragraph.iter(W + "br")
            if node.get(W + "type") == "page"
        ]
        if len(page_breaks) != 1:
            break
        body.remove(paragraph)
        removed += 1
    return removed


def body_paragraphs(root: ET.Element) -> list[ET.Element]:
    body = root.find(W + "body")
    return list(body.findall(W + "p")) if body is not None else []


def find_body_paragraph(root: ET.Element, needle: str) -> ET.Element:
    matches = [p for p in body_paragraphs(root) if needle in element_text(p)]
    if len(matches) != 1:
        raise RuntimeError(f"Se esperaban 1 y se encontraron {len(matches)} párrafos para {needle!r}.")
    return matches[0]


def set_table_value(root: ET.Element, label: str, value: str) -> None:
    matches = []
    for row in root.iter(W + "tr"):
        cells = row.findall(W + "tc")
        if len(cells) >= 2 and label in element_text(cells[0]):
            matches.append(cells[1])
    if len(matches) != 1:
        raise RuntimeError(f"No se pudo localizar de forma única el campo de tabla {label!r}.")
    paragraph = matches[0].find(W + "p")
    if paragraph is None:
        paragraph = ET.SubElement(matches[0], W + "p")
    replace_whole_text(paragraph, value)


def fill_gestor_beneficiaries(root: ET.Element, beneficiaries: list[dict]) -> None:
    matching_tables = []
    for table in root.iter(W + "tbl"):
        rows = table.findall(W + "tr")
        if not rows:
            continue
        header = element_text(rows[0]).upper()
        if all(label in header for label in ("NOMBRE", "PARENTESCO", "PORCENTAJE")):
            matching_tables.append(table)
    if len(matching_tables) != 1:
        raise RuntimeError("No se encontró de forma única la tabla de beneficiarios del gestor.")
    table = matching_tables[0]
    rows = table.findall(W + "tr")[1:]
    if len(rows) != 2 or not 1 <= len(beneficiaries) <= 8:
        raise RuntimeError("El contrato de gestor requiere entre uno y ocho beneficiarios.")
    while len(rows) < len(beneficiaries):
        table.append(copy.deepcopy(rows[-1]))
        rows = table.findall(W + "tr")[1:]
    while len(rows) > len(beneficiaries):
        table.remove(rows[-1])
        rows = table.findall(W + "tr")[1:]
    for index, row in enumerate(rows):
        item = beneficiaries[index] if index < len(beneficiaries) else {}
        values = [
            str(item.get("name", "")),
            str(item.get("relationship", "")),
            (f"{float(item.get('percentage', 0)):g} %" if item else ""),
        ]
        cells = row.findall(W + "tc")
        if len(cells) != 3:
            raise RuntimeError("La tabla de beneficiarios del gestor cambió de estructura.")
        for cell, value in zip(cells, values):
            paragraph = cell.find(W + "p")
            if paragraph is None:
                paragraph = ET.SubElement(cell, W + "p")
            replace_whole_text(paragraph, value)


def set_worker_signature_name(root: ET.Element, value: str) -> None:
    tables = list(root.iter(W + "tbl"))
    if not tables:
        raise RuntimeError("La plantilla no contiene tabla de firmas.")
    rows = tables[-1].findall(W + "tr")
    signature_row = next(
        (
            row for row in rows
            if len(row.findall(W + "tc")) >= 2
            and "EL TRABAJADOR" in element_text(row.findall(W + "tc")[1])
        ),
        rows[-1],
    )
    cells = signature_row.findall(W + "tc")
    if len(cells) < 2:
        raise RuntimeError("La tabla final no contiene la celda del trabajador.")
    paragraphs = cells[1].findall(W + "p")
    if not paragraphs:
        paragraph = ET.SubElement(cells[1], W + "p")
        paragraphs = [paragraph]
    replace_whole_text(paragraphs[0], "EL TRABAJADOR")
    if len(paragraphs) < 2:
        paragraphs.append(ET.SubElement(cells[1], W + "p"))
    replace_whole_text(paragraphs[1], value)
    # Algunos machotes conservan una segunda línea compuesta únicamente por
    # asteriscos. Es un marcador del ejemplo, no un dato contractual.
    for paragraph in paragraphs[2:]:
        if re.fullmatch(r"\s*\*{3,}\s*", element_text(paragraph)):
            replace_whole_text(paragraph, "")


def beneficiary_text(data: dict) -> str:
    values = list(data.get("beneficiaries") or [])
    if not 1 <= len(values) <= 8:
        raise RuntimeError("Se requieren entre uno y ocho beneficiarios para esta plantilla.")

    descriptions = [
        f"{item['name']}, quien es su {item['relationship']}, con un {float(item['percentage']):g}%"
        for item in values
    ]
    if len(descriptions) == 1:
        joined = descriptions[0]
        subject = "beneficiario"
    elif len(descriptions) == 2:
        joined = descriptions[0] + "; y a " + descriptions[1]
        subject = "beneficiarios"
    else:
        joined = "; a ".join(descriptions[:-1]) + "; y a " + descriptions[-1]
        subject = "beneficiarios"
    return (
        f"5.- En términos del artículo 25 fracción X de la Ley Federal del Trabajo, “EL TRABAJADOR” "
        f"designa como {subject} de sus derechos laborales a {joined}."
    )


def fill_beneficiary_clause(root: ET.Element, data: dict) -> None:
    paragraph = find_body_paragraph(root, "designa como beneficiarios")
    rendered = beneficiary_text(data)
    worker = "“EL TRABAJADOR”"
    before, after = rendered.split(worker, 1)
    replace_styled_text(
        paragraph,
        [("5.-", True), (before[len("5.-"):], False), (worker, True), (after, False)],
    )
    beneficiary_count = len(data.get("beneficiaries") or [])
    if beneficiary_count == 1:
        death_clause = find_body_paragraph(root, "para el caso de fallecimiento de alguno")
        replace_styled_text(
            death_clause,
            [
                ("Manifiesta ", False),
                ("“EL TRABAJADOR”", True),
                (" que, para el caso de fallecimiento del beneficiario designado en el presente contrato, "
                 "deberá comunicar de forma inmediata y por escrito a ", False),
                ("“EL PATRÓN”", True),
                (" la designación de un nuevo beneficiario.", False),
            ],
        )
    elif beneficiary_count > 2:
        death_clause = find_body_paragraph(root, "para el caso de fallecimiento de alguno")
        replace_styled_text(
            death_clause,
            [
                ("Manifiesta ", False),
                ("“EL TRABAJADOR”", True),
                (" que, para el caso de fallecimiento de alguno de los beneficiarios designados "
                 "en el presente contrato, la parte proporcional de los beneficios que le "
                 "correspondía será distribuida en partes iguales entre los demás beneficiarios "
                 "designados y vigentes.", False),
            ],
        )


def fill_payment_clause(root: ET.Element, data: dict) -> None:
    replace_numbered_clause(
        find_body_paragraph(root, "autoriza que su salario sea pagado"),
        "6.-",
        [
            (" ", False),
            ("“EL TRABAJADOR”", True),
            (
                " autoriza que su salario sea pagado por medio de transferencia electrónica a la cuenta "
                f"CLABE {data['clabe']}, número de cuenta {data['account_number']}, "
                f"de la institución bancaria {data['bank']}.",
                False,
            ),
        ],
    )


def ensure_numbered_clause_endings(root: ET.Element) -> None:
    """Agrega el punto final que omiten dos cláusulas de los machotes."""
    for paragraph in body_paragraphs(root):
        value = element_text(paragraph).rstrip()
        if not re.match(r"^\d+\.-", value):
            continue
        if value.endswith((".", ":", ";", "?", "!")):
            continue
        for node in reversed(text_nodes(paragraph)):
            current = node.text or ""
            if current:
                stripped = current.rstrip()
                node.text = stripped + "." + current[len(stripped):]
                preserve_space(node)
                break


def fill_salary_clause(root: ET.Element, data: dict, number: str) -> None:
    replace_numbered_clause(
        find_body_paragraph(root, "El salario mensual será por la cantidad"),
        number,
        [(
            f" El salario mensual será por la cantidad de ${data['salary']:,.2f} "
            f"({data['salary_words']} PESOS "
            f"{int(data.get('salary_cents', round((data['salary'] % 1) * 100))):02d}/100 M.N.) brutos, "
            "y se pagará conforme a lo establecido con anterioridad.",
            False,
        )],
    )


def activity_lines(data: dict) -> list[str]:
    """Normaliza cada actividad como una oración independiente."""
    values = []
    for value in data["activities"]:
        normalized = re.sub(r"\s+", " ", str(value)).strip().rstrip(".;:")
        if normalized:
            values.append(normalized + ".")
    return values


def fill_activity_paragraphs(
    root: ET.Element,
    anchor: ET.Element,
    data: dict,
    placeholders: list[ET.Element] | None = None,
) -> None:
    """Inserta cada actividad en un párrafo real para conservar el punto y aparte."""
    body = root.find(W + "body")
    if body is None or anchor not in list(body):
        raise RuntimeError("No se pudo localizar la sección de actividades del contrato.")

    existing = list(placeholders or [])
    prototype = existing[0] if existing else anchor
    for paragraph in existing:
        if paragraph not in list(body):
            raise RuntimeError("La plantilla cambió la ubicación de sus actividades.")
        body.remove(paragraph)

    insert_at = list(body).index(anchor) + 1
    for offset, activity in enumerate(activity_lines(data)):
        paragraph = copy.deepcopy(prototype)
        # Los identificadores de edición de Word deben ser únicos. Al quitar
        # los del prototipo, Word puede regenerarlos sin duplicar los originales.
        for attribute in list(paragraph.attrib):
            local_name = attribute.rsplit("}", 1)[-1]
            if local_name in {"paraId", "textId"} or local_name.startswith("rsid"):
                paragraph.attrib.pop(attribute, None)
        replace_styled_text(paragraph, [(activity, False)])
        body.insert(insert_at + offset, paragraph)


def fill_common_tables(root: ET.Element, data: dict, include_gender: bool) -> None:
    values = [
        ("SER DE NACIONALIDAD", data["nationality"]),
        ("SEXO", data["sex"]),
        ("EDAD", str(data["age"])),
        ("ESTADO CIVIL", data["marital_status"]),
        ("R.F.C.", data["rfc"]),
        ("CURP", data["curp"]),
        ("NÚMERO DE SEGURO SOCIAL IMSS", data["nss"]),
        ("DOMICILIO PARTICULAR", data["address"]),
        ("NÚMERO DE CONTACTOS DE EMERGENCIA", data["emergency_contacts"]),
    ]
    if include_gender:
        values.insert(2, ("GENERO", data["gender"]))
    for label, value in values:
        set_table_value(root, label, str(value))


def fill_amigo(root: ET.Element, data: dict) -> None:
    replace_across_nodes(find_body_paragraph(root, "POR LA OTRA PARTE EL C."), "*****************", data["full_name"])
    fill_common_tables(root, data, include_gender=True)
    fill_beneficiary_clause(root, data)
    fill_payment_clause(root, data)
    temporal = find_body_paragraph(root, "TEMPORALIDAD DEL CONTRATO")
    paragraphs = body_paragraphs(root)
    index = paragraphs.index(temporal)
    clause = next(p for p in paragraphs[index + 1:index + 4] if "El presente contrato" in element_text(p))
    replace_across_nodes(clause, "COORDINADOR DE SEMINUEVAS", data["position"])
    replace_across_nodes(clause, "***** de **** de dos mil veintiséis", data["start_date_text"])
    position = find_body_paragraph(root, "teniendo como actividades principales")
    replace_across_nodes(position, "*******************", data["position"])
    fill_activity_paragraphs(root, position, data)
    fill_salary_clause(root, data, "11.-")
    replace_whole_text(
        find_body_paragraph(root, "se firma de forma electrónica"),
        "Ambas partes manifiestan que en el presente contrato no existe error, dolo, mala fe o vicio del consentimiento; "
        f"se firma electrónicamente para constancia y efectos legales el {data['signature_date_text']}.",
    )
    set_worker_signature_name(root, data["full_name"])


def fill_pensionamax(root: ET.Element, data: dict) -> None:
    intro = find_body_paragraph(root, "POR LA OTRA PARTE EL C.")
    intro_text = element_text(intro)
    if "________________________" in intro_text:
        replace_across_nodes(intro, "________________________", data["full_name"])
    elif "EL TRABAJADOR POR SU PROPIO DERECHO" in intro_text:
        replace_across_nodes(
            intro,
            "EL TRABAJADOR POR SU PROPIO DERECHO",
            f"{data['full_name']} POR SU PROPIO DERECHO",
        )
    else:
        raise RuntimeError("La plantilla Furia Moto cambió el marcador del nombre del trabajador.")
    fill_common_tables(root, data, include_gender=False)
    fill_beneficiary_clause(root, data)
    fill_payment_clause(root, data)

    temporality = find_body_paragraph(root, "El presente contrato se celebra por tiempo")
    replace_across_nodes(temporality, "PUESTO", data["position"])
    replace_across_nodes(temporality, "FECHA DE INGRESO", data["start_date_text"])

    position = find_body_paragraph(root, "teniendo como actividades principales")
    position_marker = re.search(r"_{5,}", element_text(position))
    if position_marker is None:
        raise RuntimeError("La plantilla Furia Moto cambió el marcador del puesto.")
    replace_across_nodes(position, position_marker.group(0), data["position"])
    paragraphs = body_paragraphs(root)
    blank_activity_paragraphs = [
        p for p in paragraphs
        if re.fullmatch(r"_{5,}", element_text(p).strip())
    ]
    if len(blank_activity_paragraphs) != 5:
        raise RuntimeError("La plantilla Furia Moto no contiene las cinco líneas de actividades esperadas.")
    fill_activity_paragraphs(root, position, data, blank_activity_paragraphs)
    fill_salary_clause(root, data, "12.-")
    replace_whole_text(
        find_body_paragraph(root, "para constancia y efectos legales"),
        "Ambas partes manifiestan que en el contrato no existe error, dolo, mala fe o vicio del consentimiento; "
        f"se firma electrónicamente para constancia y efectos legales el {data['signature_date_text']}.",
    )
    set_worker_signature_name(root, data["full_name"])


def fill_amigo_actualizacion(root: ET.Element, data: dict) -> None:
    replace_across_nodes(find_body_paragraph(root, "POR LA OTRA PARTE EL C."), "*****************", data["full_name"])
    fill_common_tables(root, data, include_gender=True)
    fill_beneficiary_clause(root, data)
    fill_payment_clause(root, data)
    original_salary_cents = int(data.get("original_salary_cents", round((data["original_salary"] % 1) * 100)))
    replace_styled_text(
        find_body_paragraph(root, "reconoce la antigüedad"),
        [
            ("8.- “EL PATRÓN”", True),
            (" en este acto reconoce la antigüedad de ", False),
            ("“EL TRABAJADOR”", True),
            (
                f", quien ingresó el {data['original_start_date_text']}, con el puesto de "
                f"{data['original_position']}, con un salario de ${data['original_salary']:,.2f} "
                f"({data['original_salary_words']} PESOS {original_salary_cents:02d}/100 M.N.), "
                f"y actualmente desempeña el puesto de {data['position']} con un salario de "
                f"${data['salary']:,.2f} ({data['salary_words']} PESOS "
                f"{int(data.get('salary_cents', round((data['salary'] % 1) * 100))):02d}/100 M.N.).",
                False,
            ),
        ],
    )
    position = find_body_paragraph(root, "teniendo como actividades principales")
    replace_across_nodes(position, "*******************", data["position"])
    replace_across_nodes(
        position,
        "teniendo como actividades principales las siguientes: _________________________",
        "teniendo como actividades principales las siguientes:",
    )
    fill_activity_paragraphs(root, position, data)
    fill_salary_clause(root, data, "11.-")
    replace_whole_text(
        find_body_paragraph(root, "se firma de forma electrónica"),
        "Ambas partes manifiestan que en el contrato no existe error, dolo, mala fe o algún vicio del consentimiento; "
        f"se firma electrónicamente para constancia y efectos legales el {data['signature_date_text']}.",
    )
    set_worker_signature_name(root, data["full_name"])


def fill_amigo_gestor_cobranza(root: ET.Element, data: dict) -> None:
    intro = find_body_paragraph(root, "QUIENES EN LO SUCESIVO")
    replace_across_nodes(intro, "XXXXXXXXXXXXXXXX", data["full_name"])

    declaration = find_body_paragraph(root, "Manifiesta bajo protesta de decir verdad ser de nacionalidad")
    replace_across_nodes(declaration, "nacionalidad MEXICANA", f"nacionalidad {data['nationality']}")
    replace_across_nodes(declaration, "XXXX  años", f"{data['age']} años")
    replace_across_nodes(declaration, "de sexo XXXX", f"de sexo {data['sex']}")
    replace_across_nodes(declaration, "estado XXXX", f"estado {data['marital_status']}")
    # El machote ya contiene la coma después del marcador; agregar otra aquí
    # produciría "..., , con RFC ..." en el contrato final.
    replace_across_nodes(declaration, "con domicilio en XXXXXXXXX ", f"con domicilio en {data['address']}")
    replace_across_nodes(declaration, "con RFC XXXXX", f"con RFC {data['rfc']}")
    replace_across_nodes(declaration, "CURP XXXXX", f"CURP {data['curp']}")
    replace_across_nodes(declaration, "NSS XXXXX", f"NSS {data['nss']}")

    notifications = find_body_paragraph(root, "Señala como medios de notificación")
    replace_across_nodes(
        notifications,
        "correo electrónico  XXXXX , el teléfono celular XXXXX y el domicilio ubicado en XXXXX XXXXX XXXXX .",
        f"correo electrónico {data['email']}, el teléfono celular {data['phone']} y el domicilio ubicado en {data['address']}.",
    )

    salary = find_body_paragraph(root, "SEXTA. PAGO.")
    replace_across_nodes(
        salary,
        "$ XXXXX (XXXXXXXXXXXXX)",
        f"${data['salary']:,.2f} ({data['salary_words']} PESOS {int(data.get('salary_cents', 0)):02d}/100 M.N.)",
    )
    replace_across_nodes(
        salary,
        "$ XXXXX (XXXXX XXXXX.)",
        f"${data['daily_salary']:,.2f} ({data['daily_salary_words']} PESOS "
        f"{int(data.get('daily_salary_cents', 0)):02d}/100 M.N.)",
    )

    fill_gestor_beneficiaries(root, list(data["beneficiaries"]))
    jurisdiction = find_body_paragraph(root, "VIGÉSIMA SEGUNDA. JURISDICCIÓN Y COMPETENCIA")
    if not element_text(jurisdiction).rstrip().endswith("."):
        nodes = text_nodes(jurisdiction)
        nodes[-1].text = (nodes[-1].text or "").rstrip() + "."
        preserve_space(nodes[-1])
    replace_whole_text(
        find_body_paragraph(root, "por lo que él mismo se firma de forma electrónica"),
        "Ambas partes manifiestan que en el presente contrato no existe error, dolo, mala fe o algún vicio del "
        f"consentimiento; se firma electrónicamente para constancia y efectos legales el {data['signature_date_text']}.",
    )
    set_worker_signature_name(root, data["full_name"])


def add_demo_footer(root: ET.Element) -> None:
    paragraph = ET.SubElement(root, W + "p")
    ppr = ET.SubElement(paragraph, W + "pPr")
    ET.SubElement(ppr, W + "jc").set(W + "val", "center")
    run = ET.SubElement(paragraph, W + "r")
    rpr = ET.SubElement(run, W + "rPr")
    ET.SubElement(rpr, W + "b")
    ET.SubElement(rpr, W + "color").set(W + "val", "C00000")
    ET.SubElement(rpr, W + "sz").set(W + "val", "16")
    text = ET.SubElement(run, W + "t")
    text.text = "DATOS FICTICIOS - DOCUMENTO DE DEMOSTRACIÓN - SIN VALIDEZ"


def validate_data(data: dict, template_code: str) -> None:
    required = [
        "full_name", "nationality", "sex", "age", "marital_status", "rfc", "curp", "nss",
        "address", "emergency_contacts", "clabe", "account_number", "bank", "position", "activities",
        "salary", "salary_words", "start_date_text", "signature_date_text", "beneficiaries",
    ]
    missing = [key for key in required if data.get(key) in (None, "", [])]
    if missing:
        raise RuntimeError("Faltan datos contractuales: " + ", ".join(missing))
    if len(data["activities"]) < 5:
        raise RuntimeError("Se requieren al menos cinco actividades del puesto.")
    if template_code == "AMIGO_ACTUALIZACION":
        update_required = ["original_start_date_text", "original_position", "original_salary", "original_salary_words"]
        update_missing = [key for key in update_required if data.get(key) in (None, "", [])]
        if update_missing:
            raise RuntimeError("Faltan datos originales del colaborador: " + ", ".join(update_missing))
    if template_code == "AMIGO_GESTOR_COBRANZA":
        gestor_required = ["email", "phone", "daily_salary", "daily_salary_words"]
        gestor_missing = [key for key in gestor_required if data.get(key) in (None, "", [])]
        if gestor_missing:
            raise RuntimeError("Faltan datos del contrato de gestor: " + ", ".join(gestor_missing))
        if not 1 <= len(data.get("beneficiaries") or []) <= 8:
            raise RuntimeError("El contrato de gestor requiere entre uno y ocho beneficiarios.")


def generate(template_code: str, data: dict, output: Path, demo: bool) -> dict:
    config = TEMPLATES.get(template_code)
    if not config:
        raise RuntimeError("Plantilla no soportada por el generador.")
    source = Path(config["path"])
    if sha256(source) != config["sha256"]:
        raise RuntimeError("El machote cambió; se requiere revisar nuevamente sus campos y formato.")
    validate_data(data, template_code)
    output.parent.mkdir(parents=True, exist_ok=True)

    with zipfile.ZipFile(source, "r") as source_zip, tempfile.TemporaryDirectory() as temp_dir:
        temp = Path(temp_dir)
        source_zip.extractall(temp)
        document_path = temp / "word/document.xml"
        root = parse_xml(document_path)
        accept_tracked_changes(root)
        remove_struck_deletions(root)
        remove_highlights(root)
        remove_leading_empty_page_breaks(root)
        if template_code == "AMIGO_GENERAL_NUEVO":
            fill_amigo(root, data)
        elif template_code == "PENSIONAMAX_NUEVO":
            fill_pensionamax(root, data)
        elif template_code == "AMIGO_GESTOR_COBRANZA":
            fill_amigo_gestor_cobranza(root, data)
        else:
            fill_amigo_actualizacion(root, data)
        # El contrato final debe cerrar todas las cláusulas numeradas, incluso
        # cuando el machote de origen omite el punto de la última cláusula.
        ensure_numbered_clause_endings(root)
        write_xml(document_path, root)

        if demo:
            footer_paths = sorted((temp / "word").glob("footer*.xml"))
            if not footer_paths:
                raise RuntimeError("El machote no contiene un pie de página para marcar la demostración.")
            # Word puede usar pies distintos para la primera página y para el
            # resto. Marcamos todos para que ninguna hoja de demo pueda
            # confundirse con un contrato válido.
            for footer_path in footer_paths:
                footer_root = parse_xml(footer_path)
                add_demo_footer(footer_root)
                write_xml(footer_path, footer_root)

        with zipfile.ZipFile(output, "w", zipfile.ZIP_DEFLATED) as target_zip:
            for path in sorted(temp.rglob("*")):
                if path.is_file():
                    target_zip.write(path, path.relative_to(temp).as_posix())

    with zipfile.ZipFile(output, "r") as final_zip:
        final_xml = final_zip.read("word/document.xml").decode("utf-8", "ignore")
    plain = re.sub(r"<[^>]+>", "", final_xml)
    forbidden = [
        "COORDINADOR DE SEMINUEVAS",
        "$35,000.00",
        "quien ingresó el día ___",
        "con un salario de $_________________",
        "teniendo como actividades principales las siguientes: _________________________",
        "a los _______________ días",
    ]
    remaining = [value for value in forbidden if value in plain]
    if template_code == "AMIGO_GESTOR_COBRANZA" and re.search(r"X{4,}", plain):
        remaining.append("marcadores XXXXX del machote de gestor")
    if (remaining or re.search(r"\*{3,}", plain) or "w:highlight" in final_xml
            or re.search(r"<w:ins\b", final_xml)
            or re.search(r"<w:del\b", final_xml)):
        raise RuntimeError("El contrato conservó marcadores o revisiones: " + ", ".join(remaining))
    if data["full_name"] not in plain:
        raise RuntimeError("El nombre del candidato no quedó incorporado al contrato.")
    return {"output": str(output), "sha256": sha256(output), "template": template_code, "demo": demo}


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--template", required=True, choices=sorted(TEMPLATES))
    parser.add_argument("--data", required=True)
    parser.add_argument("--output", required=True)
    parser.add_argument("--demo", action="store_true")
    args = parser.parse_args()
    data = json.loads(Path(args.data).read_text(encoding="utf-8"))
    result = generate(args.template, data, Path(args.output).resolve(), args.demo)
    print(json.dumps(result, ensure_ascii=False))


if __name__ == "__main__":
    main()
