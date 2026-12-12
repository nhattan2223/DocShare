<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait CleansInput
{
    /** Cắt khoảng trắng đầu/cuối và gộp khoảng trắng thừa; chuỗi rỗng thành null */
    protected function clean(Request $r, array $keys): void
    {
        foreach ($keys as $k) {
            if ($r->has($k)) {
                $v = preg_replace('/\s+/u', ' ', trim((string) $r->input($k)));
                $r->merge([$k => $v === '' ? null : $v]);
            }
        }
    }

    /** Dùng cho LIKE: ký tự % và _ người dùng nhập không bị hiểu là ký tự đại diện */
    protected function like(string $v): string
    {
        return '%' . addcslashes($v, '%_\\') . '%';
    }
}
