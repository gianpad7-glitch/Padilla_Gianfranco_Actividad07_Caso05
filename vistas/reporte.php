<h1>Meses otorgados por plan · <?= $h($cuenta['sede']) ?></h1>
<form class="tarjeta" method="get" action="index.php">
<input type="hidden" name="accion" value="reporte"><input type="hidden" name="sede" value="<?= $h($sede) ?>">
<label>Desde <input type="date" name="desde" value="<?= $h($desde) ?>" required></label>
<label>Hasta <input type="date" name="hasta" value="<?= $h($hasta) ?>" required></label>
<button>Consultar</button> <button name="formato" value="csv">Exportar CSV</button></form>
<div class="tarjeta"><table><thead><tr><th>Plan</th><th>Comprados</th><th>Gratuitos</th><th>Otorgados</th></tr></thead><tbody>
<?php foreach ($filas as $fila): ?><tr><?php foreach ($fila as $valor): ?><td><?= $h($valor) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody><tfoot><tr><th>Total</th><?php foreach ($totales as $total): ?><th><?= $h($total) ?></th><?php endforeach; ?></tr></tfoot></table></div>
