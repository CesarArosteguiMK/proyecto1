"""Comparacion controlada de modelos Gemini para lectura documental.

Ejemplo:
    venv\\Scripts\\python.exe scripts\\comparar_modelos_gemini.py

No modifica expedientes ni usa la cache. Cada lectura se envia una sola vez por
modelo, sin fallback, para que el informe revele el rendimiento real de cada
version. El reporte contiene solo metadatos de calidad y hashes de archivos.
"""

from __future__ import annotations

import argparse
import hashlib
import json
import sys
import time
from datetime import datetime, timezone
from pathlib import Path
from typing import Any

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from app.core.config import get_settings
from app.services.alibaba_document_ai import quick_result_to_summary
from app.services.gemini_document_ai import GeminiDocumentAI


DEFAULT_CASES = (
    ("identificacion", r"C:\\Users\\amigo_j9s4pcx\\Downloads\\INE ARNALDO LOPEZ.pdf", "identificacion_oficial"),
    ("solicitud_interna", r"C:\\Users\\amigo_j9s4pcx\\Downloads\\SOLICITUD INTERNA.pdf", "solicitud_interna"),
    ("estado_cuenta", r"C:\\Users\\amigo_j9s4pcx\\Downloads\\BANAMEX.pdf", "estado_cuenta"),
)


def _field_names(extraction: dict[str, Any]) -> list[str]:
    fields = extraction.get("campos") if isinstance(extraction.get("campos"), dict) else {}
    return sorted(key for key, value in fields.items() if value not in (None, "", []))


def _read_case(reader: GeminiDocumentAI, label: str, path: Path, expected_type: str) -> tuple[dict[str, Any], dict[str, Any]]:
    result = reader.quick_verify(path.read_bytes(), path.name, expected_type)
    extraction = result.get("extraction") if isinstance(result.get("extraction"), dict) else {}
    validation = result.get("validation") if isinstance(result.get("validation"), dict) else {}
    summary = quick_result_to_summary(label, label, path.name, result)
    return {
        "caso": label,
        "archivo_sha256": hashlib.sha256(path.read_bytes()).hexdigest(),
        "modelo_respondio": result.get("model"),
        "fallback_usado": bool(result.get("fallback_used")),
        "milisegundos": result.get("elapsed_ms"),
        "tipo_detectado": extraction.get("tipo_documento"),
        "confianza_lectura": extraction.get("confianza_lectura"),
        "calidad_imagen": extraction.get("calidad_imagen"),
        "campos_detectados": _field_names(extraction),
        "aprobado_rapido": validation.get("aprobado"),
        "requiere_revision_humana": validation.get("requiere_revision_humana"),
        "errores": len(validation.get("errores") or []),
        "advertencias": len(validation.get("advertencias") or []),
        "segunda_lectura_intentada": bool(result.get("assisted_retry_attempted")),
        "segunda_lectura_mejoro_resultado": bool(result.get("assisted_retry_used")),
        "uso": result.get("usage") or {},
    }, summary


def _reader_for(model: str, timeout_seconds: int) -> GeminiDocumentAI:
    settings = get_settings()
    if not settings.gemini_api_key:
        raise RuntimeError("GEMINI_API_KEY no esta configurada en la API documental.")
    return GeminiDocumentAI(
        api_key=settings.gemini_api_key,
        base_url=settings.gemini_base_url,
        model=model,
        fallback_models="",
        retry_delays="0",
        timeout_seconds=max(15, int(timeout_seconds)),
        max_pages=max(2, int(settings.doc_ai_quick_max_pages or 3)),
        dpi=max(150, int(settings.doc_ai_quick_dpi or 150)),
    )


def _run_model(
    model: str,
    cases: list[tuple[str, Path, str]],
    skip_crosscheck: bool = False,
    timeout_seconds: int = 45,
) -> dict[str, Any]:
    reader = _reader_for(model, timeout_seconds)
    readings: list[dict[str, Any]] = []
    docs: list[dict[str, Any]] = []
    started = time.monotonic()
    for label, path, expected_type in cases:
        reading, summary = _read_case(reader, label, path, expected_type)
        if reading["fallback_usado"] or reading["modelo_respondio"] != model:
            raise RuntimeError(f"La corrida de {model} no fue limpia en {label}; se nego fallback.")
        readings.append(reading)
        docs.append({
            "key": label,
            "label": label.replace("_", " ").title(),
            "filename": path.name,
            "bytes": path.read_bytes(),
            "summary": summary,
        })

    crosscheck_result: dict[str, Any] | None = None
    if not skip_crosscheck:
        crosscheck = reader.crosscheck_expediente(docs)
        if crosscheck.get("fallback_used") or crosscheck.get("model") != model:
            raise RuntimeError(f"El cruce de {model} no fue limpio; se nego fallback.")
        analysis = crosscheck.get("analysis") if isinstance(crosscheck.get("analysis"), dict) else {}
        crosscheck_result = {
            "modelo_respondio": crosscheck.get("model"),
            "milisegundos": crosscheck.get("elapsed_ms"),
            "dictamen": analysis.get("dictamen"),
            "confianza": analysis.get("confianza"),
            "comparaciones": analysis.get("coincidencias"),
            "alertas": len(analysis.get("alertas") or []),
        }
    return {
        "modelo_solicitado": model,
        "lecturas": readings,
        "cruce_visual": crosscheck_result,
        "milisegundos_totales": int((time.monotonic() - started) * 1000),
    }


def main() -> int:
    parser = argparse.ArgumentParser(description="Compara Gemini para documentos sin modificar expedientes.")
    parser.add_argument("--models", nargs="+", default=["gemini-3.6-flash", "gemini-3.7-flash"])
    parser.add_argument("--output", type=Path, default=None)
    parser.add_argument("--cases", nargs="+", choices=[case[0] for case in DEFAULT_CASES])
    parser.add_argument("--skip-crosscheck", action="store_true")
    parser.add_argument("--timeout", type=int, default=45, help="Timeout por llamada, solo para laboratorio.")
    args = parser.parse_args()

    allowed_cases = set(args.cases or [case[0] for case in DEFAULT_CASES])
    cases = [(label, Path(path), doc_type) for label, path, doc_type in DEFAULT_CASES if label in allowed_cases]
    missing = [str(path) for _, path, _ in cases if not path.is_file()]
    if missing:
        raise RuntimeError("No se encontraron archivos de prueba: " + ", ".join(missing))

    report: dict[str, Any] = {
        "tipo": "comparacion_controlada_gemini_documental",
        "fecha_utc": datetime.now(timezone.utc).isoformat(),
        "reglas": {
            "sin_fallback": True,
            "sin_cache": True,
            "sin_modificar_expedientes": True,
            "mismos_archivos_y_prompts_por_modelo": True,
        },
        "casos": [{"caso": label, "tipo_esperado": doc_type} for label, _, doc_type in cases],
        "resultados": [],
    }
    output = args.output or (Path(__file__).resolve().parents[1] / "storage" / "model_evaluations" / f"gemini_comparison_{datetime.now():%Y%m%d_%H%M%S}.json")
    output.parent.mkdir(parents=True, exist_ok=True)
    failures = 0
    for model in args.models:
        try:
            report["resultados"].append(_run_model(model, cases, args.skip_crosscheck, args.timeout))
        except Exception as exc:
            failures += 1
            report["resultados"].append({
                "modelo_solicitado": model,
                "error": f"{type(exc).__name__}: {str(exc)}",
            })
        # Preserve diagnostics even when a provider fails after a long call.
        output.write_text(json.dumps(report, ensure_ascii=False, indent=2), encoding="utf-8")
    print(str(output))
    return 1 if failures else 0


if __name__ == "__main__":
    raise SystemExit(main())
