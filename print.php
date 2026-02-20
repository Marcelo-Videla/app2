<?php
declare(strict_types=1);

require_once __DIR__ . '/lib.php';

$clientId = isset($_GET['client']) ? (int) $_GET['client'] : 0;
$client = $clientId > 0 ? getClient($clientId) : null;
$slotLimits = slotLimits();
$filesBySlot = $client ? clientFilesGroupedBySlot((int) $client['id']) : [];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Impresión - Documentación</title>
    <link rel="stylesheet" href="assets/styles.css">
    <style>
        body {
            background: #fff;
        }
        .print-toolbar {
            position: sticky;
            top: 0;
            padding: 12px;
            background: #fff;
            border-bottom: 1px solid #ddd;
            z-index: 10;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        .slot-page {
            page-break-after: always;
            border: 1px solid #ddd;
            margin: 16px auto;
            max-width: 900px;
            padding: 20px;
        }
        .slot-page:last-child {
            page-break-after: auto;
        }
        .preview-image {
            max-width: 100%;
            max-height: 680px;
            border: 1px solid #e4e4e4;
            display: block;
        }
        .preview-pdf {
            width: 100%;
            height: 720px;
            border: 1px solid #e4e4e4;
        }
        .file-block {
            margin-top: 16px;
            margin-bottom: 24px;
        }
        @media print {
            .print-toolbar {
                display: none;
            }
            .slot-page {
                border: none;
                margin: 0;
                padding: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
<?php if (!$client): ?>
    <main class="container">
        <section class="panel">
            <h1>Cliente no encontrado</h1>
            <p>Regresa al sistema y selecciona un cliente válido.</p>
        </section>
    </main>
<?php else: ?>
    <div class="print-toolbar">
        <button onclick="window.print()">Imprimir / Guardar PDF</button>
        <a class="button-link" href="index.php?client=<?= (int) $client['id'] ?>">Volver</a>
    </div>

    <?php foreach ($slotLimits as $slot => $limit): ?>
        <section class="slot-page">
            <h1>Cliente: <?= htmlspecialchars($client['name']) ?></h1>
            <h2>Casilla <?= $slot ?> (máximo <?= $limit ?>)</h2>
            <p><strong>Departamento:</strong> <?= htmlspecialchars($client['department']) ?></p>
            <p><strong>Comentarios:</strong> <?= nl2br(htmlspecialchars($client['comments'])) ?></p>

            <?php if (empty($filesBySlot[$slot])): ?>
                <p class="muted">No hay archivos cargados en esta casilla.</p>
            <?php else: ?>
                <?php foreach ($filesBySlot[$slot] as $file): ?>
                    <?php
                    $extension = strtolower(pathinfo((string) $file['original_name'], PATHINFO_EXTENSION));
                    $path = htmlspecialchars($file['file_path']);
                    ?>
                    <article class="file-block">
                        <p><strong>Archivo:</strong> <?= htmlspecialchars($file['original_name']) ?></p>
                        <?php if (in_array($extension, ['png', 'jpg', 'jpeg'], true)): ?>
                            <img class="preview-image" src="<?= $path ?>" alt="<?= htmlspecialchars($file['original_name']) ?>">
                        <?php elseif ($extension === 'pdf'): ?>
                            <object class="preview-pdf" data="<?= $path ?>" type="application/pdf">
                                <p>Tu navegador no puede previsualizar este PDF.
                                    <a href="<?= $path ?>" target="_blank" rel="noopener">Abrir archivo</a>
                                </p>
                            </object>
                        <?php else: ?>
                            <p>Formato no previsualizable.
                                <a href="<?= $path ?>" target="_blank" rel="noopener">Abrir archivo</a>
                            </p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>

