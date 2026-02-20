# Sistema de documentación (PHP + JS + HTML)

## Requisitos
- PHP 8+ con extensión `pdo_sqlite` habilitada.

## Ejecutar
```bash
cd /Users/marcelodiac/codex/Marcelo
php -S localhost:8000
```

Abrir:
- `http://localhost:8000/index.php`

## Funcionalidad incluida
- 6 casillas de carga con límites:
  - Casilla 1: 7 archivos
  - Casilla 2 y 3: 2 archivos cada una
  - Casilla 4, 5 y 6: 1 archivo cada una
- Archivos permitidos: `png`, `jpg`, `jpeg`, `pdf`
- Alta y baja de clientes
- Asignación de departamento por cliente
- Comentarios de seguimiento de documentación
- Eliminación de archivos individuales
- Vista de impresión por cliente y por casilla para usar **Imprimir / Guardar PDF**

## Deploy en Render
- Tipo de servicio: `Web Services` (no `Static Sites`)
- Runtime: `Docker` (usa el `Dockerfile` incluido)
- Persistent Disk:
  - Name: `storage`
  - Mount Path: `/var/data`
  - Size: `1 GB` (o más)
- Variables de entorno opcionales:
  - `PERSIST_DIR=/var/data` (ya es el valor por defecto)

Al desplegar, abre:
- `https://tu-servicio.onrender.com/index.php`
