<?php

namespace App\services;

use App\models\Rol;
use App\repositories\UsuarioRepository;
use App\repositories\MatriculaRepository;
use App\repositories\AlumnoRepository;
use App\repositories\CursoRepository;
use App\repositories\CalificacionRepository;
use App\exceptions\UsuarioNoAutenticadoException;
use App\exceptions\OperacionNoAutorizadaException;
use Dompdf\Dompdf;
use Dompdf\Options;

class BoletinPdfService
{
    public function __construct(
        private UsuarioRepository $usuarioRepository,
        private MatriculaRepository $matriculaRepository,
        private AlumnoRepository $alumnoRepository,
        private CursoRepository $cursoRepository,
        private CalificacionRepository $calificacionRepository
    ) {}

    public function generar(
        int $idSolicitante,
        int $idMatricula
    ): string {
        $usuario = $this->usuarioRepository
            ->buscarPorId($idSolicitante);

        if ($usuario === null || !$usuario->estaActivo()) {
            throw new UsuarioNoAutenticadoException(
                'La sesión no es válida.'
            );
        }

        if ($usuario->getRol() !== Rol::Administrador) {
            throw new OperacionNoAutorizadaException(
                'No tienes permisos para generar este boletín.'
            );
        }

        $matricula = $this->matriculaRepository
            ->buscarPorId($idMatricula)
            ?? throw new \InvalidArgumentException(
                'La matrícula no existe.'
            );

        $alumno = $this->alumnoRepository
            ->buscarPorId($matricula->getIdAlumno())
            ?? throw new \RuntimeException(
                'No se encuentra el alumno de la matrícula.'
            );

        $curso = $this->cursoRepository
            ->buscarPorId($matricula->getIdCurso())
            ?? throw new \RuntimeException(
                'No se encuentra el curso de la matrícula.'
            );

        $calificaciones = $this->calificacionRepository
            ->buscarDetallesParaBoletin($idMatricula);

        ob_start();

        try {
            require dirname(__DIR__, 2)
                . '/views/pdf/boletin.php';

            $html = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $opciones = new Options();
        $opciones->set('defaultFont', 'DejaVu Sans');
        $opciones->set('isRemoteEnabled', false);
        $opciones->set('isPhpEnabled', false);

        $dompdf = new Dompdf($opciones);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }


    public function obtenerNombreArchivo(int $idMatricula): string
    {
        $matricula = $this->matriculaRepository
            ->buscarPorId($idMatricula)
            ?? throw new \InvalidArgumentException(
                'La matrícula no existe.'
            );

        $alumno = $this->alumnoRepository
            ->buscarPorId($matricula->getIdAlumno())
            ?? throw new \RuntimeException(
                'No se encuentra el alumno.'
            );

        $curso = $this->cursoRepository
            ->buscarPorId($matricula->getIdCurso())
            ?? throw new \RuntimeException(
                'No se encuentra el curso.'
            );

        $nombre = $alumno->getNombre()
            . '_' . $alumno->getApellidos();

        $cursoNombre = $curso->getNombre();
        $anio = $curso->getAnioAcademico();

        // Normalizar caracteres para el nombre del archivo.
        $normalizar = static function (string $texto): string {
            $texto = iconv(
                'UTF-8',
                'ASCII//TRANSLIT//IGNORE',
                $texto
            );

            $texto = preg_replace(
                '/[^A-Za-z0-9_-]+/',
                '_',
                $texto === false ? '' : $texto
            );

            return trim($texto ?? '', '_-');
        };

        return 'boletin_matricula_'
            . $normalizar($nombre)
            . '_'
            . $normalizar($cursoNombre)
            . '_'
            . $normalizar($anio)
            . '.pdf';
    }
}
