<?php

namespace App\services;

use App\models\Evaluacion;
use App\models\Rol;
use App\repositories\EvaluacionRepository;
use App\repositories\UsuarioRepository;
use PDO;
use App\exceptions\UsuarioNoAutenticadoException;
use App\exceptions\OperacionNoAutorizadaException;
use DateTimeImmutable;
use PDOException;

class EvaluacionService
{
    public function __construct(
        private EvaluacionRepository $evaluacionRepository,
        private UsuarioRepository $usuarioRepository,
        private PDO $pdo
    ) {}

    private function exigirAdministrador(int $idSolicitante): void
    {
        $usuario = $this->usuarioRepository
            ->buscarPorId($idSolicitante);

        if ($usuario === null || !$usuario->estaActivo()) {
            throw new UsuarioNoAutenticadoException(
                'Usuario inexistente o inactivo.'
            );
        }

        if ($usuario->getRol() !== Rol::Administrador) {
            throw new OperacionNoAutorizadaException(
                'No tienes permisos para gestionar evaluaciones.'
            );
        }
    }

    public function listarEvaluaciones(int $idSolicitante): array
    {
        $this->exigirAdministrador($idSolicitante);

        return $this->evaluacionRepository->buscarTodos();
    }

    public function obtenerEvaluacionParaEditar(
        int $idSolicitante,
        int $idEvaluacion
    ): Evaluacion {
        $this->exigirAdministrador($idSolicitante);

        return $this->evaluacionRepository->buscarPorId($idEvaluacion)
            ?? throw new \InvalidArgumentException(
                'La evaluación no existe.'
            );
    }

    public function registrarEvaluacion(
        int $idSolicitante,
        array $datos
    ): Evaluacion {
        $this->exigirAdministrador($idSolicitante);

        $v = $this->validarDatos($datos);

        $evaluacion = new Evaluacion(
            nombre: $v['nombre'],
            anioAcademico: $v['anio_academico'],
            fechaInicio: $v['fecha_inicio'],
            fechaFin: $v['fecha_fin'],
            porcentaje: $v['porcentaje']
        );

        try {
            return $this->evaluacionRepository->crear($evaluacion);

        } catch (PDOException $e) {
            $this->gestionarDuplicado($e);
            throw $e;
        }
    }

    
    public function actualizarEvaluacion(
        int $idSolicitante,
        int $idEvaluacion,
        array $datos
    ): Evaluacion {
        $this->exigirAdministrador($idSolicitante);

        $v = $this->validarDatos($datos);

        if ($this->pdo->inTransaction()) {
            throw new \LogicException(
                'Ya existe una transacción activa.'
            );
        }

        $this->pdo->beginTransaction();

        try {
            $evaluacion = $this->evaluacionRepository
                ->buscarPorIdParaActualizar($idEvaluacion)
                ?? throw new \InvalidArgumentException(
                    'La evaluación no existe.'
                );

            if (
                $evaluacion->getAnioAcademico() !== $v['anio_academico'] &&
                $this->evaluacionRepository
                    ->tieneCalificaciones($idEvaluacion)
            ) {
                throw new \InvalidArgumentException(
                    'No puedes modificar el año académico de '
                    . 'una evaluación con calificaciones registradas.'
                );
            }

            $evaluacion->actualizarDatos(
                $v['nombre'],
                $v['anio_academico'],
                $v['fecha_inicio'],
                $v['fecha_fin'],
                $v['porcentaje']
            );

            $this->evaluacionRepository->actualizar($evaluacion);

            $this->pdo->commit();

            return $evaluacion;

        } catch (\Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if (
                $e instanceof \PDOException &&
                ($e->errorInfo[1] ?? null) === 1062
            ) {
                throw new \InvalidArgumentException(
                    'Ya existe una evaluación con ese nombre '
                    . 'para ese año académico.',
                    0,
                    $e
                );
            }

            throw $e;
        }
    }


    private function validarDatos(array $datos): array
    {
        $nombre = $datos['nombre'] ?? null;
        $anio = $datos['anio_academico'] ?? null;

        if (
            !is_string($nombre) ||
            trim($nombre) === '' ||
            mb_strlen(trim($nombre)) > 60
        ) {
            throw new \InvalidArgumentException(
                'El nombre de la evaluación es obligatorio y no puede superar 60 caracteres.'
            );
        }

        if (
            !is_string($anio) ||
            !preg_match('/^(\d{4})-(\d{4})$/', $anio, $coincidencias) ||
            (int) $coincidencias[2] !== (int) $coincidencias[1] + 1
        ) {
            throw new \InvalidArgumentException(
                'El año académico debe tener el formato 2026-2027.'
            );
        }

        $inicio = $this->validarFecha(
            $datos['fecha_inicio'] ?? null
        );

        $fin = $this->validarFecha(
            $datos['fecha_fin'] ?? null
        );

        if ($fin <= $inicio) {
            throw new \InvalidArgumentException(
                'La fecha de fin debe ser posterior a la de inicio.'
            );
        }

        $porcentaje = $this->validarPorcentaje(
            $datos['porcentaje'] ?? null
        );

        return [
            'nombre' => trim($nombre),
            'anio_academico' => $anio,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $fin,
            'porcentaje' => $porcentaje
        ];
    }

    private function validarFecha(mixed $valor): DateTimeImmutable
    {
        if (!is_string($valor)) {
            throw new \InvalidArgumentException(
                'Fecha de evaluación no válida.'
            );
        }

        $fecha = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $valor
        );

        if (
            $fecha === false ||
            $fecha->format('Y-m-d') !== $valor
        ) {
            throw new \InvalidArgumentException(
                'La fecha debe tener el formato AAAA-MM-DD.'
            );
        }

        return $fecha;
    }

    private function validarPorcentaje(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (!is_string($valor) && !is_int($valor)) {
            throw new \InvalidArgumentException(
                'Porcentaje no válido.'
            );
        }

        $valor = (string) $valor;

        if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $valor)) {
            throw new \InvalidArgumentException(
                'El porcentaje debe tener como máximo dos decimales.'
            );
        }

        if ((float) $valor > 100) {
            throw new \InvalidArgumentException(
                'El porcentaje debe estar entre 0 y 100.'
            );
        }

        return number_format((float) $valor, 2, '.', '');
    }

    private function gestionarDuplicado(PDOException $e): void
    {
        if (($e->errorInfo[1] ?? null) === 1062) {
            throw new \InvalidArgumentException(
                'Ya existe una evaluación con ese nombre para ese año académico.',
                0,
                $e
            );
        }
    }
}
