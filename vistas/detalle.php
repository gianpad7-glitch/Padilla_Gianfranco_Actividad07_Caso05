<h1>Expediente #<?= $h($s['id']) ?> · <?= $h($s['plan']) ?></h1>
<p><strong><?= $h($s['estado']) ?></strong> · Versión <?= $h($s['version']) ?> · Suscripción #<?= $h($s['suscripcion_id']) ?></p>
<p>Saldo vigente <strong><?= $h($s['saldo']) ?></strong> · Vigencia acumulada <strong><?= $h($s['vigencia']) ?> meses</strong></p>
<?php if ($resultado): ?>
<section class="tarjeta comprobante">
<h2>Comprobante #<?= $h($resultado['id']) ?> · <?= $resultado['bonos'] ? 'Con bono' : 'Tarifa normal' ?></h2>
<p>Recibo <?= $h($resultado['recibo']) ?> · <?= $h($resultado['plan']) ?> · <?= $h($resultado['fecha']) ?></p>
<table><thead><tr><th>Saldo inicial</th><th>Comprados</th><th>Gratuitos</th><th>Otorgados</th><th>Saldo final</th><th>Vigencia final</th></tr></thead>
<tbody><tr><?php foreach (['saldo_anterior','compra','bonos','otorgados','saldo_final','vigencia_final'] as $campo): ?>
<td><?= $h($resultado[$campo]) ?></td><?php endforeach; ?></tr></tbody></table>
<ul><?php foreach ($periodos as $p): ?>
<li><?= $h($p['tipo']) ?> · <?= $h($p['meses']) ?> meses · períodos <?= $h($p['desde']) ?> a <?= $h($p['hasta']) ?></li>
<?php endforeach; ?></ul>
</section>
<?php endif; ?>
<?php foreach ($revisiones as $rev): ?>
<section class="tarjeta"><h2>Versión enviada <?= $h($rev['version']) ?></h2>
<p>Recibo <strong><?= $h($rev['recibo']) ?></strong> · <?= $h($rev['compra']) ?> meses comprados · Versión de origen <?= $h($rev['version_origen']) ?></p>
<p><?= $h($rev['origen']) ?></p></section>
<?php endforeach; ?>
<?php if ($cuenta['rol']==='supervisor' && $s['estado']==='En revisión'): ?>
<section class="tarjeta"><h2>Decisión</h2>
<form method="post" action="index.php">
<?php $campos=['csrf'=>$csrf,'id'=>$s['id'],'version'=>$s['version'],'clave'=>bin2hex(random_bytes(16))]; require __DIR__.'/ocultos.php'; ?>
<label>Nota de confirmación <input name="nota" maxlength="150"></label><button name="accion" value="confirmar">Confirmar renovación</button>
<label>Motivo de devolución <input name="motivo" maxlength="150"></label><button name="accion" value="devolver">Devolver para corrección</button>
</form></section>
<?php elseif ($s['estado']==='Devuelta para corrección' && $cuenta['rol']==='operador' && (int)$s['autor_id']===(int)$cuenta['id']): ?>
<p><a href="?accion=corregir&amp;id=<?= $h($s['id']) ?>">Editar y reenviar</a></p>
<?php endif; ?>
<?php if ($resultado && $cuenta['rol']==='supervisor' && (int)$resultado['cuenta_id']===(int)$cuenta['id']): ?>
<details class="tarjeta"><summary>Comprobar reintento de esta confirmación</summary>
<form method="post" action="index.php">
<?php $campos=['csrf'=>$csrf,'id'=>$s['id'],'version'=>$resultado['version_revision'],'clave'=>$resultado['clave']]; require __DIR__.'/ocultos.php'; ?>
<label>Nota original <input name="nota" maxlength="150" value="<?= $h($resultado['nota']) ?>"></label>
<button name="accion" value="confirmar">Reenviar con la misma clave</button></form></details>
<?php endif; ?>
<section class="tarjeta"><h2>Historial</h2><ul>
<?php foreach ($historial as $m): ?><li><?= $h($m['fecha']) ?> · <?= $h($m['usuario']) ?> · <?= $h($m['accion']) ?> · <?= $h($m['detalle']) ?></li><?php endforeach; ?>
</ul></section>
