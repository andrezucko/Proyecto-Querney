<?php
declare(strict_types=1);
require __DIR__ . '/funciones.php';

$d = require __DIR__ . '/datos.php';

/* Obtiene y valida el termino de busqueda */
$q = trim((string) ($_GET['q'] ?? ''));
if (!preg_match('/^.{0,60}$/su', $q)) {
    $q = '';
}

/* Filtra observaciones por titulo, comentarios o causas */
$observaciones = array_values(array_filter(
    $d['observaciones'],
    function (array $o) use ($q): bool {
        if ($q === '') {
            return true;
        }
        $pajar = $o['titulo'] . ' ' . implode(' ', $o['comentarios']) . ' ' . implode(' ', $o['causas']);
        return contiene($pajar, $q);
    }
));
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Observaciones</title>
  <link rel="stylesheet" href="style.css?v=4">
</head>
<body class="embed">

  <form class="buscador" method="get" action="observaciones.php">
    <label for="q" class="solo-lector">Buscar en las observaciones</label>
    <input id="q" type="search" name="q" value="<?= e($q) ?>" maxlength="60" placeholder="Buscar: basura, presupuesto, mosquitos...">
    <button type="submit">Buscar</button>
    <?php if ($q !== ''): ?><a class="limpiar" href="observaciones.php">Limpiar</a><?php endif; ?>
  </form>

  <?php if (!$observaciones): ?>
    <div class="card vacio">No hay observaciones que coincidan con "<?= e($q) ?>".</div>
  <?php else: ?>
    <div class="grid four sin-margen">
      <?php foreach ($observaciones as $n => $o): ?>
        <article class="card obs">
          <span class="num"><?= $n + 1 ?></span>
          <h3><?= e($o['titulo']) ?></h3>
          <h4>Comentarios</h4>
          <ul><?php foreach ($o['comentarios'] as $c): ?><li><?= e($c) ?></li><?php endforeach; ?></ul>
          <h4>Posibles causas</h4>
          <ul><?php foreach ($o['causas'] as $c): ?><li><?= e($c) ?></li><?php endforeach; ?></ul>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</body>
</html>
