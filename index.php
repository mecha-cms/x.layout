<?php

namespace {
    _top('date', _top('time', new Time($_SERVER['REQUEST_TIME'] ?? time())));
    // Alias for `State`
    class_alias('State', 'Site');
    // Alias for `Time`
    class_alias('Time', 'Date');
    // Alias for `$state`
    _top('site', $site = $state);
    // Default layout title
    _top('t', $t = new Lot([$state->title], ' &#x00b7; '));
}

namespace x\layout {
    use HTML, Hook, Layout, State;
    use const JSON_HEX_AMP, JSON_HEX_APOS, JSON_HEX_QUOT, JSON_HEX_TAG, JSON_PRESERVE_ZERO_FRACTION, JSON_UNESCAPED_UNICODE;
    use function _lot, _status, _type;
    use function array_filter, array_is_list, array_keys, array_merge, array_replace_recursive, array_unique, error_get_last, extract, implode, is_array, is_int, is_object, json_encode, ob_end_flush, ob_get_clean, ob_get_length, ob_gzhandler, ob_start, preg_split, sort, strpos, strspn, substr, substr_replace, trim;
    function content($content) {
        if (!$content || false === strpos($content, '</')) {
            return $content;
        }
        // Capture the `<html>` part
        if (false !== ($a = strpos($content, '<html')) && strspn($content, " \f\n\r\t\v", $a + 5)) {
            if (false !== ($b = strpos($content, '>', $a))) {
                $e = new HTML(substr($content, $a, ($b + 1) - $a));
                if (isset($e['class'])) {
                    $c = true === $e['class'] ? [] : preg_split('/\s+/', $e['class'] ?? "");
                    $c = array_unique(array_merge($c, array_keys(array_filter((array) State::get('q.state', true)))));
                    sort($c); // Sort class name(s)
                    $e['class'] = "" !== ($c = trim(implode(' ', $c))) ? $c : true;
                }
                return substr_replace($content, (string) $e, $a, ($b + 1) - $a);
            }
        }
        return $content;
    }
    function get_() {
        extract(_top());
        $content = Hook::hit('route', [null, $link->path, $link->query, $link->hash]);
        if (is_array($content) || is_object($content)) {
            if (!$error = error_get_last()) {
                _type('application/json');
            }
            _status($error ? 400 : 200);
            echo json_encode($content, JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_UNICODE);
        } else {
            echo $content;
        }
    }
    function route($content, $path) {
        ob_start();
        ob_start(error_get_last() ? null : ob_gzhandler(...));
        if (is_array($content)) {
            $content = new Layout(array_is_list($content) ? [
                'lot' => $content[1] ?? [],
                'status' => $content[0] ?? 403
            ] : array_replace_recursive([
                'lot' => [],
                'status' => 403
            ], $content));
        } else if (is_int($content)) {
            $content = new Layout([
                'lot' => [],
                'status' => $content
            ]);
        }
        if (is_object($content)) {
            if (null !== ($r = Layout::get($content->view ?? 'index', $content->lot, $content->status))) {
                $content = $r;
            }
        }
        echo Hook::hit('content', [$content]);
        ob_end_flush();
        // <https://www.php.net/function.ob-get-length#59294>
        header('content-length: ' . ob_get_length());
        return ob_get_clean();
    }
    Hook::set('content', content(...), 20);
    Hook::set('get', get_(...), 1000);
    Hook::set('route', route(...), 1000);
}

namespace x\layout\content {
    use Hook, State;
    function state() {
        foreach (['are', 'as', 'can', 'has', 'is', 'not', 'of', 'with'] as $v) {
            foreach ((array) State::get($v, true) as $kk => $vv) {
                State::set('q.state.' . $v . '-' . $kk, $vv);
            }
        }
        if ($x = State::get('is.error')) {
            State::set('q.state.error-' . $x, true);
        }
    }
    Hook::set('content', state(...), 0);
}