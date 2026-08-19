# Guia para repetir la prueba visual de ConfigMotosAdj

Esta guia documenta como repetir la prueba visual del modulo `ConfigMotosAdj` usando una base local de XAMPP/MariaDB, sin conectarse a produccion.

La prueba busca demostrar este flujo:

```text
Usuario navega visualmente
-> entra a Parametros Motos
-> entra a Fechas de rutas
-> la pantalla consulta /ConfigMotosAdj/obtener por detras
-> el sistema lee config_motos_adj
-> se genera evidencia en log local
```

## 1. Archivos de apoyo disponibles

Estos archivos quedan como material de prueba y documentacion:

```text
docs/analisis-simulacion-datos.md
docs/informe_prueba_migracion_config_motos_adj.docx
scripts/migration_prueba_config_motos_adj_local.sql
scripts/probar_config_motos_adj_local.php
```

El sistema fue regresado a su comportamiento normal. Por eso, para repetir la prueba visual hay que reactivar temporalmente los cambios indicados en esta guia.

## 2. Base local requerida

La base local debe llamarse exactamente:

```sql
sparta_ddl_prueba
```

Debe existir la tabla:

```sql
config_motos_adj
```

Y debe existir el dato base:

```text
clave: tracking_ruta_dias_minimos
valor: 2
tipo_dato: int
```

Si se necesita recrear la estructura, ejecutar en DBeaver:

```sql
USE sparta_ddl_prueba;
```

Despues ejecutar:

```sql
CREATE TABLE IF NOT EXISTS config_motos_adj (
    id_config INT NOT NULL AUTO_INCREMENT,
    clave VARCHAR(120) NOT NULL,
    valor TEXT NULL,
    tipo_dato ENUM('int','string','bool','json') NOT NULL DEFAULT 'string',
    descripcion VARCHAR(255) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    actualizado_por INT NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_config),
    UNIQUE KEY uq_config_motos_adj_clave (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Luego insertar el seed:

```sql
INSERT INTO config_motos_adj (
    clave,
    valor,
    tipo_dato,
    descripcion,
    activo
)
SELECT
    'tracking_ruta_dias_minimos',
    '2',
    'int',
    'Dias minimos para considerar ruta tracking',
    1
WHERE NOT EXISTS (
    SELECT 1
    FROM config_motos_adj
    WHERE clave = 'tracking_ruta_dias_minimos'
);
```

Tambien se puede usar el archivo:

```text
scripts/migration_prueba_config_motos_adj_local.sql
```

Ese archivo incluye una guarda para abortar si la base activa no es `sparta_ddl_prueba`.

## 3. Usuario local de base de datos

Crear el usuario local de prueba con sentencias separadas:

```sql
CREATE USER IF NOT EXISTS 'sparta_probe'@'localhost' IDENTIFIED BY 'sparta_probe_123';
```

```sql
GRANT SELECT, INSERT, UPDATE ON sparta_ddl_prueba.* TO 'sparta_probe'@'localhost';
```

```sql
FLUSH PRIVILEGES;
```

Validar:

```sql
SELECT clave, valor, tipo_dato
FROM sparta_ddl_prueba.config_motos_adj
WHERE clave = 'tracking_ruta_dias_minimos';
```

Resultado esperado:

```text
tracking_ruta_dias_minimos | 2 | int
```

## 4. Configuracion local

Crear o conservar un archivo `.env` local en la raiz del proyecto:

```text
DB_HOST=127.0.0.1
DB_PUERTO=3306
DB_NAME=sparta_ddl_prueba
DB_USER=sparta_probe
DB_PASSWORD=sparta_probe_123

SPARTA_CONFIG_MOTOS_ADJ_WEB_PROBE=1
```

Nota: `.env` esta ignorado por Git. No debe subirse.

## 5. Cambios temporales requeridos para repetir la prueba visual

Estos cambios solo deben aplicarse de forma temporal para la demo local. Despues de probar, deben revertirse para dejar el sistema normal.

### 5.1. `backend/core/EnvLoader.php`

Permitir que el sistema lea `.env` de la raiz solo en ejecucion local o CLI.

Idea del cambio:

```php
$configuredPath = getenv('SPARTA_ENV_FILE') ?: '';
$projectLocalPath = dirname(__DIR__, 2) . '\\.env';
$defaultPath = 'C:\\xampp\\secure\\sparta_ledger.env';
$paths = [$configuredPath];
if (self::esEjecucionLocal() && is_file($projectLocalPath)) {
    $paths[] = $projectLocalPath;
}
$paths[] = $defaultPath;
$paths = array_values(array_unique(array_filter($paths)));
```

Y agregar metodo auxiliar:

```php
private static function esEjecucionLocal(): bool
{
    if (PHP_SAPI === 'cli') {
        return true;
    }

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host) ?? $host;

    return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
}
```

### 5.2. `public/index.php`

Agregar temporalmente las rutas publicas locales:

```php
'configmotosadj' => [
    'consulta',
    'obtener',
    'rutas',
    'webprobe',
],
```

Y evitar `SessionGuard` solo para rutas publicas:

```php
if (!$rutaPublicaSinLogin) {
    \Core\SessionGuard::validar();
}
```

Esto evita que la prueba local intente consultar tablas de sesion como `persona`, que no existen en `sparta_ddl_prueba`.

### 5.3. `backend/controllers/ConfigMotosAdj.php`

Agregar temporalmente un log condicionado en `obtener()`.

La idea es que `obtener()` siga respondiendo normal, pero registre evidencia cuando:

```text
SPARTA_CONFIG_MOTOS_ADJ_WEB_PROBE=1
REMOTE_ADDR es localhost
DB_NAME es sparta_ddl_prueba
```

Linea esperada en el log:

```text
OK web obtener: ConfigMotosAdj/obtener consulto config_motos_adj en sparta_ddl_prueba. clave=tracking_ruta_dias_minimos valor=2
```

Archivo de log:

```text
logs/prueba_config_motos_adj_web.log
```

## 6. Rutas para probar visualmente

Con Apache/XAMPP corriendo en el puerto `8088`, abrir:

```text
http://localhost:8088/ConfigMotosAdj/consulta
```

Luego hacer clic en:

```text
Ver fechas
```

Eso lleva a:

```text
http://localhost:8088/ConfigMotosAdj/rutas
```

La pantalla `rutas` ejecuta por detras:

```text
/ConfigMotosAdj/obtener
```

## 7. Validacion esperada

En pantalla debe verse el valor:

```text
2 dias
```

O el preview equivalente de anticipacion minima.

En el log debe aparecer una linea similar:

```text
[YYYY-MM-DD HH:MM:SS] OK web obtener: ConfigMotosAdj/obtener consulto config_motos_adj en sparta_ddl_prueba. clave=tracking_ruta_dias_minimos valor=2
```

## 8. Prueba tecnica alternativa

Si se quiere validar sin pantalla:

```text
http://localhost:8088/ConfigMotosAdj/obtener
```

Respuesta esperada para tracking:

```json
{
  "success": true,
  "datos": {
    "tracking": {
      "ruta_dias_minimos": 2
    }
  }
}
```

Puede aparecer `fad.disponible=false`. Eso es esperado en esta base local porque FAD depende de otras tablas/esquemas no incluidos en el piloto.

## 9. Cierre de la prueba

Al terminar la demo, regresar el sistema a su comportamiento normal:

```text
backend/core/EnvLoader.php
public/index.php
backend/controllers/ConfigMotosAdj.php
```

Los archivos de apoyo pueden quedarse:

```text
docs/analisis-simulacion-datos.md
docs/informe_prueba_migracion_config_motos_adj.docx
scripts/migration_prueba_config_motos_adj_local.sql
scripts/probar_config_motos_adj_local.php
```

El objetivo es conservar la evidencia y la propuesta, pero no dejar rutas publicas ni logs de prueba activos en el flujo normal.

## 10. Mensaje clave para presentar

La prueba demuestra que el sistema puede usar una tabla preparada previamente por migracion y seguir funcionando visualmente para el usuario.

Beneficio principal:

```text
La aplicacion no necesita crear o alterar tablas durante la navegacion normal.
La estructura puede prepararse antes, de forma revisada, versionada y controlada.
```
