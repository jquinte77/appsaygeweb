<?php

class MenuControlador
{
    public static function arbol(): array
    {
        return conBase(function ($conexion): array {
            return respuestaOk(['menu' => menuWeb($conexion)]);
        });
    }
}
