"""Extracción determinista de datos de convenios de liquidación en PDF.

Este módulo únicamente interpreta el documento; nunca crea ni modifica
convenios. La creación permanece del lado de Sparta y requiere confirmación.
"""
from __future__ import annotations

import re
import unicodedata
from datetime import datetime
from typing import Any, Dict, List

try:
    import fitz  # PyMuPDF
except ImportError:  # pragma: no cover - el endpoint informa la dependencia
    fitz = None


_MONTHS = {
    "enero": 1, "febrero": 2, "marzo": 3, "abril": 4,
    "mayo": 5, "junio": 6, "julio": 7, "agosto": 8,
    "septiembre": 9, "setiembre": 9, "octubre": 10,
    "noviembre": 11, "diciembre": 12,
}


def _clean(value: str) -> str:
    return re.sub(r"\s+", " ", (value or "").strip())


def _plain(value: str) -> str:
    value = unicodedata.normalize("NFD", value or "")
    return "".join(char for char in value if unicodedata.category(char) != "Mn").upper()


def _money(value: str) -> float:
    value = (value or "").replace("$", "").strip()
    # Algunos generadores de PDF escriben el separador de miles como punto:
    # "$4.200.00" debe leerse como 4200.00, no como 4.20.
    if value.count(".") > 1:
        pieces = value.split(".")
        value = "".join(pieces[:-1]).replace(",", "") + "." + pieces[-1]
    else:
        value = value.replace(",", "")
    return round(float(value), 2)


def _pdf_text(content: bytes) -> str:
    if fitz is None:
        raise RuntimeError("PyMuPDF no está disponible para leer el PDF.")
    document = fitz.open(stream=content, filetype="pdf")
    try:
        if document.page_count < 1:
            return ""
        return "\n".join(page.get_text("text") for page in document)
    finally:
        document.close()


def _parse_signature_date(text: str) -> str | None:
    match = re.search(
        r"(?:FIRMA(?:DO)?|SUSCRIB(?:E|EN)|CELEBR(?:A|ADO)).{0,180}?"
        r"(\d{1,2})\s+(?:D.{0,3}\s+)?(?:DEL?\s+MES\s+)?DE\s+([A-ZÁÉÍÓÚÑ�]+)\s+D(?:E|EL)\s+(20\d{2})",
        _plain(text),
        flags=re.S,
    )
    if not match:
        return None
    month = _MONTHS.get(match.group(2).lower())
    if not month:
        return None
    try:
        return datetime(int(match.group(3)), month, int(match.group(1))).strftime("%Y-%m-%d")
    except ValueError:
        return None


def _parse_payments(text: str) -> List[Dict[str, Any]]:
    payments: List[Dict[str, Any]] = []
    seen = set()
    for date_raw, amount_raw in re.findall(
        r"\b(\d{2}/\d{2}/20\d{2})\b\s*\$?\s*([\d][\d,.]+)",
        text,
        flags=re.I,
    ):
        try:
            date = datetime.strptime(date_raw, "%d/%m/%Y").strftime("%Y-%m-%d")
            amount = _money(amount_raw)
        except (ValueError, TypeError):
            continue
        if amount <= 0 or (date, amount) in seen:
            continue
        seen.add((date, amount))
        payments.append({"fecha": date, "monto": amount})
    payments.sort(key=lambda item: item["fecha"])
    return payments


def analizar_convenio_liquidacion_pdf(content: bytes) -> Dict[str, Any]:
    """Devuelve solo datos estructurados y validaciones del convenio adjunto."""
    if not content or len(content) < 5:
        return {"valido": False, "errores": ["El PDF está vacío."], "datos": {}}
    if len(content) > 20 * 1024 * 1024:
        return {"valido": False, "errores": ["El PDF supera el límite de 20 MB."], "datos": {}}

    try:
        text = _pdf_text(content)
    except Exception as exc:
        return {"valido": False, "errores": [f"No se pudo leer el PDF: {exc}"], "datos": {}}

    normalized = _plain(text)
    errors: List[str] = []
    if "CONVENIO" not in normalized or "LIQUIDACION" not in normalized:
        errors.append("El archivo no parece ser un convenio de liquidación.")

    credit_match = re.search(r"(?:ID\s+(?:DE\s+)?)?CR.DITO\s*:?\s*(\d{4,})", normalized)
    credit_id = int(credit_match.group(1)) if credit_match else 0
    if credit_id <= 0:
        errors.append("No se pudo extraer el ID de crédito del PDF.")

    client_match = re.search(
        r"CLIENTE\s*:\s*([A-ZÑ ]{5,}?)\s+(?=(?:ID\s+(?:DE\s+)?)?CR.DITO\s*:)",
        normalized,
    )
    client = _clean(client_match.group(1)) if client_match else ""
    if not client:
        errors.append("No se pudo extraer el nombre del cliente del PDF.")

    debt_match = re.search(
        r"(?:ADEUDO|DEUDA).{0,180}?\$\s*([\d,]+(?:\.\d{2})?)",
        normalized,
        flags=re.S,
    )
    original_debt = _money(debt_match.group(1)) if debt_match else 0.0
    if original_debt <= 0:
        errors.append("No se pudo extraer el adeudo original del PDF.")

    payments = _parse_payments(text)
    if not payments:
        errors.append("No se encontraron pagos con fecha y monto en el PDF.")
    if len(payments) > 15:
        errors.append("El calendario extraído supera el máximo de 15 pagos permitido.")

    total = round(sum(float(payment["monto"]) for payment in payments), 2)
    total_match = re.search(
        r"(?:LIQUIDAR|LIQUIDACION|PAGO\s+TOTAL).{0,220}?\$\s*([\d,]+(?:\.\d{2})?)",
        normalized,
        flags=re.S,
    )
    declared_total = _money(total_match.group(1)) if total_match else 0.0
    if declared_total > 0 and abs(declared_total - total) > 0.01:
        errors.append("La suma de los pagos no coincide con el total indicado en el PDF.")
    if total <= 0:
        errors.append("El total de pagos extraído no es válido.")

    agreement_date = _parse_signature_date(text)
    if agreement_date is None:
        errors.append("No se pudo confirmar la fecha de firma del convenio.")

    return {
        "valido": not errors,
        "errores": errors,
        "datos": {
            "id_credito": credit_id,
            "cliente": client,
            "adeudo_original": original_debt,
            "total_a_pagar": total,
            "total_declarado": declared_total or total,
            "fecha_acuerdo": agreement_date,
            "pagos": payments,
        },
        "lectura": {
            "paginas": max(0, text.count("\f") + (1 if text else 0)),
            "texto_extraido": bool(_clean(text)),
        },
    }
