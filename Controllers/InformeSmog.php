<?php
class InformeSmog extends Controller
{
    public function __construct()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $this->validarSesionInactividad();
        if (empty($_SESSION['nombre_usuario']) || empty($_SESSION['id_usuario']) || empty($_SESSION['session_token'])) {
            header('Location: ' . BASE_URL . 'admin');
            exit;
        }
        $this->validarSesionUnica();
        // Mismos permisos que el menu Reportes existente: administrador.
        if ((int) ($_SESSION['rol_usuario'] ?? 0) !== 1) {
            http_response_code(403);
            exit('Acceso denegado.');
        }
        parent::__construct();
    }

    public function index()
    {
        $data['title'] = 'Informe SMOG';
        $data['clientes'] = $this->model->obtenerClientes();
        $this->views->getView('Admin/InformeSmog', 'index', $data);
    }

    public function listar()
    {
        session_write_close();
        $filtros = [];
        foreach (['inicio', 'fin', 'cliente'] as $campo) {
            $valor = $_GET[$campo] ?? '';
            if (!is_string($valor)) {
                $this->responder(['error' => 'Filtro no válido.'], 400);
            }
            $filtros[$campo] = trim($valor);
        }
        foreach (['inicio', 'fin'] as $campo) {
            $fecha = $filtros[$campo];
            if ($fecha !== '' && !$this->fechaValida($fecha)) {
                $this->responder(['error' => 'Fecha no válida.'], 400);
            }
        }
        if ($filtros['inicio'] !== '' && $filtros['fin'] !== '' && $filtros['inicio'] > $filtros['fin']) {
            $this->responder(['error' => 'La fecha inicial no puede ser posterior a la final.'], 400);
        }
        $cliente = $filtros['cliente'];
        if ($cliente !== '' && $cliente !== 'sin_cliente' &&
            (!ctype_digit($cliente) || strlen($cliente) > 10 || (int) $cliente < 1 || (int) $cliente > 2147483647)) {
            $this->responder(['error' => 'Cliente no válido.'], 400);
        }

        $rows = $this->model->obtenerInforme($filtros);
        if (!is_array($rows)) {
            $this->responder(['error' => 'No fue posible consultar el informe.'], 500);
        }
        $this->responder(['data' => $rows]);
    }

    private function fechaValida(string $fecha): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $fecha)) {
            return false;
        }
        $partes = explode('-', $fecha);
        return (int) $partes[0] >= 1000 && checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0]);
    }

    private function responder(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}
