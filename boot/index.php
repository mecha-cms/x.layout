<?php

function eat(?string $s = null) {
    return _eat($s ?? "");
}

function first($of) {
    if (is_object($of)) {
        return method_exists($of, 'first') ? $of->first() : ($of->first ?? null);
    }
    return is_array($of) ? _first($of) : null;
}

function last($of) {
    if (is_object($of)) {
        return method_exists($of, 'last') ? $of->last() : ($of->last ?? null);
    }
    return is_array($of) ? _last($of) : null;
}

function layout(...$lot) {
    if (is_array($lot[1] ?? [])) {
        return Layout::get(...$lot);
    }
    return count($lot) < 2 ? Layout::get(...$lot) : Layout::set(...$lot);
}

function token(...$lot) {
    return _token(...$lot);
}

function top(...$lot) {
    return _top(...$lot);
}