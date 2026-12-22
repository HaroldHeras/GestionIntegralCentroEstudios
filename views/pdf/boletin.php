
<?php

$esc = static fn($valor): string =>
    htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$fechaEmision = (new DateTimeImmutable())
    ->format('d/m/Y');

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">

<style>
    @page {
        margin: 35px 40px;
    }

    body {
        font-family: "DejaVu Sans", sans-serif;
        font-size: 10px;
        color: #222;
    }

    h1 {
        font-size: 20px;
        margin-bottom: 5px;
        color: #183153;
    }

    h2 {
        font-size: 12px;
        margin-top: 24px;
        color: #183153;
    }

    .subtitulo {
        color: #666;
        font-size: 11px;
    }

    .datos {
        margin-top: 25px;
        padding: 12px;
        background: #f3f5f8;
    }

    .datos p {
        margin: 5px 0;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 12px;
    }

    th, td {
        padding: 9px 7px;
        border: 1px solid #ddd;
        text-align: left;
    }

    th {
        background: #183153;
        color: white;
    }

    .nota {
        text-align: center;
        font-weight: bold;
    }

    tr {
        page-break-inside: avoid;
    }

    .pie {
        margin-top: 25px;
        font-size: 9px;
        color: #666;
    }
</style>
</head>

<body>

<h1>Boletín de calificaciones</h1>
<div class="subtitulo">
    Centro de Estudios · Informe académico
</div>

<div class="datos">
    <p>
        <strong>Alumno:</strong>
        <?= $esc(
            $alumno->getNombre() . ' ' .
            $alumno->getApellidos()
        ) ?>
    </p>

    <p>
        <strong>Curso:</strong>
        <?= $esc($curso->getNombre()) ?>
    </p>

    <p>
        <strong>Grupo:</strong>
        <?= $esc($curso->getGrupo()) ?>
    </p>

    <p>
        <strong>Año académico:</strong>
        <?= $esc($curso->getAnioAcademico()) ?>
    </p>

    <p>
        <strong>Estado de matrícula:</strong>
        <?= $esc($matricula->getEstado()->value) ?>
    </p>
</div>

<h2>Resultados académicos</h2>

<table>
    <thead>
        <tr>
            <th>Asignatura</th>
            <th>Evaluación</th>
            <th>Profesor</th>
            <th>Nota</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($calificaciones as $fila): ?>
            <tr>
                <td>
                    <?= $esc($fila['nombre_asignatura']) ?>
                </td>

                <td>
                    <?= $esc($fila['nombre_evaluacion']) ?>
                </td>

                <td>
                    <?= $esc(
                        $fila['nombre_profesor'] . ' ' .
                        $fila['apellidos_profesor']
                    ) ?>
                </td>

                <td class="nota">
                    <?= $esc(
                        number_format(
                            (float) $fila['nota'],
                            2,
                            ',',
                            ''
                        )
                    ) ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if (empty($calificaciones)): ?>
    <p>No hay calificaciones registradas para esta matrícula.</p>
<?php endif; ?>

<div class="pie">
    <p>
        Fecha de emisión: <?= $esc($fechaEmision) ?>
    </p>

    <p>
        Documento generado por el CRM Educativo.
        Las calificaciones reflejan los registros disponibles
        en el momento de la emisión.
    </p>
</div>

</body>
</html>
