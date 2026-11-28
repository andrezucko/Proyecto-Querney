<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/funciones.php';

const MAX_BYTES = 5 * 1024 * 1024;
const TIPOS_IMG = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

$token = $_SESSION['token'] ??= bin2hex(random_bytes(16));
$errores = [];
$viejo = ['descripcion' => ''];

/* Procesa la subida de una nueva foto al album */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $viejo['descripcion'] = trim((string) ($_POST['descripcion'] ?? ''));
    $f = $_FILES['foto'] ?? null;

    if (!hash_equals($token, (string) ($_POST['token'] ?? ''))) {
        $errores[] = 'La sesion expiro. Recarga la pagina e intentalo de nuevo.';
    }
    if (!preg_match('/^.{3,150}$/su', $viejo['descripcion'])) {
        $errores[] = 'La descripcion debe tener entre 3 y 150 caracteres.';
    }

    $ext = null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        $errores[] = 'Selecciona una imagen (maximo 5 MB).';
    } elseif ($f['size'] > MAX_BYTES) {
        $errores[] = 'La imagen pesa mas de 5 MB.';
    } else {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $ext = TIPOS_IMG[$mime] ?? null;
        if ($ext === null || @getimagesize($f['tmp_name']) === false) {
            $errores[] = 'Formato no valido. Usa JPG, PNG, WEBP o GIF.';
        }
    }

    if (!$errores) {
        if (!is_dir(CARPETA_FOTOS)) {
            @mkdir(CARPETA_FOTOS, 0755, true);
        }
        $nombre = bin2hex(random_bytes(8)) . '.' . $ext;
        if (@move_uploaded_file($f['tmp_name'], CARPETA_FOTOS . '/' . $nombre)
            && guardar_foto(['archivo' => $nombre, 'descripcion' => $viejo['descripcion'], 'fecha' => date('d/m/Y H:i')])) {
            $_SESSION['flash'] = 'Foto agregada al album.';
            header('Location: album.php');
            exit;
        }
        $errores[] = 'No se pudo guardar. Revisa los permisos de escritura de la carpeta fotos/.';
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$fotos = leer_album();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Album</title>
  <link rel="stylesheet" href="style.css?v=4">
</head>
<body class="embed">

  <?php if ($flash): ?><div class="aviso ok" role="status"><?= e((string) $flash) ?></div><?php endif; ?>
  <?php if ($errores): ?>
    <div class="aviso error" role="alert">
      <ul><?php foreach ($errores as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form class="card formulario" method="post" action="album.php" enctype="multipart/form-data" style="margin-bottom:1rem">
    <h3>Agregar foto</h3>
    <input type="hidden" name="token" value="<?= e($token) ?>">

    <label for="foto">Imagen <small>(JPG, PNG, WEBP o GIF · max. 5 MB)</small></label>
    <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp,image/gif" required>

    <label for="descripcion">Descripcion <small>(max. 150)</small></label>
    <input id="descripcion" name="descripcion" type="text" maxlength="150" value="<?= e($viejo['descripcion']) ?>" required>

    <button type="submit">Subir foto</button>
  </form>

  <?php if (!$fotos): ?>
    <div class="card vacio">Aun no hay fotos en el album.</div>
  <?php else: ?>
    <div class="album">
      <?php foreach ($fotos as $ft): $arch = basename((string) ($ft['archivo'] ?? '')); ?>
        <figure class="card foto">
          <a href="fotos/<?= e($arch) ?>" target="_blank" rel="noopener">
            <img src="fotos/<?= e($arch) ?>" alt="<?= e((string) ($ft['descripcion'] ?? '')) ?>" loading="lazy">
          </a>
          <figcaption>
            <?= e((string) ($ft['descripcion'] ?? '')) ?>
            <small><?= e((string) ($ft['fecha'] ?? '')) ?></small>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</body>
</html>
