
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
                            <th>Horas semanales</th>
                            <th>Descripción</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($asignaturas as $asignatura): ?>
                            <tr>
                                <td><?= $esc($asignatura->getCodigo()) ?></td>
                                <td><?= $esc($asignatura->getNombre()) ?></td>
                                <td><?= (int) $asignatura->getHorasSemanales() ?></td>
                                <td><?= $esc($asignatura->getDescripcion() ?? '—') ?></td>
                                <td>
                                    <?php if ($asignatura->estaActiva()): ?>
                                        <span class="badge bg-success">Activa</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactiva</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a
                                        href="index.php?page=asignaturas-editar&id=<?= (int) $asignatura->getIdAsignatura() ?>"
                                        class="btn btn-sm btn-primary">
                                        Editar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (empty($asignaturas)): ?>
                <p class="text-center text-muted mt-3">
                    No hay asignaturas registradas.
                </p>
            <?php endif; ?>
        </div>
    </div>