from __future__ import annotations

import importlib.util
import re
import tempfile
import unittest
import zipfile
import xml.etree.ElementTree as ET
from pathlib import Path


ROOT = Path(__file__).resolve().parents[2]
SPEC = importlib.util.spec_from_file_location(
    "generar_contrato_fad_rrhh",
    ROOT / "scripts/generar_contrato_fad_rrhh.py",
)
GENERATOR = importlib.util.module_from_spec(SPEC)
assert SPEC and SPEC.loader
SPEC.loader.exec_module(GENERATOR)
NS = {"w": "http://schemas.openxmlformats.org/wordprocessingml/2006/main"}
W = "{%s}" % NS["w"]


def candidate_data() -> dict:
    return {
        "full_name": "PERSONA CANDIDATA DE PRUEBA",
        "nationality": "MEXICANA",
        "sex": "FEMENINO",
        "gender": "MUJER",
        "age": 30,
        "marital_status": "SOLTERA",
        "rfc": "TEST000000XXX",
        "curp": "TEST000000MDFXXX00",
        "nss": "00000000000",
        "address": "DOMICILIO DE PRUEBA 123, C.P. 00000",
        "email": "persona.candidata@example.com",
        "phone": "5500000000",
        "emergency_contacts": "CONTACTO DE PRUEBA - 5500000000",
        "clabe": "000000000000000000",
        "account_number": "0000000000",
        "bank": "BANCO DE PRUEBA",
        "position": "ANALISTA DE PRUEBA",
        "activities": [
            "actividad uno", "actividad dos", "actividad tres",
            "actividad cuatro", "actividad cinco",
        ],
        "salary": 20000.50,
        "salary_words": "VEINTE MIL",
        "salary_cents": 50,
        "daily_salary": 666.68,
        "daily_salary_words": "SEISCIENTOS SESENTA Y SEIS",
        "daily_salary_cents": 68,
        "start_date_text": "cinco de agosto de dos mil veintiséis",
        "signature_date_text": "cinco de agosto de dos mil veintiséis",
        "beneficiaries": [
            {"name": "BENEFICIARIO UNO", "relationship": "MADRE", "percentage": 60},
            {"name": "BENEFICIARIO DOS", "relationship": "PADRE", "percentage": 40},
        ],
    }


def employee_update_data() -> dict:
    data = candidate_data()
    data.update({
        "position": "COORDINADORA DE OPERACIONES",
        "activities": [
            "coordinar la operación diaria",
            "validar reportes de resultados",
            "dar seguimiento al equipo",
            "documentar incidencias",
            "proponer mejoras de proceso",
        ],
        "salary": 24500.75,
        "salary_words": "VEINTICUATRO MIL QUINIENTOS",
        "salary_cents": 75,
        "original_start_date_text": "diez de enero de dos mil veintitrés",
        "original_position": "ANALISTA DE OPERACIONES",
        "original_salary": 18000.25,
        "original_salary_words": "DIECIOCHO MIL",
        "original_salary_cents": 25,
    })
    return data


def paragraph_run_styles(root: ET.Element, needle: str) -> list[tuple[str, bool]]:
    matches = []
    for paragraph in root.iter(W + "p"):
        text = "".join(node.text or "" for node in paragraph.iter(W + "t"))
        if needle in text:
            matches.append(paragraph)
    if len(matches) != 1:
        raise AssertionError(f"Se esperaba un párrafo para {needle!r} y se encontraron {len(matches)}")
    styled = []
    for run in matches[0].iter(W + "r"):
        text = "".join(node.text or "" for node in run.iter(W + "t"))
        if not text:
            continue
        properties = run.find(W + "rPr")
        bold_node = properties.find(W + "b") if properties is not None else None
        bold = bold_node is not None and bold_node.get(W + "val", "true").lower() not in {
            "0", "false", "off", "none", "nil"
        }
        styled.append((text, bold))
    return styled


def paragraph_text(root: ET.Element, needle: str) -> str:
    matches = []
    for paragraph in root.iter(W + "p"):
        text = "".join(node.text or "" for node in paragraph.iter(W + "t"))
        if needle in text:
            matches.append(text)
    if len(matches) != 1:
        raise AssertionError(f"Se esperaba un párrafo para {needle!r} y se encontraron {len(matches)}")
    return matches[0]


def body_paragraph_texts(root: ET.Element) -> list[str]:
    body = root.find(W + "body")
    if body is None:
        raise AssertionError("El contrato no contiene cuerpo.")
    return [
        "".join(node.text or "" for node in paragraph.iter(W + "t")).strip()
        for paragraph in body.findall(W + "p")
    ]


class ContractGeneratorTest(unittest.TestCase):
    def test_generates_supported_templates_without_example_markers(self) -> None:
        for code in ("AMIGO_GENERAL_NUEVO", "PENSIONAMAX_NUEVO", "AMIGO_ACTUALIZACION", "AMIGO_GESTOR_COBRANZA"):
            with self.subTest(template=code), tempfile.TemporaryDirectory() as directory:
                output = Path(directory) / "contrato.docx"
                data = employee_update_data() if code == "AMIGO_ACTUALIZACION" else candidate_data()
                if code == "AMIGO_GESTOR_COBRANZA":
                    data["position"] = "GESTOR 8-30"
                GENERATOR.generate(code, data, output, demo=False)
                self.assertTrue(output.is_file())
                with zipfile.ZipFile(output) as package:
                    root = ET.fromstring(package.read("word/document.xml"))
                text = "".join(node.text or "" for node in root.iter(W + "t"))
                self.assertIn("PERSONA CANDIDATA DE PRUEBA", text)
                expected_position = (
                    "COORDINADORA DE OPERACIONES" if code == "AMIGO_ACTUALIZACION"
                    else ("GESTOR DE COBRANZA" if code == "AMIGO_GESTOR_COBRANZA" else "ANALISTA DE PRUEBA")
                )
                self.assertIn(expected_position, text)
                self.assertIn("brutos", text)
                expected_cents = "75/100 M.N." if code == "AMIGO_ACTUALIZACION" else "50/100 M.N."
                self.assertIn(expected_cents, text)
                self.assertNotIn("ALEXIS CONRADO FITZMAURICE SOLIS", text)
                self.assertNotIn("COORDINADOR DE SEMINUEVAS", text)
                self.assertNotRegex(text, r"\*{3,}")
                self.assertFalse(list(root.iter(W + "highlight")))
                self.assertFalse(list(root.iter(W + "ins")) + list(root.iter(W + "del")))
                struck_text = []
                for run in root.iter(W + "r"):
                    run_properties = run.find(W + "rPr")
                    if run_properties is None:
                        continue
                    marks = [mark for mark in run_properties if mark.tag in {W + "strike", W + "dstrike"}]
                    active = any(
                        mark.get(W + "val", "true").lower() not in {"0", "false", "off", "none"}
                        for mark in marks
                    )
                    value = "".join(node.text or "" for node in run.iter(W + "t")).strip()
                    if active and value:
                        struck_text.append(value)
                self.assertFalse(struck_text)

                if code == "AMIGO_GESTOR_COBRANZA":
                    self.assertIn("persona.candidata@example.com", text)
                    self.assertIn("5500000000", text)
                    self.assertIn("$20,000.50", text)
                    self.assertIn("$666.68", text)
                    self.assertIn("BENEFICIARIO UNO", text)
                    self.assertIn("BENEFICIARIO DOS", text)
                    self.assertNotRegex(text, r"X{4,}")
                    self.assertNotIn(", ,", text)
                    self.assertIn("VIGÉSIMA SEGUNDA. JURISDICCIÓN Y COMPETENCIA", text)
                    jurisdiction = paragraph_text(root, "VIGÉSIMA SEGUNDA. JURISDICCIÓN Y COMPETENCIA")
                    self.assertTrue(jurisdiction.endswith("."), jurisdiction)
                    continue

                paragraphs = body_paragraph_texts(root)
                expected_activities = [activity.rstrip(".;:") + "." for activity in data["activities"]]
                for activity in expected_activities:
                    self.assertEqual(
                        1,
                        paragraphs.count(activity),
                        f"La actividad debe ocupar un párrafo independiente en {code}: {activity}",
                    )
                activity_intro = paragraph_text(root, "teniendo como actividades principales")
                self.assertTrue(activity_intro.rstrip().endswith("las siguientes:"), activity_intro)
                self.assertFalse(
                    any(
                        "; " in paragraph and any(activity[:-1] in paragraph for activity in expected_activities)
                        for paragraph in paragraphs
                    ),
                    f"Las actividades no deben volver a unirse con punto y coma en {code}.",
                )

                beneficiary_runs = paragraph_run_styles(root, "designa como beneficiarios")
                self.assertEqual(("5.-", True), beneficiary_runs[0])
                self.assertIn(("“EL TRABAJADOR”", True), beneficiary_runs)
                self.assertTrue(any("BENEFICIARIO UNO" in value and not bold for value, bold in beneficiary_runs))
                self.assertEqual(
                    "5.- En términos del artículo 25 fracción X de la Ley Federal del Trabajo, "
                    "“EL TRABAJADOR” designa como beneficiarios de sus derechos laborales a "
                    "BENEFICIARIO UNO, quien es su MADRE, con un 60%; y a BENEFICIARIO DOS, "
                    "quien es su PADRE, con un 40%.",
                    paragraph_text(root, "designa como beneficiarios"),
                )

                payment_runs = paragraph_run_styles(root, "autoriza que su salario sea pagado")
                self.assertEqual(("6.-", True), payment_runs[0])
                self.assertIn(("“EL TRABAJADOR”", True), payment_runs)
                self.assertTrue(any("CLABE" in value and not bold for value, bold in payment_runs))
                self.assertEqual(
                    "6.- “EL TRABAJADOR” autoriza que su salario sea pagado por medio de "
                    "transferencia electrónica a la cuenta CLABE 000000000000000000, número "
                    "de cuenta 0000000000, de la institución bancaria BANCO DE PRUEBA.",
                    paragraph_text(root, "autoriza que su salario sea pagado"),
                )

                salary_runs = paragraph_run_styles(root, "El salario mensual será por la cantidad")
                self.assertTrue(salary_runs[0][1])
                self.assertTrue(any("El salario mensual" in value and not bold for value, bold in salary_runs))
                expected_salary = (
                    "11.- El salario mensual será por la cantidad de $24,500.75 "
                    "(VEINTICUATRO MIL QUINIENTOS PESOS 75/100 M.N.) brutos, y se pagará "
                    "conforme a lo establecido con anterioridad."
                    if code == "AMIGO_ACTUALIZACION"
                    else (
                        "12.- El salario mensual será por la cantidad de $20,000.50 "
                        "(VEINTE MIL PESOS 50/100 M.N.) brutos, y se pagará conforme a lo "
                        "establecido con anterioridad."
                        if code == "PENSIONAMAX_NUEVO"
                        else "11.- El salario mensual será por la cantidad de $20,000.50 "
                        "(VEINTE MIL PESOS 50/100 M.N.) brutos, y se pagará conforme a lo "
                        "establecido con anterioridad."
                    )
                )
                self.assertEqual(expected_salary, paragraph_text(root, "El salario mensual será por la cantidad"))

                for paragraph in root.iter(W + "p"):
                    clause = "".join(node.text or "" for node in paragraph.iter(W + "t")).strip()
                    if not re.match(r"^\d+\.-", clause):
                        continue
                    self.assertTrue(
                        clause.endswith((".", ":", ";", "?", "!")),
                        f"La cláusula carece de cierre: {clause}",
                    )

                if code == "AMIGO_ACTUALIZACION":
                    self.assertIn("diez de enero de dos mil veintitrés", text)
                    self.assertIn("ANALISTA DE OPERACIONES", text)
                    self.assertIn("DIECIOCHO MIL PESOS 25/100 M.N.", text)
                    self.assertIn("proponer mejoras de proceso", text)
                    recognition_runs = paragraph_run_styles(root, "reconoce la antigüedad")
                    self.assertIn(("“EL TRABAJADOR”", True), recognition_runs)
                    self.assertTrue(any("quien ingresó" in value and not bold for value, bold in recognition_runs))
                    activities_runs = paragraph_run_styles(root, "proponer mejoras de proceso")
                    self.assertTrue(any("proponer mejoras de proceso." in value and not bold for value, bold in activities_runs))
                    self.assertEqual(
                        "8.- “EL PATRÓN” en este acto reconoce la antigüedad de “EL TRABAJADOR”, "
                        "quien ingresó el diez de enero de dos mil veintitrés, con el puesto de "
                        "ANALISTA DE OPERACIONES, con un salario de $18,000.25 (DIECIOCHO MIL PESOS "
                        "25/100 M.N.), y actualmente desempeña el puesto de COORDINADORA DE OPERACIONES "
                        "con un salario de $24,500.75 (VEINTICUATRO MIL QUINIENTOS PESOS 75/100 M.N.).",
                        paragraph_text(root, "reconoce la antigüedad"),
                    )
                    self.assertEqual(
                        "10.- “EL TRABAJADOR” se obliga a prestar sus servicios personales y subordinados "
                        "con la intensidad, cuidado y espero apropiados, en la categoría, jornada y lugar que "
                        "se mencionan a continuación, en el puesto de COORDINADORA DE OPERACIONES, teniendo "
                        "como actividades principales las siguientes:",
                        paragraph_text(root, "teniendo como actividades principales"),
                    )

                if code == "PENSIONAMAX_NUEVO":
                    self.assertEqual("actividad uno.", paragraph_text(root, "actividad uno"))
                    self.assertEqual("actividad dos.", paragraph_text(root, "actividad dos"))
                    self.assertEqual("actividad tres.", paragraph_text(root, "actividad tres"))
                    self.assertEqual("actividad cuatro.", paragraph_text(root, "actividad cuatro"))
                    self.assertEqual("actividad cinco.", paragraph_text(root, "actividad cinco"))
                    temporality = paragraph_text(root, "El presente contrato se celebra por tiempo")
                    self.assertIn("por un periodo de noventa días", temporality)
                    self.assertIn("para ejercer el cargo ANALISTA DE PRUEBA", temporality)
                    self.assertIn("a partir de día cinco de agosto de dos mil veintiséis", temporality)
                    self.assertNotIn("cargo PUESTO", temporality)
                    self.assertNotIn("FECHA DE INGRESO", temporality)
                    self.assertNotIn("ANA MARIA GARCIACANO", text)
                    self.assertNotIn("$9,607.62", text)
                    self.assertNotIn("NOMBRE DEL TRABAJADOR", text)

    def test_rejects_incomplete_contract_data(self) -> None:
        data = candidate_data()
        data["activities"] = []
        with tempfile.TemporaryDirectory() as directory:
            with self.assertRaisesRegex(RuntimeError, "Faltan datos contractuales"):
                GENERATOR.generate(
                    "AMIGO_GENERAL_NUEVO",
                    data,
                    Path(directory) / "contrato.docx",
                    demo=False,
                )

    def test_requires_five_activities_and_supports_multiple_beneficiaries(self) -> None:
        data = candidate_data()
        data["activities"] = data["activities"][:4]
        with tempfile.TemporaryDirectory() as directory:
            with self.assertRaisesRegex(RuntimeError, "al menos cinco"):
                GENERATOR.generate(
                    "AMIGO_GENERAL_NUEVO",
                    data,
                    Path(directory) / "contrato.docx",
                    demo=False,
                )

        data = candidate_data()
        data["beneficiaries"] = [
            {"name": "PERSONA UNO", "relationship": "MADRE", "percentage": 25},
            {"name": "PERSONA DOS", "relationship": "PADRE", "percentage": 25},
            {"name": "PERSONA TRES", "relationship": "HERMANA", "percentage": 25},
            {"name": "PERSONA CUATRO", "relationship": "HERMANO", "percentage": 25},
        ]
        text = GENERATOR.beneficiary_text(data)
        for beneficiary in data["beneficiaries"]:
            self.assertIn(beneficiary["name"], text)
        self.assertIn("PERSONA UNO, quien es su MADRE, con un 25%;", text)
        self.assertIn("; y a PERSONA CUATRO, quien es su HERMANO, con un 25%.", text)
        self.assertNotIn("de sus derechos laborales de sus derechos laborales", text)

        with tempfile.TemporaryDirectory() as directory:
            output = Path(directory) / "contrato_cuatro_beneficiarios.docx"
            GENERATOR.generate("AMIGO_GENERAL_NUEVO", data, output, demo=False)
            with zipfile.ZipFile(output) as package:
                root = ET.fromstring(package.read("word/document.xml"))
            contract_text = "".join(node.text or "" for node in root.iter(W + "t"))
            self.assertIn(
                "será distribuida en partes iguales entre los demás beneficiarios designados y vigentes",
                contract_text,
            )
            self.assertNotIn("al otro beneficiario", contract_text)

        data["beneficiaries"] = [
            {"name": "PERSONA UNICA", "relationship": "MADRE", "percentage": 100},
        ]
        single_text = GENERATOR.beneficiary_text(data)
        self.assertIn("designa como beneficiario de sus derechos laborales", single_text)
        self.assertIn("PERSONA UNICA, quien es su MADRE, con un 100%.", single_text)

        with tempfile.TemporaryDirectory() as directory:
            output = Path(directory) / "contrato_un_beneficiario.docx"
            GENERATOR.generate("AMIGO_GENERAL_NUEVO", data, output, demo=False)
            with zipfile.ZipFile(output) as package:
                root = ET.fromstring(package.read("word/document.xml"))
            contract_text = "".join(node.text or "" for node in root.iter(W + "t"))
            self.assertIn("la designación de un nuevo beneficiario", contract_text)
            self.assertNotIn("al otro beneficiario", contract_text)

    def test_gestor_extiende_tabla_para_cuatro_beneficiarios(self) -> None:
        data = candidate_data()
        data["position"] = "GESTOR 8-30"
        data["beneficiaries"] = [
            {"name": "PERSONA UNO", "relationship": "MADRE", "percentage": 25},
            {"name": "PERSONA DOS", "relationship": "PADRE", "percentage": 25},
            {"name": "PERSONA TRES", "relationship": "HERMANA", "percentage": 25},
            {"name": "PERSONA CUATRO", "relationship": "HERMANO", "percentage": 25},
        ]
        with tempfile.TemporaryDirectory() as directory:
            output = Path(directory) / "gestor.docx"
            GENERATOR.generate("AMIGO_GESTOR_COBRANZA", data, output, demo=False)
            with zipfile.ZipFile(output) as package:
                root = ET.fromstring(package.read("word/document.xml"))
            beneficiary_tables = []
            for table in root.iter(W + "tbl"):
                rows = table.findall(W + "tr")
                header = "".join(node.text or "" for node in rows[0].iter(W + "t")) if rows else ""
                if all(label in header.upper() for label in ("NOMBRE", "PARENTESCO", "PORCENTAJE")):
                    beneficiary_tables.append(table)
            self.assertEqual(1, len(beneficiary_tables))
            rows = beneficiary_tables[0].findall(W + "tr")
            self.assertEqual(5, len(rows))
            body = "".join(node.text or "" for node in beneficiary_tables[0].iter(W + "t"))
            for beneficiary in data["beneficiaries"]:
                self.assertIn(beneficiary["name"], body)

        data["beneficiaries"] = [
            {"name": "PERSONA UNICA", "relationship": "MADRE", "percentage": 100},
        ]
        with tempfile.TemporaryDirectory() as directory:
            output = Path(directory) / "gestor_un_beneficiario.docx"
            GENERATOR.generate("AMIGO_GESTOR_COBRANZA", data, output, demo=False)
            with zipfile.ZipFile(output) as package:
                root = ET.fromstring(package.read("word/document.xml"))
            matching = []
            for table in root.iter(W + "tbl"):
                rows = table.findall(W + "tr")
                header = "".join(node.text or "" for node in rows[0].iter(W + "t")) if rows else ""
                if all(label in header.upper() for label in ("NOMBRE", "PARENTESCO", "PORCENTAJE")):
                    matching.append(table)
            self.assertEqual(1, len(matching))
            self.assertEqual(2, len(matching[0].findall(W + "tr")))
            table_text = "".join(node.text or "" for node in matching[0].iter(W + "t"))
            self.assertIn("PERSONA UNICA", table_text)
            self.assertIn("100 %", table_text)


if __name__ == "__main__":
    unittest.main()
