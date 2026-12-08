<?php

class Layout extends Proxy {

    protected static $views;

    public function __construct(array $lot) {
        foreach ($lot as $k => $v) {
            $this->{$k} = $v;
        }
        if (is_string($name = State::get('x.layout.name')) && "" !== ($name = basename($name)) && '.' !== $name && '..' !== $name) {
            $this->name = $name;
        }
    }

    public static function __callStatic(string $kin, array $lot = []) {
        if (parent::_($kin)) {
            return parent::__callStatic($kin, $lot);
        }
        $kin = p2f($kin);
        // `self::fake('foo/bar', ['key' => 'value'])`
        if ($lot) {
            // `self::fake(['key' => 'value'])`
            if (is_array($lot[0])) {
                // → is equal to `self::fake("", ['key' => 'value'])`
                array_unshift($lot, "");
            }
            $kin = trim($kin . '/' . array_shift($lot), '/');
        }
        return self::get($kin, ...$lot);
    }

    public static function get($view, array $lot = [], ?int $status = null) {
        if (!$value = self::has($view)) {
            return null;
        }
        if (isset($status) && !headers_sent()) {
            status($status);
        }
        if (is_callable($value)) {
            return call_user_func($value, $view, $lot, $status);
        }
        if (is_file($value)) {
            $lot['layout'] = new static([
                'lot' => $lot,
                'name' => strstr(substr($value, strlen(dirname(__DIR__, 4) . D . 'y' . D)), D, true),
                'path' => $value,
                'status' => $status,
                'view' => $view
            ]);
            return (static function ($lot) {
                ob_start();
                extract(lot($lot), EXTR_SKIP);
                require $layout->path;
                return ob_get_clean();
            })($lot);
        }
        return null;
    }

    public static function has($view) {
        if ($path = self::path($view)) {
            return $path;
        }
        if (is_array($view)) {
            foreach ($view as $k) {
                if (false !== ($r = self::has($k))) {
                    return $r;
                }
            }
            return false;
        }
        $c = static::class;
        foreach (step(strtr($view, D, '/'), '/') as $k) {
            if (is_callable($r = self::$views[$c][1][$k] ?? 0) && !isset(self::$views[$c][0][$k])) {
                return $r;
            }
        }
        return false;
    }

    public static function path($view) {
        $c = static::class;
        $path = dirname(__DIR__, 4) . D . 'y';
        if (is_string($view)) {
            // Full path, be quick!
            if (0 === strpos($view = strtr($view, '/', D), PATH . D) && is_file($view)) {
                return $view;
            }
            $view = strtr($view, D, '/');
            // Added by the `Layout::set()`
            if (isset(self::$views[$c][1][$view]) && is_string(self::$views[$c][1][$view]) && !isset(self::$views[$c][0][$view])) {
                return exist(self::$views[$c][1][$view], 1) ?: null;
            }
            // Guessing…
            $views = array_unique(array_values(step($view, '/')));
        } else {
            $views = (array) $view;
        }
        // I’m planning to add an ability to manually set the active layout via state to allow user(s) to load different
        // layout(s) based on certain condition(s). User(s) can install multiple layout(s) in the `.\boot\y` folder and
        // name their `index.php` as `.index.php` so that it won’t be recognized as the active layout. Then, a state
        // value can determine which in-active layout should be recognized as the active layout.
        if (!is_string($name = State::get('x.layout.name')) || "" === ($name = basename($name)) || '.' === $name || '..' === $name) {
            $name = "";
        }
        if ("" !== $name) {
            // Force to load `.index.php` file as if it were `index.php`
            if (is_file($f = $path . D . $name . D . '.index.php')) {
                require $f;
            }
        }
        $files = [];
        foreach ($views as $view) {
            if (!is_string($view)) {
                continue;
            }
            $view = strtr($view, '/', D);
            if ("" !== $name) {
                $files[] = $path . D . $name . D . $view . '.phtml';
                continue;
            }
            // Iterate over the `.\boot\y` folder to find “active” layout(s)
            foreach (g($path, 0) as $k => $v) {
                if (!is_file($k . D . 'index.php') || '.' === basename($k)[0]) {
                    continue;
                }
                $files[] = $k . D . $view . '.phtml';
            }
        }
        return exist($files) ?: null;
    }

    public static function let($view = null) {
        if (is_array($view)) {
            foreach ($view as $v) {
                self::let($v);
            }
        } else if (isset($view)) {
            $c = static::class;
            $view = strtr($view, D, '/');
            self::$views[$c][0][$view] = 1;
            unset(self::$views[$c][1][$view]);
        } else {
            self::$views[$c] = [];
        }
    }

    public static function set($view, $value) {
        if (is_array($view)) {
            foreach ($view as $k => $v) {
                self::set($k, $v);
            }
        } else {
            $c = static::class;
            $view = strtr($view, D, '/');
            if (!isset(self::$views[$c][0][$view])) {
                self::$views[$c][1][$view] = $value;
            }
        }
    }

    public $lot;
    public $name;
    public $path;
    public $status;
    public $view;

}