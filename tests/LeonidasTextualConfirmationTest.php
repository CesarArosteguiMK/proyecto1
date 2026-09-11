<?php

function textualConfirmationAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$source = file_get_contents(dirname(__DIR__) . '/backend/services/LeonidasAssistantService.php');

textualConfirmationAssert(
    str_contains($source, 'confirmarAccionPendientePorTexto($normalizado, $contexto)'),
    'La conversación debe revisar confirmaciones textuales de propuestas operativas.'
);
textualConfirmationAssert(
    str_contains($source, 'private function confirmarAccionPendientePorTexto'),
    'Debe existir un manejador único de confirmación textual.'
);
textualConfirmationAssert(
    str_contains($source, "!LeonidasAgentService::puedeEjecutar((string) (\$accion['accion'] ?? ''))"),
    'La confirmación textual debe aceptar las acciones operativas habilitadas, incluidas las de Motos Adjudicadas.'
);
textualConfirmationAssert(
    !str_contains($source, "(string) (\$accion['accion'] ?? '') !== 'convenio_asignar_credito'"),
    'La confirmación textual no debe estar limitada a convenios.'
);
textualConfirmationAssert(
    str_contains($source, '$resultado = $this->confirmar($token);'),
    'La confirmación textual debe reutilizar el mismo ejecutor auditado del botón Confirmar.'
);

echo "LeonidasTextualConfirmation: OK\n";
