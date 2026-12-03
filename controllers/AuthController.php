<?php
/**
 * AuthController - Inicio y cierre de sesión (la "C" de MVC).
 * Rutas:  GET/POST auth/login   |   POST auth/logout
 */
declare(strict_types=1);

final class AuthController extends Controller
{
    private const MAX_INTENTOS   = 5;    // intentos fallidos permitidos
    private const BLOQUEO_SEGUNDOS = 300; // 5 minutos de espera

    public function index(): void
    {
        $this->redirigir(Sesion::estaAutenticado() ? 'dashboard' : 'auth/login');
    }

    public function login(): void
    {
        if (Sesion::estaAutenticado()) {
            $this->redirigir('dashboard');
        }

        if (!$this->esPost()) {
            $this->vista('auth/login', [
                'error'  => Sesion::leerFlash('error'),
                'aviso'  => Sesion::leerFlash('aviso'),
                'correo' => Sesion::leerFlash('correo') ?? '',
            ]);
            return;
        }

        // ---- POST: procesar el formulario -----------------------------------
        if (!Sesion::validarCsrf($_POST['csrf_token'] ?? null)) {
            Sesion::flash('error', 'El formulario expiró. Vuelve a intentarlo.');
            $this->redirigir('auth/login');
        }

        $restante = $this->segundosDeBloqueo();
        if ($restante > 0) {
            Sesion::flash('error', 'Demasiados intentos. Espera ' . (int) ceil($restante / 60) . ' min e inténtalo de nuevo.');
            $this->redirigir('auth/login');
        }

        // Validación del lado del servidor
        $correo   = strtolower(trim((string) ($_POST['correo'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($correo === '' || $password === ''
            || !filter_var($correo, FILTER_VALIDATE_EMAIL)
            || strlen($correo) > 150 || strlen($password) > 200) {
            Sesion::flash('error', 'Escribe un correo válido y tu contraseña.');
            Sesion::flash('correo', mb_substr($correo, 0, 150));
            $this->redirigir('auth/login');
        }

        $usuario = (new Usuario())->autenticar($correo, $password);

        if ($usuario === null) {
            $this->registrarFallo();
            error_log('[IndustrialCare] Login fallido para: ' . $correo . ' desde ' . ($_SERVER['REMOTE_ADDR'] ?? '?'));
            Sesion::flash('error', 'Correo o contraseña incorrectos.');
            Sesion::flash('correo', $correo);
            $this->redirigir('auth/login');
        }

        unset($_SESSION['login_intentos'], $_SESSION['login_bloqueo_hasta']);
        Sesion::iniciarSesionUsuario($usuario);
        error_log('[IndustrialCare] Login correcto: ' . $correo . ' (' . $usuario['rol'] . ')');
        $this->redirigir('dashboard');
    }

    /** Solo por POST con token CSRF, para que un enlace externo no pueda cerrar la sesión. */
    public function logout(): void
    {
        if (!$this->esPost()) {
            $this->redirigir('dashboard');
        }
        if (!Sesion::validarCsrf($_POST['csrf_token'] ?? null)) {
            $this->redirigir('dashboard');
        }
        Sesion::cerrar('Cerraste sesión correctamente.');
        $this->redirigir('auth/login');
    }

    // ---- Freno básico contra adivinar contraseñas --------------------------
    // Limitación conocida: se guarda en la sesión del navegador, así que no frena
    // a un atacante que descarte la cookie. Una versión comercial debe limitar
    // por IP/cuenta en la base de datos (ver "trabajo futuro" del reporte).
    private function registrarFallo(): void
    {
        $_SESSION['login_intentos'] = ($_SESSION['login_intentos'] ?? 0) + 1;
        if ($_SESSION['login_intentos'] >= self::MAX_INTENTOS) {
            $_SESSION['login_bloqueo_hasta'] = time() + self::BLOQUEO_SEGUNDOS;
            $_SESSION['login_intentos']      = 0;
        }
    }

    private function segundosDeBloqueo(): int
    {
        return max(0, (int) ($_SESSION['login_bloqueo_hasta'] ?? 0) - time());
    }
}
