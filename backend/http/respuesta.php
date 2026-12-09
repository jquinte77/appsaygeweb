<?php

function entradaJson(): array
{
    $tipo = (string) ($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '');
    if (str_contains($tipo, 'application/json')) {
        $datos = json_decode((string) file_get_contents('php://input'), true);

        return is_array($datos) ? $datos : [];
    }

    return $_POST;
}

function responder(array $resultado): void
{
    if (($resultado['tipo'] ?? '') === 'pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="clientes.pdf"');
        header('Content-Length: ' . strlen((string) $resultado['contenido']));
        echo $resultado['contenido'];
        exit;
    }

    http_response_code((int) ($resultado['codigo'] ?? 200));
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($resultado['cuerpo'] ?? ['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}
