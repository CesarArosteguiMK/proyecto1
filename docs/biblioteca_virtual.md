# Biblioteca Virtual

El módulo usa el esquema aislado configurado en `BIBLIOTECA_DB_NAME`; durante el desarrollo su valor esperado es `sparta_ddl_prueba`.

## Migración

Ejecutar `scripts/migration_biblioteca_virtual.php`. El archivo SQL asociado es el entregable para solicitar el pase a producción. No contiene referencias a tablas actuales de Capital Humano: los usuarios se guardan únicamente como identificadores para que el entorno de prueba permanezca aislado.

## Permisos propuestos

| ID | Nombre |
| --- | --- |
| 2100 | Biblioteca Virtual: consulta |
| 2101 | Biblioteca Virtual: administración |
| 2102 | Biblioteca Virtual: aprobación |
| 2103 | Biblioteca Virtual: publicación |
| 2104 | Biblioteca Virtual: auditoría |

Para producción, éstos se deben registrar en `modulos_web` y asignar en `asigna_modulo_web` mediante una migración aprobada.

## Seguridad

Los PDF se guardan fuera de `public`, en `backend/storage/biblioteca_virtual`. El navegador sólo los recibe desde el endpoint `BibliotecaVirtual/descargar`, que valida sesión, permiso, publicación y vigencia. Se acepta exclusivamente PDF con MIME real `application/pdf` y un máximo de 25 MB.
