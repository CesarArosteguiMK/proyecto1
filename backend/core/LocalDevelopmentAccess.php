<?php

namespace Core;

/**
 * Habilita accesos de desarrollo de forma explícita y solo en localhost.
 * La lista permitida vive en un archivo local ignorado por Git.
 */
final class LocalDevelopmentAccess
{
    private const CONFIG_PATH = RAIZ . '/config/local_module_access.php';

    public static function allows(string $module): bool
    {
        $config = self::configuration();
        return !empty($config['modules'][$module]['enabled']);
    }

    /** Módulos habilitados para mostrar en el panel visual de desarrollo local. */
    public static function menuItems(): array
    {
        $config = self::configuration();
        $items = [];
        foreach ((array) ($config['modules'] ?? []) as $key => $module) {
            if (!is_array($module) || empty($module['enabled'])) continue;
            $url = trim((string) ($module['url'] ?? ''));
            if ($url === '' || !str_starts_with($url, '/') || str_starts_with($url, '//')) continue;
            $items[] = [
                'key' => (string) $key,
                'label' => trim((string) ($module['label'] ?? $key)),
                'url' => $url,
                'description' => trim((string) ($module['description'] ?? '')),
            ];
        }
        return $items;
    }

    public static function panelAvailable(): bool
    {
        return self::configuration() !== [];
    }

    private static function configuration(): array
    {
        if (!self::isLocalRequest() || !is_file(self::CONFIG_PATH)) return [];
        $config = require self::CONFIG_PATH;
        return is_array($config) && !empty($config['enabled']) ? $config : [];
    }

    private static function isLocalRequest(): bool
    {
        $host = trim(strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '')), '[]');
        if (substr_count($host, ':') === 1) $host = explode(':', $host, 2)[0];
        return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    }
}
