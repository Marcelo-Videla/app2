<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/lib.php';

$action = $_POST['action'] ?? null;
$redirectClientId = isset($_POST['client_id']) ? (int) $_POST['client_id'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_string($action)) {
    try {
        switch ($action) {
            case 'create_client':
                $name = trim((string) ($_POST['name'] ?? ''));
                $department = trim((string) ($_POST['department'] ?? ''));
                $comments = trim((string) ($_POST['comments'] ?? ''));

                if ($name === '') {
                    throw new RuntimeException('El nombre del cliente es obligatorio.');
                }

                $newClientId = createClient($name, $department, $comments);
                setFlash('success', 'Cliente creado correctamente.');
                header('Location: index.php?client=' . $newClientId);
                exit;

            case 'update_client':
                $clientId = (int) ($_POST['client_id'] ?? 0);
                if ($clientId <= 0 || getClient($clientId) === null) {
                    throw new RuntimeException('Cliente no válido para actualizar.');
                }

                $department = trim((string) ($_POST['department'] ?? ''));
                $comments = trim((string) ($_POST['comments'] ?? ''));
                updateClient($clientId, $department, $comments);
                setFlash('success', 'Datos del cliente actualizados.');
                $redirectClientId = $clientId;
                break;

            case 'delete_client':
                $clientId = (int) ($_POST['client_id'] ?? 0);
                if ($clientId <= 0 || getClient($clientId) === null) {
                    throw new RuntimeException('Cliente no válido para eliminar.');
                }
                deleteClient($clientId);
                setFlash('success', 'Cliente eliminado.');
                $redirectClientId = null;
                break;

            case 'upload_files':
                $clientId = (int) ($_POST['client_id'] ?? 0);
                if ($clientId <= 0 || getClient($clientId) === null) {
                    throw new RuntimeException('Cliente no válido para subida.');
                }
                $errors = uploadClientFiles($clientId, $_FILES);
                if ($errors !== []) {
                    setFlash('error', implode(' ', $errors));
                } else {
                    setFlash('success', 'Archivos subidos correctamente.');
                }
                $redirectClientId = $clientId;
                break;

            case 'delete_file':
                $fileId = (int) ($_POST['file_id'] ?? 0);
                if ($fileId <= 0) {
                    throw new RuntimeException('Archivo no válido para eliminar.');
                }
                $clientId = deleteFile($fileId);
                if ($clientId === null) {
                    throw new RuntimeException('No se encontró el archivo.');
                }
                setFlash('success', 'Archivo eliminado.');
                $redirectClientId = $clientId;
                break;

            default:
                throw new RuntimeException('Acción no reconocida.');
        }
    } catch (Throwable $exception) {
        setFlash('error', $exception->getMessage());
    }

    $url = 'index.php';
    if ($redirectClientId !== null && $redirectClientId > 0) {
        $url .= '?client=' . $redirectClientId;
    }
    header('Location: ' . $url);
    exit;
}

$clients = allClients();
$requestedClientId = isset($_GET['client']) ? (int) $_GET['client'] : null;
$selectedClientId = clientSelectId($clients, $requestedClientId);
$selectedClient = $selectedClientId ? getClient($selectedClientId) : null;
$filesBySlot = $selectedClientId ? clientFilesGroupedBySlot($selectedClientId) : [];
$countsBySlot = $selectedClientId ? filesCountBySlot($selectedClientId) : [];
$flash = pullFlash();
$slotLimits = slotLimits();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistema de Documentación</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
<main class="container">
    <section class="panel">
        <h1>Sistema de documentación</h1>
        <?php if ($flash): ?>
            <div class="flash flash-<?= htmlspecialchars($flash['type']) ?>">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        <?php endif; ?>

        <h2>Agregar cliente</h2>
        <form method="post" class="form">
            <input type="hidden" name="action" value="create_client">
            <label>
                Nombre del cliente
                <input type="text" name="name" required maxlength="120">
            </label>
            <label>
                Departamento
                <input type="text" name="department" maxlength="120">
            </label>
            <label>
                Comentarios iniciales
                <textarea name="comments" rows="3" maxlength="2000"></textarea>
            </label>
            <button type="submit">Crear cliente</button>
        </form>
    </section>

    <section class="panel">
        <h2>Clientes</h2>
        <?php if ($clients === []): ?>
            <p class="muted">No hay clientes creados.</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Departamento</th>
                    <th>Acciones</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($clients as $client): ?>
                    <tr class="<?= $selectedClientId === (int) $client['id'] ? 'active-row' : '' ?>">
                        <td><?= htmlspecialchars($client['name']) ?></td>
                        <td><?= htmlspecialchars($client['department']) ?></td>
                        <td class="actions">
                            <a href="index.php?client=<?= (int) $client['id'] ?>">Abrir</a>
                            <form method="post" onsubmit="return confirm('¿Eliminar este cliente y sus archivos?');">
                                <input type="hidden" name="action" value="delete_client">
                                <input type="hidden" name="client_id" value="<?= (int) $client['id'] ?>">
                                <button type="submit" class="danger">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <?php if ($selectedClient): ?>
        <section class="panel">
            <h2>Cliente: <?= htmlspecialchars($selectedClient['name']) ?></h2>
            <form method="post" class="form">
                <input type="hidden" name="action" value="update_client">
                <input type="hidden" name="client_id" value="<?= (int) $selectedClient['id'] ?>">
                <label>
                    Departamento asignado
                    <input type="text" name="department" maxlength="120" value="<?= htmlspecialchars($selectedClient['department']) ?>">
                </label>
                <label>
                    Comentarios sobre documentación
                    <textarea name="comments" rows="5" maxlength="2000"><?= htmlspecialchars($selectedClient['comments']) ?></textarea>
                </label>
                <button type="submit">Guardar cambios</button>
            </form>
        </section>

        <section class="panel">
            <h2>Subida de archivos por casilla</h2>
            <p class="muted">Tipos permitidos: PNG, JPG, JPEG y PDF.</p>
            <form method="post" enctype="multipart/form-data" class="form upload-form">
                <input type="hidden" name="action" value="upload_files">
                <input type="hidden" name="client_id" value="<?= (int) $selectedClient['id'] ?>">

                <div class="slots-grid">
                    <?php foreach ($slotLimits as $slot => $limit): ?>
                        <article class="slot-card">
                            <h3>Casilla <?= $slot ?></h3>
                            <p class="muted">
                                Límite: <?= $limit ?> archivo(s).
                                Subidos: <?= (int) ($countsBySlot[$slot] ?? 0) ?>.
                            </p>
                            <input
                                type="file"
                                name="slot_<?= $slot ?>[]"
                                accept=".png,.jpg,.jpeg,.pdf"
                                data-slot="<?= $slot ?>"
                                data-max="<?= $limit ?>"
                                data-existing="<?= (int) ($countsBySlot[$slot] ?? 0) ?>"
                                <?= $limit > 1 ? 'multiple' : '' ?>
                            >

                            <?php if (!empty($filesBySlot[$slot])): ?>
                                <ul class="file-list">
                                    <?php foreach ($filesBySlot[$slot] as $file): ?>
                                        <li>
                                            <a href="<?= htmlspecialchars($file['file_path']) ?>" target="_blank" rel="noopener">
                                                <?= htmlspecialchars($file['original_name']) ?>
                                            </a>
                                            <form method="post" class="inline-form">
                                                <input type="hidden" name="action" value="delete_file">
                                                <input type="hidden" name="file_id" value="<?= (int) $file['id'] ?>">
                                                <button type="submit" class="danger">Quitar</button>
                                            </form>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="muted">Sin archivos todavía.</p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
                <button type="submit">Subir archivos</button>
            </form>
            <a class="button-link" href="print.php?client=<?= (int) $selectedClient['id'] ?>" target="_blank" rel="noopener">
                Imprimir / Guardar PDF por casilla
            </a>
        </section>
    <?php endif; ?>
</main>

<script src="assets/app.js"></script>
</body>
</html>

