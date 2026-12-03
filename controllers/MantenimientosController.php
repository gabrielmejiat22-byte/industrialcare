<?php
/**
 * MantenimientosController - Gestión de órdenes de mantenimiento preventivo y correctivo.
 */
declare(strict_types=1);

final class MantenimientosController extends Controller
{
    private const POR_PAGINA = 15;
    private Mantenimiento $mantenimientos;

    public function __construct()
    {
        $this->requerirLogin();
        $this->mantenimientos = new Mantenimiento();
    }

    public function index(): void
    {
        $estados     = $this->mantenimientos->estadosPermitidos();
        $tipos       = $this->mantenimientos->tiposPermitidos();
        $prioridades = $this->mantenimientos->prioridadesPermitidas();

        $filtros = [
            'estado'     => in_array($_GET['estado'] ?? '', $estados, true) ? $_GET['estado'] : '',
            'tipo'       => in_array($_GET['tipo'] ?? '', $tipos, true) ? $_GET['tipo'] : '',
            'prioridad'  => in_array($_GET['prioridad'] ?? '', $prioridades, true) ? $_GET['prioridad'] : '',
            'id_tecnico' => max(0, (int) ($_GET['id_tecnico'] ?? 0)),
            'q'          => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60),
        ];

        $total   = $this->mantenimientos->contar($filtros);
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina  = min($paginas, max(1, (int) ($_GET['pagina'] ?? 1)));

        $this->vista('mantenimientos/index', [
            'lista'          => $this->mantenimientos->listar($filtros, $pagina, self::POR_PAGINA),
            'tecnicos'       => $this->mantenimientos->tecnicosActivos(),
            'estados'        => $estados,
            'tipos'          => $tipos,
            'prioridades'    => $prioridades,
            'filtros'        => $filtros,
            'total'          => $total,
            'pagina'         => $pagina,
            'paginas'        => $paginas,
            'puedeGestionar' => puede_gestionar(),
        ]);
    }

    public function ver(string $id = ''): void
    {
        $orden = $this->cargarOrden($id);
        $this->vista('mantenimientos/ver', [
            'orden'          => $orden,
            'puedeGestionar' => puede_gestionar(),
        ]);
    }

    public function crear(): void
    {
        $this->requerirRol('Administrador', 'Supervisor');

        $tipos       = $this->mantenimientos->tiposPermitidos();
        $prioridades = $this->mantenimientos->prioridadesPermitidas();
        $datos       = [
            'id_equipo'         => (int) ($_GET['id_equipo'] ?? 0),
            'id_tecnico'        => 0,
            'tipo'              => 'Preventivo',
            'prioridad'         => 'Media',
            'descripcion_falla' => '',
            'fecha_programada'  => date('Y-m-d'),
            'costo'             => '0.00',
        ];
        $errores = [];

        if ($this->esPost()) {
            $this->exigirCsrf('mantenimientos/crear');
            [$datos, $errores] = $this->validarCreacion($_POST, $tipos, $prioridades);

            if (!$errores) {
                $id = $this->mantenimientos->crear($datos);
                Sesion::flash('exito', 'Orden de mantenimiento registrada correctamente.');
                $this->redirigir('mantenimientos/ver/' . $id);
            }
        }

        $this->vista('mantenimientos/form', [
            'tituloPagina' => 'Nueva orden de mantenimiento',
            'accion'       => url('mantenimientos/crear'),
            'esEdicion'    => false,
            'datos'        => $datos,
            'errores'      => $errores,
            'equipos'      => $this->mantenimientos->equiposActivos(),
            'tecnicos'     => $this->mantenimientos->tecnicosActivos(),
            'tipos'        => $tipos,
            'prioridades'  => $prioridades,
            'estados'      => $this->mantenimientos->estadosPermitidos(),
        ]);
    }

    public function editar(string $id = ''): void
    {
        $orden       = $this->cargarOrden($id);
        $tipos       = $this->mantenimientos->tiposPermitidos();
        $prioridades = $this->mantenimientos->prioridadesPermitidas();
        $estados     = $this->mantenimientos->estadosPermitidos();
        $datos       = $orden;
        $errores     = [];

        if ($this->esPost()) {
            $this->exigirCsrf('mantenimientos/editar/' . $orden['id_mantenimiento']);
            [$datos, $errores] = $this->validarEdicion($_POST, $orden, $tipos, $prioridades, $estados);

            if (!$errores) {
                $this->mantenimientos->actualizar((int) $orden['id_mantenimiento'], $datos);
                Sesion::flash('exito', 'Orden de mantenimiento actualizada.');
                $this->redirigir('mantenimientos/ver/' . $orden['id_mantenimiento']);
            }
        }

        $this->vista('mantenimientos/form', [
            'tituloPagina' => 'Atender / Editar orden #' . $orden['id_mantenimiento'],
            'accion'       => url('mantenimientos/editar/' . $orden['id_mantenimiento']),
            'esEdicion'    => true,
            'orden'        => $orden,
            'datos'        => $datos,
            'errores'      => $errores,
            'equipos'      => $this->mantenimientos->equiposActivos(),
            'tecnicos'     => $this->mantenimientos->tecnicosActivos(),
            'tipos'        => $tipos,
            'prioridades'  => $prioridades,
            'estados'      => $estados,
        ]);
    }

    private function cargarOrden(string $id): array
    {
        if (!ctype_digit($id) || strlen($id) > 10) {
            throw new RutaNoEncontrada();
        }
        $orden = $this->mantenimientos->obtener((int) $id);
        if ($orden === null) {
            throw new RutaNoEncontrada();
        }
        return $orden;
    }

    private function validarCreacion(array $post, array $tipos, array $prioridades): array
    {
        $datos = [
            'id_equipo'         => (int) ($post['id_equipo'] ?? 0),
            'id_tecnico'        => !empty($post['id_tecnico']) ? (int) $post['id_tecnico'] : null,
            'tipo'              => trim((string) ($post['tipo'] ?? '')),
            'prioridad'         => trim((string) ($post['prioridad'] ?? '')),
            'descripcion_falla' => trim((string) ($post['descripcion_falla'] ?? '')),
            'fecha_programada'  => trim((string) ($post['fecha_programada'] ?? '')),
            'costo'             => max(0, (float) ($post['costo'] ?? 0)),
        ];
        $errores = [];

        if ($datos['id_equipo'] <= 0) {
            $errores['id_equipo'] = 'Selecciona el equipo a intervenir.';
        }
        if (!in_array($datos['tipo'], $tipos, true)) {
            $errores['tipo'] = 'Tipo de mantenimiento inválido.';
        }
        if (!in_array($datos['prioridad'], $prioridades, true)) {
            $errores['prioridad'] = 'Prioridad inválida.';
        }
        if ($datos['descripcion_falla'] === '') {
            $errores['descripcion_falla'] = 'Describe la falla o trabajo preventivo a realizar.';
        }
        if ($datos['fecha_programada'] === '') {
            $errores['fecha_programada'] = 'Indica la fecha programada.';
        }

        return [$datos, $errores];
    }

    private function validarEdicion(array $post, array $ordenActual, array $tipos, array $prioridades, array $estados): array
    {
        $puedeGestionar = puede_gestionar();

        $datos = [
            'id_equipo'              => $puedeGestionar ? (int) ($post['id_equipo'] ?? $ordenActual['id_equipo']) : (int) $ordenActual['id_equipo'],
            'id_tecnico'             => $puedeGestionar ? (!empty($post['id_tecnico']) ? (int) $post['id_tecnico'] : null) : $ordenActual['id_tecnico'],
            'tipo'                   => $puedeGestionar ? trim((string) ($post['tipo'] ?? $ordenActual['tipo'])) : $ordenActual['tipo'],
            'prioridad'              => $puedeGestionar ? trim((string) ($post['prioridad'] ?? $ordenActual['prioridad'])) : $ordenActual['prioridad'],
            'descripcion_falla'      => $puedeGestionar ? trim((string) ($post['descripcion_falla'] ?? $ordenActual['descripcion_falla'])) : $ordenActual['descripcion_falla'],
            'diagnostico'            => trim((string) ($post['diagnostico'] ?? '')) ?: null,
            'actividades_realizadas' => trim((string) ($post['actividades_realizadas'] ?? '')) ?: null,
            'costo'                  => $puedeGestionar ? max(0, (float) ($post['costo'] ?? 0)) : (float) ($ordenActual['costo'] ?? 0),
            'fecha_programada'       => $puedeGestionar ? trim((string) ($post['fecha_programada'] ?? $ordenActual['fecha_programada'])) : $ordenActual['fecha_programada'],
            'fecha_finalizacion'     => trim((string) ($post['fecha_finalizacion'] ?? '')) ?: null,
            'estado'                 => trim((string) ($post['estado'] ?? $ordenActual['estado'])),
        ];
        $errores = [];

        if (!in_array($datos['estado'], $estados, true)) {
            $errores['estado'] = 'Estado no válido.';
        }
        if ($datos['estado'] === 'Completado' && $datos['fecha_finalizacion'] === null) {
            $datos['fecha_finalizacion'] = date('Y-m-d');
        }

        return [$datos, $errores];
    }
}