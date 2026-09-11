<?php

function proposalChainAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__);
$assistantJs = file_get_contents($root . '/public/assets/js/leonidas-assistant.js');

proposalChainAssert(
    preg_match(
        "/confirmButton\\.addEventListener\\('click',[\\s\\S]*?actions\\.appendChild\\(cancelButton\\);/",
        $assistantJs,
        $match
    ) === 1,
    'Debe existir el manejador del botón Confirmar de Leonidas.'
);

$confirmHandler = (string) ($match[0] ?? '');
$removePosition = strpos($confirmHandler, 'wrapper.remove();');
$renderPosition = strpos($confirmHandler, 'renderResponse(response);');

proposalChainAssert($removePosition !== false, 'La propuesta confirmada debe retirarse de la interfaz.');
proposalChainAssert($renderPosition !== false, 'La confirmación debe renderizar la respuesta completa del servidor.');
proposalChainAssert(
    $removePosition < $renderPosition,
    'La propuesta anterior debe retirarse antes de renderizar una propuesta encadenada.'
);
proposalChainAssert(
    !str_contains($confirmHandler, "addMessage(response.mensaje || 'Confirmación registrada.'"),
    'El manejador no debe reducir la respuesta a texto y perder propuestas encadenadas.'
);

echo "LeonidasAssistantProposalChain: OK\n";
