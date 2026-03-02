<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: index.php');
  exit;
}

$nombre = trim($_POST['nombre'] ?? '');
$apellido = trim($_POST['apellido'] ?? '');
$correo = trim($_POST['correo'] ?? '');
$comentarios = trim($_POST['comentarios'] ?? '');

// Valores seguros para render en HTML
$safe_nombre = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
$safe_apellido = htmlspecialchars($apellido, ENT_QUOTES, 'UTF-8');
$safe_correo = htmlspecialchars($correo, ENT_QUOTES, 'UTF-8');
$safe_comentarios = nl2br(htmlspecialchars($comentarios, ENT_QUOTES, 'UTF-8'));

// Preparar correo
// -- Cambia estas direcciones por las tuyas antes de usar en producción
$to = 'odilabalbi1992@gmail.com';
$from = $safe_correo;

$subject = "Nuevo contacto desde el formulario: $safe_nombre $safe_apellido";
$body = "Has recibido un nuevo mensaje desde el formulario de contacto:\n\n";
$body .= "Nombre: $nombre\n";
$body .= "Apellido: $apellido\n";
$body .= "Correo: $correo\n\n";
$body .= "Comentarios:\n$comentarios\n";

$headers = "From: $from\r\n";
if (!empty($correo)) {
  $headers .= "Reply-To: $correo\r\n";
}

// Cargar variables de entorno desde .env (opcional) si phpdotenv está instalado
$result_message = '';

$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
  require_once $autoload;
  if (class_exists(\Dotenv\Dotenv::class)) {
    try {
      \Dotenv\Dotenv::createImmutable(__DIR__)->safeLoad();
    } catch (\Throwable $e) {
      // ignore dotenv load errors and continue with getenv/fallbacks
    }
  }
}

// Intentar enviar el correo usando PHPMailer (recomendado)
// Configuración SMTP: reemplazar con tus credenciales o usar variables de entorno
$smtpHost = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
$smtpPort = getenv('SMTP_PORT') ?: 587;
$smtpUser = getenv('SMTP_USER') ?: '';
$smtpPass = getenv('SMTP_PASS') ?: '';
$smtpSecure = getenv('SMTP_SECURE') ?: 'tls'; // 'tls' o 'ssl'

// Si no se cargaron las variables de entorno automáticamente, intentar leer .env manualmente
if (empty($smtpUser)) {
  $envPath = __DIR__ . '/.env';
  if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
      $line = trim($line);
      if ($line === '' || strpos($line, '#') === 0) continue;
      if (strpos($line, '=') === false) continue;
      list($key, $value) = array_map('trim', explode('=', $line, 2));
      // eliminar comillas
      $value = preg_replace('/^\"|\"$|^\'|\'$/', '', $value);
      putenv("$key=$value");
      $_ENV[$key] = $value;
    }
    // recargar desde getenv
    $smtpHost = getenv('SMTP_HOST') ?: $smtpHost;
    $smtpPort = getenv('SMTP_PORT') ?: $smtpPort;
    $smtpUser = getenv('SMTP_USER') ?: $smtpUser;
    $smtpPass = getenv('SMTP_PASS') ?: $smtpPass;
    $smtpSecure = getenv('SMTP_SECURE') ?: $smtpSecure;
  }
}

// Añadir info de diagnóstico sin mostrar la contraseña
$diag = 'SMTP_USER_set:' . (!empty($smtpUser) ? 'yes' : 'no') . '; SMTP_PORT:' . $smtpPort . '; SMTPSecure:' . $smtpSecure;


// Intentar cargar autoload de Composer (para PHPMailer si no se cargó antes)
if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
  if (!file_exists($autoload)) {
    $result_message = 'PHPMailer no está instalado. Ejecuta: composer require phpmailer/phpmailer';
  } else {
    require_once $autoload;
  }
}
if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
  // no podemos continuar sin PHPMailer
  if ($result_message === '') {
    $result_message = 'PHPMailer no está instalado. Ejecuta: composer require phpmailer/phpmailer';
  }
} else {
  try {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $smtpHost;
    // Si se proporcionaron credenciales, usar autenticación
    if (!empty($smtpUser)) {
      $mail->SMTPAuth = true;
      $mail->Username = $smtpUser;
      $mail->Password = $smtpPass;
    } else {
      $mail->SMTPAuth = false;
    }
    // Preferir constante de PHPMailer para STARTTLS si está disponible
    if (defined('PHPMailer\\PHPMailer\\PHPMailer::ENCRYPTION_STARTTLS')) {
      $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    } else {
      $mail->SMTPSecure = $smtpSecure;
    }
    $mail->Port = (int) $smtpPort;

    // (Producción) no desactivar verificación de certificados aquí.

    // From: si tienes credenciales SMTP es preferible usar el usuario autenticado
    if (!empty($smtpUser)) {
      $mail->setFrom($smtpUser, 'Contacto sitio');
    } else {
      // Fallback seguro: no usar el email del usuario como FROM cuando no hay autenticación SMTP
      $mail->setFrom('no-reply@example.com', 'Contacto sitio');
    }

    // Destinatario
    $mail->addAddress($to);

    // Reply-To si el email es válido
    if (filter_var($correo, FILTER_VALIDATE_EMAIL)) {
      $mail->addReplyTo($correo, "$safe_nombre $safe_apellido");
    }

    $mail->Subject = $subject;
    $mail->Body = $body;
    $mail->AltBody = strip_tags(str_replace(['\n','\r'], "\n", $body));
    $mail->isHTML(false);

    $mail->send();
    $result_message = 'Correo enviado correctamente.';
  } catch (Exception $e) {
    $err = $mail->ErrorInfo ?: $e->getMessage();
    $result_message = 'No se pudo enviar el correo. Error: ' . $err;
  }
}

?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Bootstrap demo</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-LN+7fdVzj6u52u30Kp6M/trliBMCMKTyK833zpbD+pXdCLuTusPj697FH4R/5mcr" crossorigin="anonymous">
</head>

<body style="background-color:#1B3C53 ;">
  <main class="row">
    <h1 class="text-center text-warning">Gracias por tu contacto <?= $nombre ?></h1>
     <h2 class="text-center text-warning">Resultado: <?= $result_message ?></h2>

    <a href="index.php" class="btn btn-warning mx-auto col-3">Volver</a>
  </main>

