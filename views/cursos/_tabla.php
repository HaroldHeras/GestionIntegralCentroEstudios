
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
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Nivel / Grupo</th>
                            <th>Año académico</th>
                            <th>Turno</th>
                            <th>Fechas</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cursos as $curso): ?>
                            <tr>
                                <td><?= $esc($curso->getCodigo()) ?></td>
                                <td><?= $esc($curso->getNombre()) ?></td>
                                <td>
                                    <?= $esc($curso->getNivel()) ?>
                                    /
                                    <?= $esc($curso->getGrupo()) ?>
                                </td>
                                <td><?= $esc($curso->getAnioAcademico()) ?></td>
                                <td><?= $esc(ucfirst($curso->getTurno())) ?></td>
                                <td>
                                    <?= $curso->getFechaInicio()->format('d/m/Y') ?>
                                    -
                                    <?= $curso->getFechaFin()->format('d/m/Y') ?>
                                </td>
                                <td>
                                    <?php if ($curso->estaActivo()): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a
                                        href="index.php?page=cursos-editar&id=<?= (int) $curso->getIdCurso() ?>"
                                        class="btn btn-sm btn-primary">
                                        Editar
                                    </a>
                                    <a
                                        href="index.php?page=cursos-profesores&id=<?= (int) $curso->getIdCurso() ?>"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        Gestionar profesores
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (empty($cursos)): ?>
                <p class="text-center text-muted mt-3">
                    No hay cursos registrados.
                </p>
            <?php endif; ?>
        </div>
    </div>