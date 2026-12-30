<h1>Expedientes de renovación</h1>
<?php if (!$cuenta): ?>
<form class="tarjeta ingreso" method="post" action="index.php">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<label>Usuario <input name="usuario" required autocomplete="username"></label>
<label>Contraseña <input type="password" name="password" required autocomplete="current-password"></label>
<button name="accion" value="entrar">Ingresar</button></form>
<?php else: ?>
<?php if ($cuenta['rol']==='auditoria'): ?><p><a href="?accion=reporte">Resumen y CSV</a></p><?php endif; ?>
<section class="tarjeta"><table><thead><tr><th>Expediente</th><th>Plan</th><th>Recibo</th><th>Estado</th><th>Versión</th></tr></thead><tbody>
<?php foreach ($expedientes as $e): ?>
<tr><td><a href="?accion=detalle&amp;id=<?= $h($e['id']) ?>">#<?= $h($e['id']) ?></a></td><td><?= $h($e['plan']) ?></td>
<td><?= $h($e['recibo']) ?></td><td><?= $h($e['estado']) ?></td><td><?= $h($e['version']) ?></td></tr>
<?php endforeach; ?></tbody></table></section>
<?php if ($cuenta['rol']==='operador'): ?>
<section class="tarjeta"><h2>Suscripciones de la sede</h2><ul>
<?php foreach ($suscripciones as $u): ?>
<li><a href="?accion=nuevo&amp;suscripcion=<?= $h($u['id']) ?>">Solicitar renovación de #<?= $h($u['id']) ?> · <?= $h($u['plan']) ?></a>
· Vigencia <?= $h($u['vigencia']) ?> · Saldo <?= $h($u['saldo']) ?></li>
<?php endforeach; ?></ul></section>
<?php endif; endif; ?>
