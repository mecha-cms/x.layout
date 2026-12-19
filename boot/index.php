<?php

function eat(?string $s = null) {
    return _eat($s ?? "");
}

function layout(...$lot) {
    if (is_array($lot[1] ?? [])) {
        return Layout::get(...$lot);
    }
    return count($lot) < 2 ? Layout::get(...$lot) : Layout::set(...$lot);
}