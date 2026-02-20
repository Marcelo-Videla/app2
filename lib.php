<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function slotLimits(): array
{
    return [
        1 => 7,
        2 => 2,
        3 => 2,
        4 => 1,
        5 => 1,
        6 => 1,
    ];
}

function allowedExtensions(): array
{
    return ['png', 'jpg', 'jpeg', 'pdf'];
}

function allowedMimeTypes(): array
{
    return [
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'pdf' => ['application/pdf'],
    ];
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function pullFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function allClients(): array
{
    $stmt = db()->query('SELECT * FROM clients ORDER BY id DESC');
    return $stmt->fetchAll();
}

function getClient(int $clientId): ?array
{
    $stmt = db()->prepare('SELECT * FROM clients WHERE id = :id');
    $stmt->execute([':id' => $clientId]);
    $client = $stmt->fetch();
    return $client ?: null;
}

function createClient(string $name, string $department, string $comments): int
{
    $stmt = db()->prepare(
        'INSERT INTO clients (name, department, comments, updated_at)
         VALUES (:name, :department, :comments, CURRENT_TIMESTAMP)'
    );
    $stmt->execute([
        ':name' => trim($name),
        ':department' => trim($department),
        ':comments' => trim($comments),
    ]);
    return (int) db()->lastInsertId();
}

function updateClient(int $clientId, string $department, string $comments): void
{
    $stmt = db()->prepare(
        'UPDATE clients
         SET department = :department, comments = :comments, updated_at = CURRENT_TIMESTAMP
         WHERE id = :id'
    );
    $stmt->execute([
        ':department' => trim($department),
        ':comments' => trim($comments),
        ':id' => $clientId,
    ]);
}

function deleteClient(int $clientId): void
{
    $stmt = db()->prepare('DELETE FROM clients WHERE id = :id');
    $stmt->execute([':id' => $clientId]);

    $clientUploadDir = __DIR__ . '/uploads/client_' . $clientId;
    if (is_dir($clientUploadDir)) {
        removeDirectoryRecursive($clientUploadDir);
    }
}

function removeDirectoryRecursive(string $directory): void
{
    $items = scandir($directory);
    if ($items === false) {
        return;
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $directory . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            removeDirectoryRecursive($path);
            continue;
        }
        @unlink($path);
    }

    @rmdir($directory);
}

function clientFiles(int $clientId): array
{
    $stmt = db()->prepare(
        'SELECT * FROM files WHERE client_id = :client_id ORDER BY slot ASC, id DESC'
    );
    $stmt->execute([':client_id' => $clientId]);
    return $stmt->fetchAll();
}

function clientFilesGroupedBySlot(int $clientId): array
{
    $grouped = [];
    foreach (array_keys(slotLimits()) as $slot) {
        $grouped[$slot] = [];
    }

    foreach (clientFiles($clientId) as $file) {
        $slot = (int) $file['slot'];
        if (!isset($grouped[$slot])) {
            $grouped[$slot] = [];
        }
        $grouped[$slot][] = $file;
    }

    return $grouped;
}

function filesCountBySlot(int $clientId): array
{
    $counts = [];
    foreach (array_keys(slotLimits()) as $slot) {
        $counts[$slot] = 0;
    }

    $stmt = db()->prepare(
        'SELECT slot, COUNT(*) AS total FROM files WHERE client_id = :client_id GROUP BY slot'
    );
    $stmt->execute([':client_id' => $clientId]);

    foreach ($stmt->fetchAll() as $row) {
        $counts[(int) $row['slot']] = (int) $row['total'];
    }

    return $counts;
}

function deleteFile(int $fileId): ?int
{
    $stmt = db()->prepare('SELECT id, client_id, file_path FROM files WHERE id = :id');
    $stmt->execute([':id' => $fileId]);
    $file = $stmt->fetch();
    if (!$file) {
        return null;
    }

    $absolutePath = __DIR__ . '/' . $file['file_path'];
    if (is_file($absolutePath)) {
        @unlink($absolutePath);
    }

    $delete = db()->prepare('DELETE FROM files WHERE id = :id');
    $delete->execute([':id' => $fileId]);

    return (int) $file['client_id'];
}

function uploadClientFiles(int $clientId, array $filesBySlot): array
{
    $errors = [];
    $limits = slotLimits();
    $counts = filesCountBySlot($clientId);
    $allowedExtensions = allowedExtensions();
    $allowedMimeTypes = allowedMimeTypes();
    $finfo = new finfo(FILEINFO_MIME_TYPE);

    foreach ($limits as $slot => $maxFiles) {
        $fieldName = 'slot_' . $slot;
        if (!isset($filesBySlot[$fieldName])) {
            continue;
        }

        $fileInput = $filesBySlot[$fieldName];
        $names = $fileInput['name'] ?? [];
        if (!is_array($names)) {
            $names = [$names];
        }
        $newFilesCount = 0;
        foreach ($names as $name) {
            if (trim((string) $name) !== '') {
                $newFilesCount++;
            }
        }

        if ($newFilesCount === 0) {
            continue;
        }

        if (($counts[$slot] + $newFilesCount) > $maxFiles) {
            $errors[] = "Casilla {$slot}: superas el límite de {$maxFiles} archivo(s).";
            continue;
        }

        for ($index = 0; $index < count($names); $index++) {
            $originalName = trim((string) ($fileInput['name'][$index] ?? ''));
            if ($originalName === '') {
                continue;
            }

            $errorCode = (int) ($fileInput['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            if ($errorCode !== UPLOAD_ERR_OK) {
                $errors[] = "Casilla {$slot}: error al subir {$originalName}.";
                continue;
            }

            $tmpPath = (string) ($fileInput['tmp_name'][$index] ?? '');
            if (!is_uploaded_file($tmpPath)) {
                $errors[] = "Casilla {$slot}: archivo inválido {$originalName}.";
                continue;
            }

            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if (!in_array($extension, $allowedExtensions, true)) {
                $errors[] = "Casilla {$slot}: tipo no permitido en {$originalName}.";
                continue;
            }

            $mimeType = (string) $finfo->file($tmpPath);
            if (!in_array($mimeType, $allowedMimeTypes[$extension], true)) {
                $errors[] = "Casilla {$slot}: el archivo {$originalName} no coincide con su tipo real.";
                continue;
            }

            $destinationDir = __DIR__ . '/uploads/client_' . $clientId . '/slot_' . $slot;
            if (!is_dir($destinationDir) && !mkdir($destinationDir, 0775, true) && !is_dir($destinationDir)) {
                $errors[] = "Casilla {$slot}: no se pudo crear el directorio de subida.";
                continue;
            }

            $safeName = bin2hex(random_bytes(16)) . '.' . $extension;
            $destinationPath = $destinationDir . '/' . $safeName;
            if (!move_uploaded_file($tmpPath, $destinationPath)) {
                $errors[] = "Casilla {$slot}: no se pudo guardar {$originalName}.";
                continue;
            }

            $relativePath = 'uploads/client_' . $clientId . '/slot_' . $slot . '/' . $safeName;
            $insert = db()->prepare(
                'INSERT INTO files (client_id, slot, original_name, file_path, mime_type)
                 VALUES (:client_id, :slot, :original_name, :file_path, :mime_type)'
            );
            $insert->execute([
                ':client_id' => $clientId,
                ':slot' => $slot,
                ':original_name' => $originalName,
                ':file_path' => $relativePath,
                ':mime_type' => $mimeType,
            ]);
        }
    }

    return $errors;
}

function clientSelectId(array $clients, ?int $requestedId): ?int
{
    if ($requestedId !== null) {
        foreach ($clients as $client) {
            if ((int) $client['id'] === $requestedId) {
                return $requestedId;
            }
        }
    }

    return isset($clients[0]['id']) ? (int) $clients[0]['id'] : null;
}

