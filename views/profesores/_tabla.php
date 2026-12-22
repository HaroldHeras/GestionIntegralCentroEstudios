<div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">

                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Profesor</th>
                            <th>NIF</th>
                            <th>Email</th>
                            <th>Especialidad</th>
                            <th>Estado</th>
                            <th>Acceso CRM</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($profesores as $profesor): ?>
                            <tr>
                                <td><?= (int) $profesor->getIdProfesor() ?></td>

                                <td>
                                    <?= htmlspecialchars(
                                        $profesor->getNombre() . ' ' .
                                        $profesor->getApellidos(),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $profesor->getNif(),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $profesor->getEmail(),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $profesor->getEspecialidad(),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?php if ($profesor->estaActivo()): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($profesor->getIdUsuario() !== null): ?>
                                        <span class="badge bg-primary">Vinculado</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Sin acceso</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($profesor->getIdUsuario() === null): ?>
                                        <a
                                            href="index.php?page=profesores-acceso&id=<?= (int) $profesor->getIdProfesor() ?>"
                                            class="btn btn-sm btn-primary"
                                        >
                                            Dar acceso
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small"> </span>
                                    <?php endif; ?>
                                    <a
                                        href="index.php?page=profesores-editar&id=<?= (int) $profesor->getIdProfesor() ?>"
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

            <?php if (empty($profesores)): ?>
                <p class="text-center text-muted mt-3">
                    Todavía no hay profesores registrados.
                </p>
            <?php endif; ?>
        </div>
    </div>