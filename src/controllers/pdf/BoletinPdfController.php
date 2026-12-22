<?php

namespace App\controllers\pdf;

use App\models\Usuario;
use App\services\BoletinPdfService;

class BoletinPdfController
{
    public function __construct(
        private BoletinPdfService $boletinPdfService
    ) {}

    
    public function descargar(
        Usuario $solicitante,
        int $idMatricula
    ): void {
        $pdf = $this->boletinPdfService->generar(
            $solicitante->getIdUsuario(),
            $idMatricula
        );

        $nombreArchivo = $this->boletinPdfService
            ->obtenerNombreArchivo($idMatricula);

        header('Content-Type: application/pdf');

        header(
            'Content-Disposition: attachment; filename="' .
            $nombreArchivo . '"'
        );

        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-store');

        echo $pdf;
        exit;
    }



    



}
