<?php
/**
 * FeatureStore - small JSON document store for panel feature settings.
 * Files live in data/features/<name>.json and are written atomically.
 */
class FeatureStore {
    private $dir;

    public function __construct($dir = null) {
        $this->dir = $dir ?: dirname(__DIR__, 2) . '/data/features';
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0750, true);
        }
    }

    public function path($name) {
        $name = preg_replace('/[^a-z0-9_\-]/i', '', $name);
        return $this->dir . '/' . $name . '.json';
    }

    public function get($name, $default = []) {
        $file = $this->path($name);
        if (!is_file($file)) return $default;
        $data = json_decode((string)@file_get_contents($file), true);
        return is_array($data) ? $data : $default;
    }

    public function put($name, $data) {
        $file = $this->path($name);
        $tmp  = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if (@file_put_contents($tmp, $json, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write settings file');
        }
        @chmod($tmp, 0640);
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            throw new RuntimeException('Unable to save settings file');
        }
        return true;
    }

    public function merge($name, array $patch) {
        $data = $this->get($name, []);
        $data = array_replace_recursive($data, $patch);
        $this->put($name, $data);
        return $data;
    }
}
