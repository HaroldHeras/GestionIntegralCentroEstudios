
<?php
$valoresAnteriores = $valoresAnteriores ?? [];

$esEdicion = isset($alumnoEditar);

$datosActuales = [];

if ($esEdicion) {
    $datosActuales = [
        'nie' => $alumnoEditar->getNie(),
        'nif' => $alumnoEditar->getNif(),
        'nombre' => $alumnoEditar->getNombre(),
        'apellidos' => $alumnoEditar->getApellidos(),
        'fecha_nacimiento' => $alumnoEditar
            ->getFechaNacimiento()->format('Y-m-d'),
        'telefono' => $alumnoEditar->getTelefono(),
        'email' => $alumnoEditar->getEmail(),
        'direccion' => $alumnoEditar->getDireccion(),
        'localidad' => $alumnoEditar->getLocalidad(),
        'codigo_postal' => $alumnoEditar->getCodigoPostal(),
        'nombre_tutor' => $alumnoEditar->getNombreTutor(),
        'telefono_tutor' => $alumnoEditar->getTelefonoTutor(),
        'email_tutor' => $alumnoEditar->getEmailTutor()
    ];
}

$valor = static function (string $campo) use (
    $valoresAnteriores,
    $datosActuales
): string {
    return htmlspecialchars(
        (string) ($valoresAnteriores[$campo]
            ?? $datosActuales[$campo]
            ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$activo = $valoresAnteriores['activo']
    ?? ($esEdicion ? $alumnoEditar->estaActivo() : true);

$secciones = [
    'Datos personales' => [
        'nie' => ['NIE', 'text', 20, true],
        'nif' => ['NIF (opcional)', 'text', 15, false],
        'nombre' => ['Nombre', 'text', 80, true],
        'apellidos' => ['Apellidos', 'text', 120, true],
        'fecha_nacimiento' => ['Fecha de nacimiento', 'date', null, true]
    ],
    'Datos de contacto' => [
        'telefono' => ['Teléfono (opcional)', 'tel', 20, false],
        'email' => ['Email (opcional)', 'email', 150, false],
        'direccion' => ['Dirección', 'text', 255, true],
        'localidad' => ['Localidad', 'text', 100, true],
        'codigo_postal' => ['Código postal', 'text', 10, true]
    ],
    'Datos del tutor' => [
        'nombre_tutor' => ['Nombre del tutor', 'text', 150, true],
        'telefono_tutor' => ['Teléfono del tutor', 'tel', 20, true],
        'email_tutor' => ['Email del tutor (opcional)', 'email', 150, false]
    ]
];

$titulo = $esEdicion ? 'Editar alumno' : 'Registrar alumno';
$rutaFormulario = $esEdicion ? 'alumnos-editar' : 'alumnos-crear';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= $titulo ?> | CRM Educativo</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php?page=dashboard">
            CRM Educativo
        </a>
    </div>
</nav>

<main class="container py-5" style="max-width: 900px;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= $titulo ?></h1>

        <a href="index.php?page=dashboard&amp;tab=alumnos"
           class="btn btn-outline-secondary">
            Volver
        </a>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars(
                $error_message,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body p-4">

            <form method="POST"
                  action="index.php?page=<?= $rutaFormulario ?>">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['csrf_token'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

                <?php if ($esEdicion): ?>
                    <input
                        type="hidden"
                        name="id_alumno"
                        value="<?= (int) $alumnoEditar->getIdAlumno() ?>"
                    >
                <?php endif; ?>

                <?php foreach ($secciones as $tituloSeccion => $campos): ?>

                    <h2 class="h5 mb-3">
                        <?= htmlspecialchars(
                            $tituloSeccion,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </h2>

                    <div class="row g-3 mb-4">

                        <?php foreach ($campos as $campo => $config): ?>
                            <?php
                            [$etiqueta, $tipo, $maximo, $obligatorio] = $config;
                            ?>

                            <div class="col-md-6">

                                <label for="<?= $campo ?>"
                                       class="form-label">
                                    <?= htmlspecialchars(
                                        $etiqueta,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </label>

                                <input
                                    type="<?= $tipo ?>"
                                    class="form-control"
                                    id="<?= $campo ?>"
                                    name="<?= $campo ?>"
                                    <?= $maximo !== null
                                        ? 'maxlength="' . $maximo . '"'
                                        : '' ?>
                                    <?= $obligatorio ? 'required' : '' ?>
                                    value="<?= $valor($campo) ?>"
                                >

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <hr class="my-4">

                <?php endforeach; ?>

                <?php if ($esEdicion): ?>

                    <h2 class="h5 mb-3">Estado del alumno</h2>

                    <div class="form-check form-switch mb-4">

                        <input
                            class="form-check-input"
                            type="checkbox"
                            role="switch"
                            id="activo"
                            name="activo"
                            value="1"
                            <?= $activo ? 'checked' : '' ?>
                        >

                        <label class="form-check-label" for="activo">
                            Alumno activo
                        </label>

                    </div>

                <?php endif; ?>

                <div class="d-flex justify-content-end gap-2">

                    <a href="index.php?page=dashboard&amp;tab=alumnos"
                       class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit"
                            class="btn btn-success">

                        <?= $esEdicion
                            ? 'Guardar cambios'
                            : 'Registrar alumno' ?>

                    </button>

                </div>

            </form>

        </div>
    </div>

</main>
</body>
</html>
