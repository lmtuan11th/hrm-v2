<?php

declare(strict_types=1);

namespace App\Exception;

use Cake\Http\Exception\HttpException;

/** Chỉ dùng cho thông báo nghiệp vụ đã được xác định là an toàn để trả client. */
class ApiProblemException extends HttpException
{
}
