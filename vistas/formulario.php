<h1><?= $s ? 'Corregir expediente #'.$h($s['id']) : 'Solicitar renovación' ?> · <?= $h($suscripcion['plan']) ?></h1>
<p>Suscripción #<?= $h($suscripcion['id']) ?> · Saldo <?= $h($suscripcion['saldo']) ?> · Vigencia <?= $h($suscripcion['vigencia']) ?></p>
<form class="tarjeta ingreso" method="post" action="index.php">
<?php $campos=['csrf'=>$csrf,'id'=>$s['id'] ?? 0,'version'=>$s['version'] ?? 0,'suscripcion'=>$suscripcion['id']]; require __DIR__.'/ocultos.php'; ?>
<label>Recibo <input name="recibo" maxlength="32" required value="<?= $h($revision['recibo'] ?? '') ?>"></label>
<label>Meses comprados <input type="number" name="meses" min="1" max="24" step="1" required value="<?= $h($revision['compra'] ?? '') ?>"></label>
<label>Datos de origen <textarea name="origen" maxlength="180" required><?= $h($revision['origen'] ?? '') ?></textarea></label>
<button name="accion" value="enviar">Enviar a revisión</button></form>
