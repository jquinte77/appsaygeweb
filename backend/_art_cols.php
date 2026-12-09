<?php
require_once __DIR__ . '/cargar.php';
$base = conectarSqlServer();
$c = $base['conexion'];
$sql = "SELECT c.name, c.is_nullable, OBJECT_DEFINITION(c.default_object_id) AS defecto
        FROM sys.columns c
        WHERE c.object_id = OBJECT_ID('ARDetArt') AND c.name IN
        ('iCodMa4','siCodSuc','cTipArt','siClsDoc','vDescri','bActivo','sdFecha','vNomTer','F1','vObserv','vDesCor','vCodAlt')
        ORDER BY c.column_id";
$r = sqlsrv_query($c, $sql);
while ($f = sqlsrv_fetch_array($r, SQLSRV_FETCH_ASSOC)) {
    echo $f['name'], ' n=', (int) $f['is_nullable'], ' def=', $f['defecto'], PHP_EOL;
}
$q = "SELECT COUNT(*) t,
 SUM(CASE WHEN F1 = 0 THEN 1 ELSE 0 END) f0,
 COUNT(DISTINCT F1) fs,
 SUM(CASE WHEN vNomTer = '' THEN 1 ELSE 0 END) terVacio,
 SUM(CASE WHEN cTipArt IS NULL OR cTipArt = '' THEN 1 ELSE 0 END) tipVacio,
 COUNT(DISTINCT cTipArt) tips,
 SUM(CASE WHEN cPrcFij IS NULL OR cPrcFij = '' THEN 1 ELSE 0 END) prcVacio,
 SUM(CASE WHEN siClsDoc IS NULL OR siClsDoc = 0 THEN 1 ELSE 0 END) doc0,
 MIN(iCodArt) mn, MAX(iCodArt) mx
 FROM ARDetArt";
$f = sqlsrv_fetch_array(sqlsrv_query($c, $q), SQLSRV_FETCH_ASSOC);
foreach ($f as $k => $v) {
    echo $k, '=', $v, PHP_EOL;
}
sqlsrv_close($c);
