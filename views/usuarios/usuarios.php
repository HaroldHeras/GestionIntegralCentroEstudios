<h1>Gestión de usuarios</h1>

<table>
    <thead>
        <tr>
            <th>Nombre</th>
            <th>Email</th>
            <th>Rol</th>
            <th>Estado</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($usuarios as $usuarioListado): ?>
            <tr>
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
                        $usuarioListado->getRol()->value,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </td>
                <td>
                    <?= $usuarioListado->estaActivo()
                        ? 'Activo'
                        : 'Inactivo' ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>