import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from app.api.routes import _v2_requiere_arbitraje_ia


class DocumentHybridArbitrationTest(unittest.TestCase):
    @staticmethod
    def _base_result(comparaciones):
        return {
            "analysis": {
                "dictamen": "requiere_revision",
                "comparaciones": comparaciones,
                "documentos": {
                    "curp": {"nombre": "ANA LOPEZ", "curp": "LOPA900101MDFPRS01"},
                    "constancia_fiscal": {"nombre": "ANA LOPEZ", "rfc": "LOPA900101AA1"},
                },
            }
        }

    def test_uses_ai_for_non_critical_identity_noise_with_consensus(self):
        result = self._base_result([
            {
                "categoria": "CURP",
                "coincide": False,
                "severidad": "aviso",
                "mensaje": "La lectura tiene una variacion menor.",
            }
        ])

        self.assertTrue(_v2_requiere_arbitraje_ia(result))

    def test_never_uses_ai_to_override_a_critical_rule(self):
        result = self._base_result([
            {
                "categoria": "Regla documental",
                "coincide": False,
                "severidad": "critico",
                "mensaje": "La identificacion vencio.",
            }
        ])

        self.assertFalse(_v2_requiere_arbitraje_ia(result))

    def test_does_not_call_ai_without_an_identity_ambiguity(self):
        result = self._base_result([
            {
                "categoria": "Regla documental",
                "coincide": False,
                "severidad": "aviso",
                "mensaje": "Falta una firma.",
            }
        ])

        self.assertFalse(_v2_requiere_arbitraje_ia(result))


if __name__ == "__main__":
    unittest.main()
