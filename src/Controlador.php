<?php
namespace Taller;

final class Controlador
{
    private ServicioRenovacion $s;
    private string $csrf;

    public function __construct(private RepositorioPDO $r)
    {
        $this->s = new ServicioRenovacion($r);
    }

    public function atender(): void
    {
        session_start();
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
        $this->csrf = $_SESSION['csrf'];
        $post = $_SERVER['REQUEST_METHOD']==='POST';
        $accion = $post ? ($_POST['accion'] ?? '') : ($_GET['accion'] ?? 'inicio');
        $cuenta = isset($_SESSION['id']) ? $this->r->fila(
            'SELECT c.id,c.usuario,c.rol,c.sede_id,s.nombre sede FROM cuenta c JOIN sede s ON s.id=c.sede_id WHERE c.id=?',[$_SESSION['id']]) : null;
        try {
            if ($post && (!is_string($_POST['csrf'] ?? null) || !hash_equals($this->csrf,$_POST['csrf']))) {
                throw new ErrorOperacion('Formulario vencido. Vuelve al inicio.',403);
            }
            if ($post && $accion==='entrar') {
                $usuario = $this->r->fila('SELECT id,hash FROM cuenta WHERE usuario=?',[$this->texto('usuario',50)]);
                if (!$usuario || !password_verify($this->texto('password',100),$usuario['hash'])) {
                    throw new ErrorOperacion('Credenciales incorrectas.',403);
                }
                session_regenerate_id(true);
                $_SESSION = ['id'=>$usuario['id']];
                $this->ir();
            }
            if ($post && $accion==='salir') {
                $_SESSION = [];
                session_destroy();
                $this->ir();
            }

            // Las sesiones no deben serializar dos confirmaciones en la aplicación.
            session_write_close();
            if (!$cuenta) {
                if ($accion!=='inicio' || $post) {
                    throw new ErrorOperacion('Inicia sesión.',403);
                }
                $this->vista('inicio',['cuenta'=>null]);
                return;
            }

            if ($post) {
                $this->modificar($cuenta,$accion);
            }
            $this->consultar($cuenta,$accion);
        } catch (ErrorOperacion $e) {
            http_response_code($e->getCode());
            $this->vista('error',['cuenta'=>$cuenta,'codigo'=>$e->getCode(),'mensaje'=>$e->getMessage(),'reintento'=>[]]);
        } catch (\Throwable $error) {
            error_log((string)$error);
            http_response_code(500);
            $reintento = $post && $accion==='confirmar' ? array_intersect_key($_POST,array_flip(['id','version','clave','nota'])) : [];
            $this->vista('error',['cuenta'=>$cuenta,'codigo'=>500,
                'mensaje'=>'La operación se revirtió. Verifica el estado antes de reintentar.','reintento'=>$reintento]);
        }
    }

    private function modificar(array $cuenta, mixed $accion): never
    {
        $id = $this->entero($_POST['id'] ?? '0',0);
        $version = $this->entero($_POST['version'] ?? '0',0);
        switch ($accion) {
            case 'enviar':
                $id = $this->s->enviar($cuenta,$id,$this->entero($_POST['suscripcion'] ?? '0',0),$version,
                    strtoupper($this->texto('recibo',32)),$this->entero($_POST['meses'] ?? '',0,409),$this->texto('origen',180));
                $this->ir('?accion=detalle&id='.$id);
            case 'devolver':
                $this->s->devolver($cuenta,$id,$version,$this->texto('motivo',150));
                $this->ir('?accion=detalle&id='.$id);
            case 'confirmar':
                $resultado = $this->s->confirmar($cuenta,$id,$version,$this->texto('clave',32),$this->texto('nota',150));
                $this->ir('?accion=detalle&id='.$id.'&resultado='.$resultado);
            default:
                throw new ErrorOperacion('Operación desconocida.',400);
        }
    }

    private function consultar(array $cuenta, mixed $accion): void
    {
        switch ($accion) {
            case 'detalle':
                $id = $this->entero($_GET['id'] ?? '',1);
                $s = $this->s->expediente($cuenta,$id);
                $revisiones = $this->r->filas('SELECT * FROM revision WHERE solicitud_id=? ORDER BY version DESC',[$id]);
                $historial = $this->r->filas('SELECT m.fecha,c.usuario,m.accion,m.detalle FROM movimiento m
                    JOIN cuenta c ON c.id=m.cuenta_id WHERE m.solicitud_id=? ORDER BY m.id',[$id]);
                $resultado = $this->r->fila('SELECT r.*,f.clave FROM resultado r JOIN confirmacion f ON f.resultado_id=r.id WHERE r.solicitud_id=?',[$id]);
                $periodos = $resultado ? $this->r->filas('SELECT tipo,COUNT(*) meses,MIN(periodo_numero) desde,MAX(periodo_numero) hasta
                    FROM detalle_renovacion WHERE resultado_id=? GROUP BY tipo ORDER BY tipo',[$resultado['id']]) : [];
                $this->vista('detalle',compact('cuenta','s','revisiones','historial','resultado','periodos'));
                return;
            case 'nuevo':
            case 'corregir':
                $this->formulario($cuenta,$accion==='corregir');
                return;
            case 'reporte':
                $this->reporte($cuenta);
                return;
            case 'inicio':
                $expedientes = $this->r->filas('SELECT s.id,s.version,s.estado,u.plan,v.recibo FROM solicitud s
                    JOIN suscripcion u ON u.id=s.suscripcion_id LEFT JOIN revision v ON v.solicitud_id=s.id
                        AND v.version=s.version-IF(s.estado=\'Confirmada\',1,0)
                    WHERE u.sede_id=? ORDER BY s.id',[$cuenta['sede_id']]);
                $suscripciones = $this->r->filas('SELECT * FROM suscripcion WHERE sede_id=? ORDER BY id',[$cuenta['sede_id']]);
                $this->vista('inicio',compact('cuenta','expedientes','suscripciones'));
                return;
            default:
                throw new ErrorOperacion('Consulta desconocida.',404);
        }
    }

    private function formulario(array $cuenta, bool $corregir): void
    {
        if ($cuenta['rol']!=='operador') {
            throw new ErrorOperacion('Se requiere un operador.',403);
        }
        $s = $corregir ? $this->s->expediente($cuenta,$this->entero($_GET['id'] ?? '',1)) : null;
        if ($s && (int)$s['autor_id']!==(int)$cuenta['id']) {
            throw new ErrorOperacion('Solo el autor puede corregir.',403);
        }
        if ($s && $s['estado']!=='Devuelta para corrección') {
            throw new ErrorOperacion('El expediente no está devuelto.',409);
        }
        $id = $s['suscripcion_id'] ?? $this->entero($_GET['suscripcion'] ?? '',1);
        $suscripcion = $this->r->fila('SELECT * FROM suscripcion WHERE id=? AND sede_id=?',[$id,$cuenta['sede_id']]);
        if (!$suscripcion) {
            throw new ErrorOperacion('Suscripción de otra sede o inexistente.',403);
        }
        $revision = $s ? $this->r->fila('SELECT * FROM revision WHERE solicitud_id=? AND version=?',[$s['id'],$s['version']]) : null;
        $this->vista('formulario',compact('cuenta','s','suscripcion','revision'));
    }

    private function reporte(array $cuenta): void
    {
        $sede = $this->entero($_GET['sede'] ?? $cuenta['sede_id'],1);
        if ($cuenta['rol']!=='auditoria' || $sede!==(int)$cuenta['sede_id']) {
            throw new ErrorOperacion('El resumen no está autorizado para esta cuenta y sede.',403);
        }
        $desde = $this->fecha($_GET['desde'] ?? '2026-12-29');
        $hasta = $this->fecha($_GET['hasta'] ?? '2026-12-29');
        if ($desde>$hasta) {
            throw new ErrorOperacion('El rango de fechas está invertido.',400);
        }
        $reporte = new Reporte($this->r);
        [$filas,$totales] = $reporte->consultar($sede,$desde,$hasta);
        if (($_GET['formato'] ?? '')==='csv') {
            $reporte->csv($cuenta['sede'],$desde,$hasta,$filas,$totales);
            return;
        }
        $this->vista('reporte',compact('cuenta','filas','totales','desde','hasta','sede'));
    }

    private function fecha(mixed $dato): string
    {
        if (!is_string($dato) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$dato)) {
            throw new ErrorOperacion('Fecha inválida.',400);
        }
        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d',$dato);
        if (!$fecha || $fecha->format('Y-m-d')!==$dato || $dato<'1000-01-01' || $dato>='9999-12-31') {
            throw new ErrorOperacion('Fecha inválida.',400);
        }
        return $dato;
    }

    private function entero(mixed $dato, int $minimo, int $error=400): int
    {
        $numero = filter_var($dato,FILTER_VALIDATE_INT,['options'=>['min_range'=>$minimo,'max_range'=>2147483647]]);
        if ($numero===false) {
            throw new ErrorOperacion('Se requiere un número entero válido.',$error);
        }
        return $numero;
    }

    private function texto(string $nombre, int $limite): string
    {
        $valor = $_POST[$nombre] ?? '';
        if (!is_string($valor) || strlen($valor)>$limite || !preg_match('//u',$valor)) {
            throw new ErrorOperacion('Texto inválido o demasiado largo.',400);
        }
        return trim($valor);
    }

    private function ir(string $ruta=''): never
    {
        header('Location: index.php'.$ruta,true,303);
        exit;
    }

    private function vista(string $pagina, array $datos): void
    {
        $csrf = $this->csrf;
        $h = static fn(mixed $dato): string => is_scalar($dato) ? htmlspecialchars((string)$dato,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8') : '';
        extract($datos,EXTR_SKIP);
        require __DIR__.'/../vistas/base.php';
    }
}
