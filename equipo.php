<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/funciones.php';

const MAX_BYTES = 5 * 1024 * 1024;
const TIPOS_IMG = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
const CARPETA_IMG_COMENTARIOS = __DIR__ . '/fotos_comentarios';

$d = require __DIR__ . '/datos.php';
$tipos = $d['tipos'];

$token = $_SESSION['token'] ??= bin2hex(random_bytes(16));
$errores = [];
$viejo = ['nombre' => '', 'tipo' => 'cambio', 'mensaje' => '', 'anonimo' => false];

/* Guardar comentario (POST) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $viejo['anonimo'] = isset($_POST['anonimo']);
    // Si es anónimo, el nombre enviado se ignora por completo
    $viejo['nombre']  = $viejo['anonimo'] ? '' : trim((string) ($_POST['nombre'] ?? ''));
    $viejo['tipo']    = (string) ($_POST['tipo'] ?? '');
    $viejo['mensaje'] = trim((string) ($_POST['mensaje'] ?? ''));

    if (!hash_equals($token, (string) ($_POST['token'] ?? ''))) {
        $errores[] = 'La sesión expiró. Recarga la página e inténtalo de nuevo.';
    }
    if (!$viejo['anonimo'] && !preg_match('/^.{1,40}$/su', $viejo['nombre'])) {
        $errores[] = 'Escribe tu nombre (máximo 40 caracteres).';
    }
    if (!isset($tipos[$viejo['tipo']])) {
        $errores[] = 'Elige un tipo de comentario válido.';
    }
    if (!preg_match('/^.{5,300}$/su', $viejo['mensaje'])) {
        $errores[] = 'El mensaje debe tener entre 5 y 300 caracteres.';
    }

    /* Imagen opcional */
    $f = $_FILES['imagen'] ?? null;
    $ext = null;
    $hayImagen = $f && $f['error'] !== UPLOAD_ERR_NO_FILE;
    if ($hayImagen) {
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $errores[] = 'No se pudo subir la imagen (máximo 5 MB).';
        } elseif ($f['size'] > MAX_BYTES) {
            $errores[] = 'La imagen pesa más de 5 MB.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            $ext = TIPOS_IMG[$mime] ?? null;
            if ($ext === null || @getimagesize($f['tmp_name']) === false) {
                $errores[] = 'Formato de imagen no válido. Usa JPG, PNG, WEBP o GIF.';
            }
        }
    }

    $archivoImg = null;
    if (!$errores && $hayImagen) {
        if (!is_dir(CARPETA_IMG_COMENTARIOS)) {
            @mkdir(CARPETA_IMG_COMENTARIOS, 0755, true);
        }
        $archivoImg = bin2hex(random_bytes(8)) . '.' . $ext;
        if (!@move_uploaded_file($f['tmp_name'], CARPETA_IMG_COMENTARIOS . '/' . $archivoImg)) {
            $archivoImg = null;
            $errores[] = 'No se pudo guardar la imagen. Revisa los permisos de escritura de la carpeta fotos_comentarios/.';
        }
    }

    if (!$errores) {
        $nuevo = [
            'nombre'  => $viejo['anonimo'] ? 'Anónimo' : $viejo['nombre'],
            'tipo'    => $viejo['tipo'],
            'mensaje' => $viejo['mensaje'],
            'fecha'   => date('d/m/Y H:i'),
        ];
        if ($archivoImg !== null) {
            $nuevo['imagen'] = $archivoImg;
        }
        $ok = guardar_comentario($nuevo);
        if (!$ok && $archivoImg !== null) {
            @unlink(CARPETA_IMG_COMENTARIOS . '/' . $archivoImg);
        }
        if ($ok) {
            $_SESSION['flash'] = 'Comentario guardado. ¡Gracias!';
            header('Location: equipo.php');
            exit;
        }
        $errores[] = 'No se pudo guardar. Revisa los permisos de escritura de la carpeta.';
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$comentarios = leer_comentarios();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Cambios del equipo</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="embed">

  <?php if ($flash): ?><div class="aviso ok" role="status"><?= e((string) $flash) ?></div><?php endif; ?>
  <?php if ($errores): ?>
    <div class="aviso error" role="alert">
      <ul><?php foreach ($errores as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <div class="grid two sin-margen">
    <form class="card formulario" method="post" action="equipo.php" enctype="multipart/form-data">
      <h3>Nuevo comentario</h3>
      <input type="hidden" name="token" value="<?= e($token) ?>">

      <div id="campo-nombre"<?= $viejo['anonimo'] ? ' hidden' : '' ?>>
        <label for="nombre">Nombre</label>
        <input id="nombre" name="nombre" type="text" maxlength="40" value="<?= e($viejo['nombre']) ?>"<?= $viejo['anonimo'] ? ' disabled' : ' required' ?>>
      </div>

      <label class="check" for="anonimo">
        <input id="anonimo" name="anonimo" type="checkbox" value="1"<?= $viejo['anonimo'] ? ' checked' : '' ?>>
        Publicar como anónimo
      </label>

      <label for="tipo">Tipo</label>
      <select id="tipo" name="tipo">
        <?php foreach ($tipos as $clave => $nombre): ?>
          <option value="<?= e($clave) ?>"<?= $viejo['tipo'] === $clave ? ' selected' : '' ?>><?= e($nombre) ?></option>
        <?php endforeach; ?>
      </select>

      <label for="mensaje">Mensaje <small>(máx. 300)</small></label>
      <textarea id="mensaje" name="mensaje" rows="5" maxlength="300" required><?= e($viejo['mensaje']) ?></textarea>

      <label for="imagen">Imagen <small>(opcional · JPG, PNG, WEBP o GIF · máx. 5 MB)</small></label>
      <input id="imagen" name="imagen" type="file" accept="image/jpeg,image/png,image/webp,image/gif">

      <button type="submit">Guardar comentario</button>
    </form>

    <div class="card">
      <h3>Comentarios guardados (<?= count($comentarios) ?>)</h3>
      <?php if (!$comentarios): ?>
        <p class="note">Aún no hay comentarios.</p>
      <?php else: ?>
        <ul class="lista-comentarios">
          <?php foreach ($comentarios as $c): ?>
            <li>
              <span class="badge <?= e((string) ($c['tipo'] ?? '')) ?>"><?= e($tipos[$c['tipo'] ?? ''] ?? 'Nota') ?></span>
              <strong><?= e((string) ($c['nombre'] ?? '')) ?></strong>
              <time><?= e((string) ($c['fecha'] ?? '')) ?></time>
              <p><?= nl2br(e((string) ($c['mensaje'] ?? ''))) ?></p>
              <?php if (!empty($c['imagen'])): $img = basename((string) $c['imagen']); ?>
                <a class="img-comentario" href="fotos_comentarios/<?= e($img) ?>" target="_blank" rel="noopener">
                  <img src="fotos_comentarios/<?= e($img) ?>" alt="Imagen adjunta al comentario de <?= e((string) ($c['nombre'] ?? '')) ?>" loading="lazy">
                </a>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>

<script>
(function () {
  var chk = document.getElementById('anonimo');
  var campo = document.getElementById('campo-nombre');
  var inp = document.getElementById('nombre');
  function sync() {
    var anon = chk.checked;
    campo.hidden = anon;
    inp.disabled = anon;       // un campo deshabilitado no se envía
    inp.required = !anon;
    if (anon) inp.value = '';  // no se conserva nada del nombre
  }
  chk.addEventListener('change', sync);
  sync();
})();
</script>
</body>
</html>