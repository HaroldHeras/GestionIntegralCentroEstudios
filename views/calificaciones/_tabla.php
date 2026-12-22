<?php

$esc = static fn($valor): string =>
    htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
?>
<div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">

                <table class="table table-striped table-hover align-middle">

                    <thead class="table-dark">
                        <tr>
                            <th>Alumno</th>
                            <th>Curso</th>
                            <th>Asignatura</th>
                            <th>Evaluación</th>
                            <th>Nota</th>
                            <th>Profesor</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($calificaciones as $calificacion): ?>
                            <?php
                            $nota = (float) $calificacion['nota'];
                            $claseNota = $nota >= 5
                                ? 'text-success'
                                : 'text-danger';
                            ?>

                            <tr>
                                <td>
                                    <?= $esc(
                                        $calificacion['alumno_nombre'] . ' ' .
                                        $calificacion['alumno_apellidos']
                                    ) ?>
                                </td>

                                <td>
                                    <?= $esc(
                                        $calificacion['curso_nombre'] . ' ' .
                                        $calificacion['grupo'] . ' (' .
                                        $calificacion['anio_academico'] . ')'
                                    ) ?>
                                </td>

                                <td>
                                    <?= $esc($calificacion['asignatura_nombre']) ?>
                                </td>

                                <td>
                                    <?= $esc($calificacion['evaluacion_nombre']) ?>
                                </td>

                                <td>
                                    <strong class="<?= $claseNota ?>">
                                        <?= $esc($calificacion['nota']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= $esc(
                                        $calificacion['profesor_nombre'] . ' ' .
                                        $calificacion['profesor_apellidos']
                                    ) ?>
                                </td>

                                <td>
                                    <a
                                        href="index.php?page=calificaciones-editar&id=<?= (int) $calificacion['id_calificacion'] ?>"
                                        class="btn btn-sm btn-primary">
                                        Editar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            </div>

            <?php if (empty($calificaciones)): ?>
                <p class="text-center text-muted mt-3">
                    No hay calificaciones disponibles.
                </p>
            <?php endif; ?>
        </div>
    </div>