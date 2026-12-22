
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
                            <th>Alumno</th>
                            <th>Curso</th>
                            <th>Año académico</th>
                            <th>Fecha matrícula</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($matriculas as $matricula): ?>

                            <?php
                            $estado = $matricula['estado'];

                            $claseEstado = match ($estado) {
                                'activa' => 'bg-success',
                                'baja' => 'bg-danger',
                                'finalizada' => 'bg-secondary',
                                default => 'bg-secondary'
                            };
                            ?>

                            <tr>
                                <td>
                                    <?= $esc(
                                        $matricula['nombre_alumno'] . ' ' .
                                        $matricula['apellidos_alumno']
                                    ) ?>
                                </td>

                                <td>
                                    <?= $esc(
                                        $matricula['nombre_curso'] . ' - ' .
                                        $matricula['grupo']
                                    ) ?>
                                </td>

                                <td>
                                    <?= $esc($matricula['anio_academico']) ?>
                                </td>

                                <td>
                                    <?= $esc(
                                        date(
                                            'd/m/Y',
                                            strtotime($matricula['fecha_matricula'])
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <span class="badge <?= $claseEstado ?>">
                                        <?= $esc(ucfirst($estado)) ?>
                                    </span>
                                </td>

                                <td>
                                    <a
                                        href="index.php?page=matriculas-editar&id=<?= (int) $matricula['id_matricula'] ?>"
                                        class="btn btn-sm btn-primary">
                                        Editar
                                    </a>
                                    <a
                                        href="index.php?page=matriculas-boletin&id=<?= (int) $matricula['id_matricula'] ?>"
                                        class="btn btn-sm btn-outline-danger"
                                    >
                                        Descargar PDF
                                    </a>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (empty($matriculas)): ?>
                <p class="text-center text-muted mt-3">
                    Todavía no hay matrículas registradas.
                </p>
            <?php endif; ?>

        </div>
    </div>