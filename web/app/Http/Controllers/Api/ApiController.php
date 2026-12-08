<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use Closure;
use Throwable;

abstract class ApiController extends Controller
{
    /**
     * try/catch chung cho mọi endpoint.
     *
     * @param  string  $action  việc đang làm, được ghép vào thông báo lỗi
     */
    protected function attempt(string $action, Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            throw ApiException::from($e, $action);
        }
    }
}
