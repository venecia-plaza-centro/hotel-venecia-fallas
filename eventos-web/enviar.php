<?php
// Envía las propuestas del formulario de colaboraciones a eventos@hotelvenecia.com a través de Resend.
// La clave de Resend NO va aquí ni en el repositorio: se lee del fichero eventos-clave.php que está
// dos carpetas por encima de esta, fuera de public_html (ver LEEME.md).
// Abrir enviar.php en el navegador dice si está preparado, sin enviar nada: {"listo":true,...}. Si no lo está,
// lo que salga en false es lo que falla: archivo (no encuentra eventos-clave.php), clave (no hay una re_... dentro),
// curl (PHP sin la extensión) o registro (no puede escribir en esa carpeta).

declare(strict_types=1);
ini_set('display_errors', '0');

const DESTINO = 'eventos@hotelvenecia.com';
const REMITE = 'Web de eventos <eventos-web@hotelvenecia.com>';
const TIPOS = ['Alojamiento', 'Eventos', 'Otra propuesta'];
const TOPE_PERSONA = 3;  // envíos por hora desde una misma conexión
const TOPE_DIA = 20;     // envíos al día en total: el cupo de Resend se comparte con las reservas de Fallas

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function salir(int $codigo, array $datos)
{
    http_response_code($codigo);
    echo json_encode($datos);
    exit;
}

function campo(array $datos, string $nombre, int $maximo, bool $variasLineas = false): string
{
    $valor = isset($datos[$nombre]) && is_string($datos[$nombre]) ? $datos[$nombre] : '';
    $fuera = $variasLineas ? '/[^\P{C}\n]/u' : '/\p{C}/u';
    $valor = trim((string) preg_replace($fuera, '', $valor));
    preg_match('/^.{0,' . $maximo . '}/su', $valor, $corte);
    return $corte[0] ?? '';
}

// Se busca hacia arriba (nunca en esta carpeta, que es pública), porque la ruta real cambia según el hosting.
$carpeta = dirname(__DIR__, 2);
$leido = false;
for ($sube = dirname(__DIR__), $i = 0; $i < 5 && $leido === false && $sube !== dirname($sube); $sube = dirname($sube), $i++) {
    foreach ([$sube, $sube . '/domains/hotelvenecia.com'] as $posible) {
        // Además del nombre exacto, se admite con un espacio, mayúsculas, otro guion o un .txt de más.
        $nombres = ['eventos-clave.php'];
        foreach ((array) @scandir($posible) as $n) {
            if (is_string($n) && strpos(preg_replace('/[^a-z]/', '', strtolower($n)), 'eventosclave') === 0) {
                $nombres[] = $n;
            }
        }
        foreach ($nombres as $n) {
            $leido = @file_get_contents($posible . '/' . $n);
            if ($leido !== false) {
                $carpeta = $posible;
                break 2;
            }
        }
    }
}
$contenido = (string) $leido;
$clave = preg_match('/re_[A-Za-z0-9_]{10,}/', $contenido, $hallada) ? $hallada[0] : '';
$registro = $carpeta . '/eventos-envios.json';

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($metodo === 'GET') {
    $estado = [
        'archivo' => $leido !== false,
        'clave' => $clave !== '',
        'curl' => function_exists('curl_init'),
        'registro' => is_writable($registro) || is_writable($carpeta),
    ];
    // Solo si no aparece el archivo: desde dónde se busca (sin el nombre de usuario del hosting).
    $pista = [];
    if ($leido === false) {
        $sinUsuario = function ($ruta) {
            return preg_replace('#/home/[^/:]+#', '~', (string) $ruta);
        };
        $vistos = @scandir($carpeta);
        $pista = [
            'web' => $sinUsuario(__DIR__),
            'limite' => $sinUsuario(ini_get('open_basedir')),
            'puede_listar' => $vistos !== false,
            'parecidos' => array_values(preg_grep('/clave|event/i', $vistos ?: [])),
            'total' => count($vistos ?: []),
        ];
    }
    salir(200, ['listo' => !in_array(false, $estado, true)] + $estado + $pista);
}
if ($metodo !== 'POST') {
    salir(405, ['ok' => false]);
}

// Solo se admite lo que llega desde la propia web.
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
$servidor = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
if ($origen !== '' && parse_url($origen, PHP_URL_HOST) !== $servidor) {
    salir(403, ['ok' => false]);
}
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
    salir(415, ['ok' => false]);
}

$datos = json_decode((string) file_get_contents('php://input', false, null, 0, 20000), true);
if (!is_array($datos)) {
    salir(400, ['ok' => false]);
}
// Campo trampa: una persona no lo ve, así que si viene relleno es un robot. Se le dice que sí y no se envía.
if (campo($datos, 'web', 200) !== '') {
    salir(200, ['ok' => true]);
}

$nombre = campo($datos, 'nombre', 100);
$email = campo($datos, 'email', 150);
$tipo = campo($datos, 'tipo', 40);
if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($tipo, TIPOS, true)
    || ($datos['acepto'] ?? false) !== true || (int) ($datos['ms'] ?? 0) < 2500) {
    salir(400, ['ok' => false]);
}
if ($clave === '') {
    error_log('Colaboraciones: falta la clave de Resend');
    salir(503, ['ok' => false]);
}

// Freno contra abusos. Solo se guarda la hora y una huella de la conexión, sin datos del formulario.
$ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? ''))[0]);
$huella = hash('sha256', $ip . $clave);
$f = @fopen($registro, 'c+');
if (!$f || !flock($f, LOCK_EX)) {
    error_log('Colaboraciones: no se puede escribir el registro de envíos');
    salir(500, ['ok' => false]);
}
$ahora = time();
$envios = json_decode((string) stream_get_contents($f), true);
$envios = array_values(array_filter(is_array($envios) ? $envios : [], function ($e) use ($ahora) {
    return $e[0] > $ahora - 86400;
}));
$suyos = array_filter($envios, function ($e) use ($ahora, $huella) {
    return $e[0] > $ahora - 3600 && $e[1] === $huella;
});
$lleno = count($envios) >= TOPE_DIA || count($suyos) >= TOPE_PERSONA;
if (!$lleno) {
    $envios[] = [$ahora, $huella];
}
ftruncate($f, 0);
rewind($f);
fwrite($f, json_encode($envios));
fclose($f);
if ($lleno) {
    salir(429, ['ok' => false]);
}

$lineas = ['Nueva propuesta de colaboración desde eventos.hotelvenecia.com', ''];
$opcionales = [
    'Nombre' => $nombre,
    'Email' => $email,
    'Teléfono' => campo($datos, 'tel', 40),
    'Tipo de colaboración' => $tipo,
    'Instagram' => campo($datos, 'instagram', 80),
    'TikTok' => campo($datos, 'tiktok', 80),
    'Fecha prevista' => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', campo($datos, 'fecha', 10), $d) ? "$d[3]/$d[2]/$d[1]" : '',
    'Idioma de la página' => campo($datos, 'idioma', 5),
];
foreach ($opcionales as $titulo => $valor) {
    if ($valor !== '') {
        $lineas[] = "$titulo: $valor";
    }
}
$info = campo($datos, 'info', 1000, true);
if ($info !== '') {
    array_push($lineas, '', 'Información adicional:', $info);
}

$envio = curl_init('https://api.resend.com/emails');
curl_setopt_array($envio, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $clave, 'Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode([
        'from' => REMITE,
        'to' => [DESTINO],
        'reply_to' => $email,
        'subject' => "Propuesta de colaboración · $tipo · $nombre",
        'text' => implode("\n", $lineas),
    ]),
]);
curl_exec($envio);
$estado = (int) curl_getinfo($envio, CURLINFO_RESPONSE_CODE);

if ($estado < 200 || $estado > 299) {
    error_log("Colaboraciones: Resend respondió $estado");
    salir(502, ['ok' => false]);
}
salir(200, ['ok' => true]);
