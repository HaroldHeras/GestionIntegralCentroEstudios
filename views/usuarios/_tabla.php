<!-- Tabla -->
    <div class="card shadow-sm">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">

                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($usuarios as $usuarioListado): ?>
                            <tr>
                                <td>
                                    <?= $usuarioListado->getIdUsuario() ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $usuarioListado->getNombreUsuario(),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $usuarioListado->getEmail(),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        ucfirst($usuarioListado->getRol()->value),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?php if ($usuarioListado->estaActivo()): ?>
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
                                        href="index.php?page=usuarios-editar&id=<?= $usuarioListado->getIdUsuario() ?>"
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

            <?php if (empty($usuarios)): ?>
                <p class="text-center text-muted mt-3">
                    No hay usuarios registrados.
                </p>
            <?php endif; ?>

        </div>
    </div>