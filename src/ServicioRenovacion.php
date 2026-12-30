<?php
namespace Taller;

final class ServicioRenovacion
{
    public function __construct(private RepositorioPDO $r) {}

    private function exigir(bool $valido, int $codigo, string $mensaje): void
    {
        if (!$valido) {
            throw new ErrorOperacion($mensaje,$codigo);
        }
    }

    private function suscripcion(array $cuenta, int $id, bool $bloqueo): array
    {
        $fila = $this->r->fila('SELECT * FROM suscripcion WHERE id=?'.($bloqueo ? ' FOR UPDATE' : ''),[$id]);
        $this->exigir($fila !== null,404,'Suscripción no encontrada.');
        $this->exigir((int)$fila['sede_id'] === (int)$cuenta['sede_id'],403,'El expediente pertenece a otra sede.');
        return $fila;
    }

    public function expediente(array $cuenta, int $id, bool $bloqueo=false): array
    {
        $solicitud = $this->r->fila('SELECT * FROM solicitud WHERE id=?'.($bloqueo ? ' FOR UPDATE' : ''),[$id]);
        $this->exigir($solicitud !== null,404,'Expediente no encontrado.');
        $origen = $this->suscripcion($cuenta,(int)$solicitud['suscripcion_id'],$bloqueo);
        return $solicitud + ['plan'=>$origen['plan'],'sede_id'=>$origen['sede_id'],'saldo'=>$origen['saldo'],
            'vigencia'=>$origen['vigencia'],'version_origen'=>$origen['version']];
    }

    private function autorizarDecision(array $cuenta, array $s): void
    {
        $this->exigir($cuenta['rol']==='supervisor',403,'Se requiere un supervisor.');
        $this->exigir((int)$s['autor_id'] !== (int)$cuenta['id'],403,'El autor no puede decidir su propio expediente.');
    }

    private function validarRevision(string $recibo, int $meses): void
    {
        $this->exigir((bool)preg_match('/^[A-Z0-9-]{1,32}$/D',$recibo),409,'El recibo requiere letras, números o guiones.');
        $this->exigir($meses >= 1 && $meses <= 24,409,'La compra debe estar entre 1 y 24 meses.');
        $this->exigir($this->r->fila('SELECT id FROM resultado WHERE recibo=?',[$recibo])===null,409,'El recibo ya se utilizó.');
    }

    private function mover(int $id, array $cuenta, string $accion, string $detalle=''): void
    {
        $q = $this->r->ejecutar('INSERT INTO movimiento (solicitud_id,cuenta_id,fecha,accion,detalle)
            SELECT ?,?,fecha,?,? FROM reloj WHERE id=1',[$id,$cuenta['id'],$accion,$detalle]);
        $this->exigir($q->rowCount()===1,500,'Falta el reloj de prueba.');
    }

    public function enviar(array $cuenta, int $id, int $suscripcion, int $version, string $recibo, int $meses, string $origen): int
    {
        $this->exigir($cuenta['rol']==='operador',403,'Se requiere un operador.');
        return $this->r->transaccion(function () use ($cuenta,$id,$suscripcion,$version,$recibo,$meses,$origen) {
            $s = $id ? $this->expediente($cuenta,$id,true) : null;
            if ($s) {
                $this->exigir((int)$s['autor_id']===(int)$cuenta['id'],403,'Solo el autor puede corregir.');
                $this->exigir($s['estado']==='Devuelta para corrección' && (int)$s['version']===$version,409,'El expediente cambió.');
            }
            $base = $s ?? $this->suscripcion($cuenta,$suscripcion,true);
            $versionOrigen = $s ? $base['version_origen'] : $base['version'];
            $this->validarRevision($recibo,$meses);
            $this->exigir($origen!=='',400,'Indica los datos de origen.');
            $nuevaVersion = $s ? $version+1 : 1;
            if ($s) {
                $this->r->ejecutar("UPDATE solicitud SET estado='En revisión',version=? WHERE id=?",[$nuevaVersion,$id]);
            } else {
                $this->r->ejecutar("INSERT INTO solicitud (suscripcion_id,autor_id,estado,version) VALUES (?,?,'En revisión',1)",[$suscripcion,$cuenta['id']]);
                $id = $this->r->id();
            }
            $this->r->ejecutar('INSERT INTO revision VALUES (?,?,?,?,?,?)',[$id,$nuevaVersion,$versionOrigen,$recibo,$meses,$origen]);
            $this->mover($id,$cuenta,$s ? 'Reenviada a revisión' : 'Enviada a revisión',$recibo);
            return $id;
        });
    }

    public function devolver(array $cuenta, int $id, int $version, string $motivo): void
    {
        $this->r->transaccion(function () use ($cuenta,$id,$version,$motivo) {
            $s = $this->expediente($cuenta,$id,true);
            $this->autorizarDecision($cuenta,$s);
            $this->exigir($s['estado']==='En revisión' && (int)$s['version']===$version,409,'El expediente cambió.');
            $this->exigir($motivo!=='',400,'Indica el motivo de devolución.');
            $this->r->ejecutar("UPDATE solicitud SET estado='Devuelta para corrección' WHERE id=?",[$id]);
            $this->mover($id,$cuenta,'Devuelta para corrección',$motivo);
        });
    }

    public function confirmar(array $cuenta, int $id, int $version, string $clave, string $nota): int
    {
        $this->exigir((bool)preg_match('/^[a-f0-9]{32}$/D',$clave),400,'Clave de confirmación inválida.');
        $huella = hash('sha256',serialize([$id,$version,$nota]));
        try {
            return $this->r->transaccion(function () use ($cuenta,$id,$version,$clave,$nota,$huella) {
                $s = $this->expediente($cuenta,$id,true);
                $this->autorizarDecision($cuenta,$s);
                $previa = $this->r->fila('SELECT * FROM confirmacion WHERE clave=?',[$clave]);
                if ($previa) {
                    $this->exigir((int)$previa['cuenta_id']===(int)$cuenta['id'] &&
                        (int)$previa['solicitud_id']===$id && hash_equals($previa['huella'],$huella),409,'La clave se reutilizó con otros datos.');
                    return (int)$previa['resultado_id'];
                }
                $this->exigir((int)$s['version']===$version && $s['estado']==='En revisión',409,'La solicitud cambió de versión o ya fue decidida.');
                $d = $this->r->fila('SELECT * FROM revision WHERE solicitud_id=? AND version=?',[$id,$version]);
                $this->exigir($d && (int)$d['version_origen']===(int)$s['version_origen'],409,'La suscripción cambió desde el envío.');
                $compra = (int)$d['compra'];
                $this->validarRevision($d['recibo'],$compra);
                $saldo = (int)$s['saldo'];
                $pagados = $saldo+$compra;
                $bonos = intdiv($pagados,6);
                $resto = $pagados%6;
                $otorgados = $compra+$bonos;
                $vigencia = (int)$s['vigencia'];
                $fecha = $this->r->fila('SELECT fecha FROM reloj WHERE id=1');
                $this->exigir($fecha!==null,500,'Falta el reloj de prueba.');

                $this->r->ejecutar('INSERT INTO resultado (solicitud_id,version_revision,suscripcion_id,sede_id,cuenta_id,plan,
                    recibo,saldo_anterior,compra,bonos,saldo_final,otorgados,vigencia_anterior,vigencia_final,nota,fecha)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$id,$version,$s['suscripcion_id'],$s['sede_id'],$cuenta['id'],$s['plan'],$d['recibo'],
                        $saldo,$compra,$bonos,$resto,$otorgados,$vigencia,$vigencia+$otorgados,$nota,$fecha['fecha']]);
                $resultado = $this->r->id();
                $this->r->ejecutar('UPDATE suscripcion SET saldo=?,vigencia=?,version=version+1 WHERE id=?',
                    [$resto,$vigencia+$otorgados,$s['suscripcion_id']]);
                for ($mes=1; $mes<=$otorgados; ++$mes) {
                    $numero = $vigencia+$mes;
                    $this->r->ejecutar('INSERT INTO periodo VALUES (?,?)',[$s['suscripcion_id'],$numero]);
                    $this->r->ejecutar('INSERT INTO detalle_renovacion VALUES (?,?,?,?)',
                        [$resultado,$s['suscripcion_id'],$numero,$mes<=$compra ? 'Pagado' : 'Gratuito']);
                }
                $this->r->ejecutar("UPDATE solicitud SET version=version+1,estado='Confirmada' WHERE id=?",[$id]);
                $this->r->ejecutar('INSERT INTO confirmacion VALUES (?,?,?,?,?)',[$clave,$cuenta['id'],$id,$huella,$resultado]);
                $this->mover($id,$cuenta,'Renovación confirmada',$d['recibo']);
                return $resultado;
            });
        } catch (\PDOException $e) {
            if (in_array((int)($e->errorInfo[1] ?? 0),[1062,1205,1213],true)) {
                throw new ErrorOperacion('Conflicto de escritura. Consulta el estado vigente.',409,$e);
            }
            throw $e;
        }
    }
}
