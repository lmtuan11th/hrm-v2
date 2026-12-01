<?php

declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link      https://cakephp.org CakePHP(tm) Project
 * @since     0.2.9
 * @license   https://opensource.org/licenses/mit-license.php MIT License
 */

namespace App\Controller;

use App\Service\PermissionService;
use Cake\Controller\Controller;
use Cake\Datasource\EntityInterface;
use Cake\Http\Exception\UnauthorizedException;
use Cake\Http\Exception\BadRequestException;
use Cake\ORM\Table;
use DateTimeImmutable;
use PDOException;
use Throwable;

class AppController extends Controller
{
    private ?PermissionService $permissionService = null;

    public function initialize(): void
    {
        parent::initialize();

        $this->loadComponent('Flash');
        $this->loadComponent('Authentication.Authentication');
        $this->loadComponent('Authorization.Authorization');
    }

    /**
     * Trả JSON qua JsonView, giữ nguyên response contract của Axios.
     */
    protected function setJsonResponse(array $res, int $status = 200): void
    {
        $this->viewBuilder()->setClassName('Json');
        $this->setResponse($this->getResponse()->withStatus($status)->withHeader('Cache-Control', 'no-store'));
        $this->set('res', $res);
        $this->viewBuilder()->setOption('serialize', 'res');
    }

    protected function currentUsername(): string
    {
        $identity = $this->request->getAttribute('identity');

        return $identity ? (string)$identity->get('username') : '';
    }

    protected function currentUserId(): int
    {
        $identity = $this->request->getAttribute('identity');

        $id = $identity ? $identity->get('id') : null;

        return $this->isValidIntegerId($id, max: PHP_INT_MAX) ? (int)$id : 0;
    }

    /**
     * Giữ tương thích với các module cũ và quyền ngoài CRUD.
     * Không dùng thay cho authorize() trong action đã có Policy.
     */
    protected function hasPermission(string $permission): bool
    {
        $userId = $this->currentUserId();

        if ($userId <= 0) {
            return false;
        }

        $this->permissionService ??= new PermissionService();

        return $this->permissionService->hasPermission($userId, $permission);
    }

    /**
     * Quyền hiển thị CRUD. TablePolicy phải hỗ trợ view/add/edit/delete.
     */
    protected function getCrudPermissions(Table $table): array
    {
        return [
            'view' => $this->Authorization->can($table, 'view'),
            'create' => $this->Authorization->can($table, 'add'),
            'edit' => $this->Authorization->can($table, 'edit'),
            'delete' => $this->Authorization->can($table, 'delete'),
        ];
    }

    /**
     * Kiểm tra ID kiểu INT signed của MySQL/MariaDB.
     * Mặc định khóa chính phải > 0; truyền min = 0 nếu danh mục cho phép 0.
     */
    protected function isValidIntegerId(mixed $value, int $min = 1, int $max = 2147483647): bool
    {
        return (is_int($value) || is_string($value))
            && filter_var($value, FILTER_VALIDATE_INT, [
                'options' => [
                    'min_range' => $min,
                'max_range' => $max,
                ],
            ]) !== false;
    }

    /**
     * Lấy các query parameter dạng chuỗi theo danh sách cho phép.
     * Không tự xây dựng điều kiện SQL hoặc ép kiểu ID.
     */
    protected function getStringQueryFilters(array $fields, int $maxLength = 255): array
    {
        $filters = [];

        foreach ($fields as $field) {
            $value = $this->request->getQuery($field, '');

            if (!is_string($value) || mb_strlen($value) > $maxLength) {
                throw new BadRequestException('Điều kiện tìm kiếm không hợp lệ.');
            }

            $filters[$field] = trim($value);
        }

        return $filters;
    }

    /**
     * Chuẩn hóa các trường text thông thường, không dùng cho mật khẩu.
     * Khi tạo: field thiếu hoặc null thành ''. Khi sửa: field thiếu được bỏ qua.
     * Validation độ dài, bắt buộc, email... thuộc Table.
     */
    protected function normalizeTextFields(array $input, array $allowedFields, bool $fillMissing = false): array
    {
        $fields = [];

        foreach ($allowedFields as $field) {
            if (!array_key_exists($field, $input) && !$fillMissing) {
                continue;
            }

            $value = $input[$field] ?? '';

            if (!is_string($value)) {
                throw new BadRequestException('Dữ liệu không hợp lệ: ' . $field);
            }

            $fields[$field] = trim($value);
        }

        return $fields;
    }

    /**
     * Trả lỗi validation/rules đầu tiên, hỗ trợ mảng lỗi lồng nhau.
     */
    protected function getFirstValidationError(array $errors, string $fallback): string
    {
        foreach ($errors as $error) {
            if (is_string($error) && $error !== '') {
                return $error;
            }

            if (is_array($error)) {
                $message = $this->getFirstValidationError($error, '');

                if ($message !== '') {
                    return $message;
                }
            }
        }

        return $fallback;
    }

    /**
     * Chỉ dùng cho Entity có đủ created_by, modified_by, is_deleted.
     * Mặc định dùng giới hạn signed INT của các danh mục cũ.
     * Timestamp Behavior chịu trách nhiệm created/modified.
     */
    protected function applyAuditFields(EntityInterface $entity, int $maxActorId = 2147483647): void
    {
        $userId = $this->currentUserId();

        if (!$this->isValidIntegerId($userId, max: $maxActorId)) {
            throw new UnauthorizedException('Không xác định được người dùng đăng nhập.');
        }

        $entity->set('modified_by', $userId);

        if ($entity->isNew()) {
            $entity->set('created_by', $userId);
            $entity->set('is_deleted', false);
        }
    }

    protected function setEntityErrorResponse(EntityInterface $entity, string $fallback): void
    {
        $errors = $entity->getErrors();

        $this->setJsonResponse([
            'success' => false,
            'message' => $this->getFirstValidationError($errors, $fallback),
            'error_code' => 'VALIDATION_FAILED',
            'errors' => $errors,
        ], 422);
    }

    /**
     * Nhận diện MySQL/MariaDB duplicate key 1062, kể cả exception bọc.
     * Không trả thông báo SQL/driver trực tiếp về client.
     */
    protected function findMysqlDuplicateKey(Throwable $exception): ?PDOException
    {
        for ($cause = $exception; $cause !== null; $cause = $cause->getPrevious()) {
            if ($cause instanceof PDOException && (int)($cause->errorInfo[1] ?? 0) === 1062) {
                return $cause;
            }
        }

        return null;
    }

    /**
     * Kiểm tra ngày đúng định dạng YYYY-MM-DD, giữ API cũ.
     */
    protected function parseDate(string $date): string
    {
        try {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        } catch (\ValueError $e) {
            throw new BadRequestException('Ngày không hợp lệ.');
        }

        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            throw new BadRequestException('Ngày không hợp lệ.');
        }

        return $date;
    }
}
