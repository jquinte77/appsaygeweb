<?php

$consulta = $_GET;
$consulta['ruta'] = 'personas-pdf';

header('Location: api/index.php?' . http_build_query($consulta));
exit;
