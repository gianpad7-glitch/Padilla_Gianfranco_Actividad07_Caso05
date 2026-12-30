<?php
namespace Taller;

final class Reporte
{
    public function __construct(private RepositorioPDO $r) {}

    public function consultar(int $sede, string $desde, string $hasta): array
    {
        $filas = $this->r->filas('CALL resumen_meses(?,?,?)',[$sede,$desde,$hasta]);
        $totales = [];
        foreach (['comprados','gratuitos','otorgados'] as $columna) {
            $totales[$columna] = array_sum(array_column($filas,$columna));
        }
        return [$filas,$totales];
    }

    public function csv(string $sede, string $desde, string $hasta, array $filas, array $totales): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="resumen_meses.csv"');
        $salida = fopen('php://output','w');
        fwrite($salida,"\xEF\xBB\xBF");
        fputcsv($salida,['Sede','Desde','Hasta','Plan','Comprados','Gratuitos','Otorgados'],';','"','');
        foreach ($filas as $fila) {
            fputcsv($salida,[$sede,$desde,$hasta,$fila['plan'],$fila['comprados'],$fila['gratuitos'],$fila['otorgados']],';','"','');
        }
        fputcsv($salida,[$sede,$desde,$hasta,'Total',...array_values($totales)],';','"','');
        fclose($salida);
    }
}
