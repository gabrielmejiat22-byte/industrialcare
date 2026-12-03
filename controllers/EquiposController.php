<?php
/**
 * EquiposController - Gestión de maquinaria (CRUD) y ficha con código QR.
 *
 * Rutas (todas exigen sesión iniciada):
 *   GET  equipos                     listado con filtros        (todos los roles)
 *   GET  equipos/ver/<id>            ficha técnica + QR         (todos los roles)
 *   GET  equipos/movil/<codigo_qr>   vista móvil del QR         (todos los roles)
 *   GET/POST equipos/crear           alta                       (Administrador, Supervisor)
 *   GET/POST equipos/editar/<id>     edición                    (Administrador, Supervisor)
 *   POST equipos/desactivar/<id>     baja lógica                (Administrador, Supervisor)
 *   POST equipos/reactivar/<id>      reactivar                  (Administrador, Supervisor)
 */
declare(strict_types=1);

final class EquiposController extends Controller
{
    private const POR_PAGINA = 15;

    private Equipo $equipos;
    private Area $areas;

    public function __construct()
    {
        $this->requerirLogin();          // Ninguna ruta de equipos es pública
        $this->equipos = new Equipo();
        $this->areas   = new Area();
    }

    // ---- Listado ----------------------------------------------------------------

    public function index(): void
    {
        $estados  = $this->equipos->estadosPermitidos();
        $filtros  = $this->leerFiltros($estados);
        $total    = $this->equipos->contar($filtros);
        $paginas  = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina   = min($paginas, max(1, (int) ($_GET['pagina'] ?? 1)));

        $this->vista('equipos/index', [
            'lista'          => $this->equipos->listar($filtros, $pagina, self::POR_PAGINA),
            'areas'          => $this->areas->todas(),
            'estados'        => $estados,
            'filtros'        => $filtros,
            'total'          => $total,
            'pagina'         => $pagina,
            'paginas'        => $paginas,
            'puedeGestionar' => puede_gestionar(),
        ]);
    }

    private function leerFiltros(array $estados): array
    {
        $estado = (string) ($_GET['estado'] ?? '');
        $activo = (string) ($_GET['activo'] ?? '1');
        return [
            'id_area' => max(0, (int) ($_GET['id_area'] ?? 0)),
            'estado'  => in_array($estado, $estados, true) ? $estado : '',
            'activo'  => in_array($activo, ['1', '0', 'todos'], true) ? $activo : '1',
            'q'       => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60),
        ];
    }

// ---- Ficha técnica + QR -----------------------------------------------------

    public function ver(string $id = ''): void
    {
        $equipo = $this->cargarEquipo($id);
        $urlQr  = $this->urlBase() . '/equipos/movil/' . $equipo['codigo_qr'];
        $host   = strtolower((string) parse_url($urlQr, PHP_URL_HOST));

        $this->vista('equipos/ver', [
            'equipo'         => $equipo,
            'historial'      => $this->equipos->historial((int) $equipo['id_equipo']),
            'urlQr'          => $urlQr,
            'qrEsLocal'      => in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true),
            'puedeGestionar' => puede_gestionar(),
        ]);
    }

    /** Página a la que lleva el QR: una vista móvil que consume el Web Service api/equipo.php. */
    public function movil(string $codigo = ''): void
    {
        if (!preg_match('/^[A-Za-z0-9_-]{4,64}$/', $codigo)) {
            throw new RutaNoEncontrada();
        }
        $this->vista('equipos/movil', ['codigo' => $codigo]);
    }

    // ---- Alta -----------------------------------------------------------------------

    public function crear(): void
    {
        $this->requerirRol('Administrador', 'Supervisor');
        $estados = $this->equipos->estadosPermitidos();
        $datos   = $this->datosVacios($estados);
        $errores = [];

        if ($this->esPost()) {
            $this->exigirCsrf('equipos/crear');
            [$datos, $errores] = $this->validar($_POST, $estados, null);

            if (!$errores) {
                try {
                    $id = $this->equipos->crear($datos);
                    Sesion::flash('exito', 'Equipo registrado. Se generó su código QR.');
                    $this->redirigir('equipos/ver/' . $id);
                } catch (PDOException $e) {
                    $errores = $this->errorDeBaseDeDatos($e);
                }
            }
        }

        $this->mostrarFormulario('Nuevo equipo', url('equipos/crear'), $datos, $errores, $estados);
    }

    // ---- Edición --------------------------------------------------------------------

    public function editar(string $id = ''): void
    {
        $this->requerirRol('Administrador', 'Supervisor');
        $equipo  = $this->cargarEquipo($id);
        $estados = $this->equipos->estadosPermitidos();
        $datos   = $equipo;
        $errores = [];

        if ($this->esPost()) {
            $this->exigirCsrf('equipos/editar/' . $equipo['id_equipo']);
            [$datos, $errores] = $this->validar($_POST, $estados, (int) $equipo['id_equipo']);

            if (!$errores) {
                try {
                    $this->equipos->actualizar((int) $equipo['id_equipo'], $datos);
                    Sesion::flash('exito', 'Cambios guardados.');
                    $this->redirigir('equipos/ver/' . $equipo['id_equipo']);
                } catch (PDOException $e) {
                    $errores = $this->errorDeBaseDeDatos($e);
                }
            }
        }

        $this->mostrarFormulario('Editar equipo', url('equipos/editar/' . $equipo['id_equipo']), $datos, $errores, $estados, $equipo);
    }

    // ---- Baja lógica / reactivación (solo POST) ------------------------------------

    public function desactivar(string $id = ''): void
    {
        $this->cambiarActivo($id, false, 'El equipo se dio de baja. Su historial se conserva.');
    }

    public function reactivar(string $id = ''): void
    {
        $this->cambiarActivo($id, true, 'El equipo se reactivó.');
    }

    private function cambiarActivo(string $id, bool $activo, string $mensaje): void
    {
        $this->requerirRol('Administrador', 'Supervisor');
        $equipo = $this->cargarEquipo($id);
        if (!$this->esPost()) {
            $this->redirigir('equipos/ver/' . $equipo['id_equipo']);
        }
        $this->exigirCsrf('equipos/ver/' . $equipo['id_equipo']);

        $this->equipos->cambiarActivo((int) $equipo['id_equipo'], $activo);
        Sesion::flash('exito', $mensaje);
        $this->redirigir('equipos/ver/' . $equipo['id_equipo']);
    }

    // ---- Apoyo ---------------------------------------------------------------------

    private function cargarEquipo(string $id): array
    {
        if (!ctype_digit($id) || strlen($id) > 10) {
            throw new RutaNoEncontrada();
        }
        $equipo = $this->equipos->obtener((int) $id);
        if ($equipo === null) {
            throw new RutaNoEncontrada();
        }
        return $equipo;
    }

    private function datosVacios(array $estados): array
    {
        $estadoInicial = $estados[0] ?? '';
        foreach ($estados as $e) {
            if (clase_estado($e) === 'estado--ok') {
                $estadoInicial = $e;
                break;
            }
        }
        return ['id_area' => 0, 'codigo_interno' => '', 'nombre' => '', 'marca' => '', 'modelo' => '',
                'numero_serie' => '', 'fecha_adquisicion' => '', 'estado' => $estadoInicial, 'descripcion' => ''];
    }

    private function mostrarFormulario(string $titulo, string $accion, array $datos, array $errores, array $estados, ?array $equipo = null): void
    {
        $limites = [];
        foreach (['nombre', 'codigo_interno', 'marca', 'modelo', 'numero_serie', 'descripcion'] as $campo) {
            $limites[$campo] = $this->equipos->limite($campo);
        }
        $this->vista('equipos/form', [
            'tituloPagina' => $titulo,
            'accion'       => $accion,
            'datos'        => $datos,
            'errores'      => $errores,
            'estados'      => $estados,
            'areas'        => $this->areas->todas(),
            'limites'      => $limites,
            'equipo'       => $equipo,
        ]);
    }

    /**
     * Validación del lado del servidor. Devuelve [datos limpios, errores por campo].
     * Los campos opcionales vacíos se guardan como NULL.
     */
    private function validar(array $post, array $estados, ?int $idActual): array
    {
        $texto = fn(string $k): string => trim((string) ($post[$k] ?? ''));
        $datos = [
            'id_area'           => (int) ($post['id_area'] ?? 0),
            'codigo_interno'    => $texto('codigo_interno'),
            'nombre'            => $texto('nombre'),
            'marca'             => $texto('marca'),
            'modelo'            => $texto('modelo'),
            'numero_serie'      => $texto('numero_serie'),
            'fecha_adquisicion' => $texto('fecha_adquisicion'),
            'estado'            => $texto('estado'),
            'descripcion'       => $texto('descripcion'),
        ];
        $errores = [];

        // Área: debe existir en la tabla `areas`
        $idsAreas = array_map(fn($a) => (int) $a['id_area'], $this->areas->todas());
        if (!in_array($datos['id_area'], $idsAreas, true)) {
            $errores['id_area'] = 'Elige un área de la lista.';
        }

        // Código interno: obligatorio, formato simple y único
        if ($datos['codigo_interno'] === '') {
            $errores['codigo_interno'] = 'Escribe el código interno del equipo.';
        } elseif (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $datos['codigo_interno'])) {
            $errores['codigo_interno'] = 'Usa solo letras, números, punto, guion y guion bajo (sin espacios).';
        } elseif ($this->equipos->existeCodigoInterno($datos['codigo_interno'], $idActual)) {
            $errores['codigo_interno'] = 'Ya existe otro equipo con ese código interno.';
        }

        if ($datos['nombre'] === '') {
            $errores['nombre'] = 'Escribe el nombre del equipo.';
        }

        // Longitudes
        foreach (['nombre', 'codigo_interno', 'marca', 'modelo', 'numero_serie', 'descripcion'] as $campo) {
            $max = $this->equipos->limite($campo);
            if (!isset($errores[$campo]) && mb_strlen($datos[$campo]) > $max) {
                $errores[$campo] = "Máximo $max caracteres.";
            }
        }

        // Fecha de adquisición: opcional, válida y no futura
        if ($datos['fecha_adquisicion'] !== '') {
            $fecha = DateTime::createFromFormat('!Y-m-d', $datos['fecha_adquisicion']);
            if (!$fecha || $fecha->format('Y-m-d') !== $datos['fecha_adquisicion']) {
                $errores['fecha_adquisicion'] = 'Fecha no válida.';
            } elseif ($fecha > new DateTime('today')) {
                $errores['fecha_adquisicion'] = 'La fecha de adquisición no puede ser futura.';
            }
        }

        if (!in_array($datos['estado'], $estados, true)) {
            $errores['estado'] = 'Elige un estado de la lista.';
        }

        // Opcionales vacíos -> NULL
        foreach (['marca', 'modelo', 'numero_serie', 'fecha_adquisicion', 'descripcion'] as $campo) {
            if ($datos[$campo] === '') {
                $datos[$campo] = null;
            }
        }

        return [$datos, $errores];
    }

    /** Traduce un error de MariaDB a un mensaje para el formulario (o lo relanza si es otro). */
    private function errorDeBaseDeDatos(PDOException $e): array
    {
        if (($e->errorInfo[1] ?? 0) === 1062) {
            return ['codigo_interno' => 'Ya existe un equipo con ese código interno o número de serie.'];
        }
        throw $e;
    }

    /**
     * Dirección base que se codifica en el QR. Si defines APP_URL en .env se usa tal cual
     * (necesario para que un celular alcance tu servidor: ver instrucciones). Si no, se usa
     * la dirección con la que estás entrando ahora.
     */
    private function urlBase(): string
    {
        $configurada = Entorno::obtener('APP_URL');
        if ($configurada !== null && preg_match('#^https?://[^\s]+$#i', $configurada)) {
            return rtrim($configurada, '/');
        }
        $https  = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $host   = preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $_SERVER['HTTP_HOST'] ?? '') ? $_SERVER['HTTP_HOST'] : 'localhost';
        return ($https ? 'https://' : 'http://') . $host . BASE_URL;
    }
}
