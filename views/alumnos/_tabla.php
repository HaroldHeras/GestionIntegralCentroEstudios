
<?php
$esc = static function (mixed $valor): string {
    return htmlspecialchars(
        (string) ($valor ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};
?>


<div class="card shadow-sm">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">

                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Alumno</th>
                            <th>NIE</th>
                            <th>Fecha nacimiento</th>
                            <th>Localidad</th>
                            <th>Tutor</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($alumnos as $alumno): ?>
                        <tr>
                            <td><?= (int) $alumno->getIdAlumno() ?></td>

                            <td>
                                <?= $esc(
                                    $alumno->getNombre() . ' ' .
                                    $alumno->getApellidos()
                                ) ?>
                            </td>

                            <td><?= $esc($alumno->getNie()) ?></td>

                            <td>
                                <?= $esc(
                                    $alumno->getFechaNacimiento()
                                        ->format('d/m/Y')
                                ) ?>
                            </td>

                            <td><?= $esc($alumno->getLocalidad()) ?></td>

                            <td><?= $esc($alumno->getNombreTutor()) ?></td>

                            <td>
                                <?php if ($alumno->estaActivo()): ?>
                                    <span class="badge bg-success">
                                        Activo
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">
                                        Inactivo
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <a
                                    href="index.php?page=alumnos-editar&id=<?= (int) $alumno->getIdAlumno() ?>"
                                    class="btn btn-sm btn-primary"
                                >
                                    Editar
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

            <?php if (empty($alumnos)): ?>
                <p class="text-center text-muted mt-3">
                    Todavía no hay alumnos registrados.
                </p>
            <?php endif; ?>

        </div>
    </div>