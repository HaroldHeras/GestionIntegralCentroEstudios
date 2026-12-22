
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
                            <th>Nombre</th>
                            <th>Año académico</th>
                            <th>Fecha de inicio</th>
                            <th>Fecha de fin</th>
                            <th>Porcentaje</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($evaluaciones as $evaluacion): ?>
                            <tr>
                                <td>
                                    <?= $esc($evaluacion->getNombre()) ?>
                                </td>

                                <td>
                                    <?= $esc($evaluacion->getAnioAcademico()) ?>
                                </td>

                                <td>
                                    <?= $evaluacion->getFechaInicio()->format('d/m/Y') ?>
                                </td>

                                <td>
                                    <?= $evaluacion->getFechaFin()->format('d/m/Y') ?>
                                </td>

                                <td>
                                    <?= $evaluacion->getPorcentaje() !== null
                                        ? $esc($evaluacion->getPorcentaje()) . ' %'
                                        : '—' ?>
                                </td>

                                <td>
                                    <a
                                        href="index.php?page=evaluaciones-editar&id=<?= (int) $evaluacion->getIdEvaluacion() ?>"
                                        class="btn btn-sm btn-primary">
                                        Editar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

            <?php if (empty($evaluaciones)): ?>
                <p class="text-center text-muted mt-3">
                    Todavía no hay evaluaciones registradas.
                </p>
            <?php endif; ?>

        </div>
    </div>