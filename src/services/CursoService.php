<?php

namespace App\services;

use App\models\Curso;
use App\models\Rol;
use App\repositories\CursoRepository;
use App\repositories\UsuarioRepository;
use PDO;
use App\exceptions\UsuarioNoAutenticadoException;
use App\exceptions\OperacionNoAutorizadaException;
use DateTimeImmutable;
use PDOException;

class CursoService
{
    public function __construct(
        private CursoRepository $cursoRepository,
        private UsuarioRepository $usuarioRepository,
        private PDO $pdo
    ) {}

    private function exigirAdministrador(int $idSolicitante): void
    {
        $usuario = $this->usuarioRepository->buscarPorId($idSolicitante);

        if ($usuario === null || !$usuario->estaActivo()) {
            throw new UsuarioNoAutenticadoException(
                'Usuario inexistente o inactivo.'
            );
        }

        if ($usuario->getRol() !== Rol::Administrador) {
            throw new OperacionNoAutorizadaException(
                'No tienes permisos para gestionar cursos.'
            );
        }
    }

    public function listarCursos(int $idSolicitante): array
    {
        $this->exigirAdministrador($idSolicitante);

        return $this->cursoRepository->buscarTodos();
    }

    public function obtenerCursoParaEditar(
        int $idSolicitante,
        int $idCurso
    ): Curso {
        $this->exigirAdministrador($idSolicitante);

        return $this->cursoRepository->buscarPorId($idCurso)
            ?? throw new \InvalidArgumentException('El curso no existe.');
    }

    private function validarDatos(array $datos): array
    {
        $longitudes = [
            'codigo' => 20,
            'nombre' => 120,
            'nivel' => 50,
            'grupo' => 10,
            'anio_academico' => 9
        ];

        $valores = [];

        foreach ($longitudes as $campo => $maximo) {
            $valor = $datos[$campo] ?? null;

            if (!is_string($valor)) {
                throw new \InvalidArgumentException(
                    "El campo {$campo} no es válido."
                );
            }

            $valor = trim($valor);

            if ($valor === '' || mb_strlen($valor) > $maximo) {
                throw new \InvalidArgumentException(
                    "El campo {$campo} es obligatorio o demasiado largo."
                );
            }

            $valores[$campo] = $valor;
        }

        $anio = $valores['anio_academico'];

        if (!preg_match('/^(\d{4})-(\d{4})$/', $anio, $coincidencias)) {
            throw new \InvalidArgumentException(
                'El año académico debe tener el formato 2026-2027.'
            );
        }

        if ((int) $coincidencias[2] !== (int) $coincidencias[1] + 1) {
            throw new \InvalidArgumentException(
                'Los años académicos deben ser consecutivos.'
            );
        }

        $turno = $datos['turno'] ?? null;

        if (
            !is_string($turno) ||
            !in_array($turno, ['mañana', 'tarde', 'noche'], true)
        ) {
            throw new \InvalidArgumentException(
                'El turno seleccionado no es válido.'
            );
        }

        $valores['turno'] = $turno;

        $aula = $datos['aula'] ?? null;

        if ($aula !== null && !is_string($aula)) {
            throw new \InvalidArgumentException('Aula no válida.');
        }

        $aula = $aula === null ? '' : trim($aula);

        if (mb_strlen($aula) > 30) {
            throw new \InvalidArgumentException(
                'El aula no puede superar los 30 caracteres.'
            );
        }

        $valores['aula'] = $aula === '' ? null : $aula;

        foreach (['fecha_inicio', 'fecha_fin'] as $campo) {
            $fechaTexto = $datos[$campo] ?? null;

            if (!is_string($fechaTexto)) {
                throw new \InvalidArgumentException(
                    "El campo {$campo} no es válido."
                );
            }

            $fecha = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $fechaTexto
            );

            if (
                $fecha === false ||
                $fecha->format('Y-m-d') !== $fechaTexto
            ) {
                throw new \InvalidArgumentException(
                    "La fecha {$campo} no es válida."
                );
            }

            $valores[$campo] = $fecha;
        }

        if ($valores['fecha_fin'] <= $valores['fecha_inicio']) {
            throw new \InvalidArgumentException(
                'La fecha de fin debe ser posterior a la de inicio.'
            );
        }

        return $valores;
    }

    public function registrarCurso(int $idSolicitante, array $datos): Curso
    {
        $this->exigirAdministrador($idSolicitante);
        $v = $this->validarDatos($datos);

        $curso = new Curso(
            codigo: $v['codigo'],
            nombre: $v['nombre'],
            nivel: $v['nivel'],
            grupo: $v['grupo'],
            anioAcademico: $v['anio_academico'],
            turno: $v['turno'],
            fechaInicio: $v['fecha_inicio'],
            fechaFin: $v['fecha_fin'],
            aula: $v['aula']
        );

        try {
            return $this->cursoRepository->crear($curso);
        } catch (PDOException $e) {
            $this->gestionarDuplicado($e);
            throw $e;
        }
    }

    
    public function actualizarCurso(
        int $idSolicitante,
        int $idCurso,
        array $datos,
        bool $activo
    ): Curso {
        $this->exigirAdministrador($idSolicitante);

        $v = $this->validarDatos($datos);

        if ($this->pdo->inTransaction()) {
            throw new \LogicException(
                'Ya existe una transacción activa.'
            );
        }

        $this->pdo->beginTransaction();

        try {
            $curso = $this->cursoRepository
                ->buscarPorIdParaActualizar($idCurso)
                ?? throw new \InvalidArgumentException(
                    'El curso no existe.'
                );

            if (
                $curso->getAnioAcademico() !== $v['anio_academico'] &&
                $this->cursoRepository->tieneCalificaciones($idCurso)
            ) {
                throw new \InvalidArgumentException(
                    'No puedes modificar el año académico de '
                    . 'un curso con calificaciones registradas.'
                );
            }

            $curso->actualizarDatos(
                $v['codigo'],
                $v['nombre'],
                $v['nivel'],
                $v['grupo'],
                $v['anio_academico'],
                $v['turno'],
                $v['fecha_inicio'],
                $v['fecha_fin'],
                $v['aula']
            );

            if ($activo) {
                $curso->activar();
            } else {
                $curso->desactivar();
            }

            $this->cursoRepository->actualizar($curso);

            $this->pdo->commit();

            return $curso;

        } catch (\Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if (
                $e instanceof \PDOException &&
                ($e->errorInfo[1] ?? null) === 1062
            ) {
                throw new \InvalidArgumentException(
                    'Ya existe un curso con ese código '
                    . 'en el mismo año académico.',
                    0,
                    $e
                );
            }

            throw $e;
        }
    }


    private function gestionarDuplicado(PDOException $e): void
    {
        if (($e->errorInfo[1] ?? null) === 1062) {
            throw new \InvalidArgumentException(
                'Ya existe un curso con ese código en el mismo año académico.',
                0,
                $e
            );
        }
    }
}
