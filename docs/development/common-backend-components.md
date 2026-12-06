# HRM V2 — Common backend components

Rà soát 2026-12-06 tại `2ffa674`. Tra interface trước khi viết helper mới. [Controller standard](controller-standard.md) · [API integration](api-error-integration.md) · [Authorization](authentication-authorization.md) · [Backend regression](../testing/backend-regression-report.md)

## AppController

Các phương thức dưới đây đều là `protected` của [AppController](../../src/Controller/AppController.php). [Ethnics](../../src/Controller/EthnicsController.php) là consumer điển hình.

| Signature | Input, output và giới hạn |
| --- | --- |
| `setJsonResponse(array $res, int $status = 200): void` | Render JsonView, serialize payload `res`, ghi HTTP status và Cache-Control no-store. Caller chuẩn bị projection và envelope thích hợp. |
| `currentUsername(): string`, `currentUserId(): int` | Lấy từ request identity, mặc định chuỗi rỗng hoặc 0 khi thiếu/sai. |
| `hasPermission(string $permission): bool` | Delegate cho PermissionService, dùng cho legacy và quyền ngoài CRUD. Action có Policy gọi authorize. |
| `getCrudPermissions(Table $table): array` | Trả flags view/create/edit/delete từ Policy view/add/edit/delete để render UI. |
| `isValidIntegerId(mixed $value, int $min = 1, int $max = 2147483647): bool` | Nhận integer hoặc chuỗi integer trong khoảng. Chọn giới hạn theo schema. |
| `getStringQueryFilters(array $fields, int $maxLength = 255): array` | Allowlist tên query param, trim, giữ chuỗi 0 và từ chối kiểu/độ dài sai. |
| `normalizeTextFields(array $input, array $allowedFields, bool $fillMissing = false): array` | Trim text, null thành chuỗi rỗng nếu field được xử lý, bỏ field vắng trong partial update. Chỉ dùng text thường. |
| `getFirstValidationError(array $errors, string $fallback): string` | Tìm lỗi đầu tiên từ mảng validation lồng nhau. |
| `applyAuditFields(EntityInterface $entity, int $maxActorId = 2147483647): void` | Ghi actor tương ứng, set cờ active cho entity mới. Hợp đồng chỉ cho bảng phù hợp các field. Timestamp theo Table behavior. |
| `setEntityErrorResponse(EntityInterface $entity, string $fallback): void` | Trả 422 VALIDATION_FAILED có errors. |
| `findMysqlDuplicateKey(Throwable $exception): ?PDOException` | Nhận diện MySQL 1062, kể cả nested. Caller trả envelope an toàn, map đúng rule/index khi áp dụng. |
| `parseDate(string $date): string` | Xác nhận đúng YYYY-MM-DD và từ chối ngày không hợp lệ. |

## Service, policy và các endpoint chung

| Component | Signature và hợp đồng | Consumers, dependency và test |
| --- | --- | --- |
| [PermissionService](../../src/Service/PermissionService.php) | `hasPermission(int $userId, string $permissionCode): bool`, `hasAdministratorRole(int $userId): bool`, `isAdministrator(int $userId): bool`. `canDelegatePermissions(int $userId, array $permissionIds): bool`, `canReplaceRolePermissions(int $userId, int $roleId, string $roleCode, array $ids): bool`, `canManageAccount(int $actorId, int $targetId): bool`. | Users và pivot quyền qua locator, menu và Policy. Kiểm override/delegation trong [PermissionServiceTest](../../tests/TestCase/Service/PermissionServiceTest.php). |
| [BasePolicy](../../src/Policy/BasePolicy.php) và [CrudTablePolicy](../../src/Policy/CrudTablePolicy.php) | `check(IdentityInterface $identity, string $permission): bool` protected. Mỗi `canIndex/View/Add/Edit/Update/Delete(IdentityInterface $identity, Table $table): bool` là method tương ứng trên CrudTablePolicy, dùng prefix từ `getPermissionPrefix(): string`. | `canUpdate` là tương thích. Module mới dùng authorize add/edit/action theo chuẩn. Action scope kiểm riêng và có fixture theo module. |
| [OptionService](../../src/Service/OptionService.php) | Static `getReferenceList(Connection $connection, string $type, ?int $parentId = null, ?string $code = null, ?string $name = null, bool $includeDeleted = false, bool $nullIsActive = true, bool $enabledOnly = false): array`. `getList(Table $table, string $labelField, ?string $parentField = null, ?int $parentId = null): array`. Chuẩn option id/name/code/parent_id. | Type allowlist và Table có thật, consumer kiểm quyền trước gọi. Parent/NULL theo type. [ReferenceOptionServiceTest](../../tests/TestCase/Service/ReferenceOptionServiceTest.php) |
| OptionService, lịch sử/currency | Static `findReferenceOption(Connection $connection, string $type, ?int $id, bool $includeDeleted = false): ?array`, `getStoredReferenceOptions(Connection $connection, string $type, array $storedIds): array`, `getCurrencyOptions(CurrenciesTable $table): array`, `getStoredCurrencies(CurrenciesTable $table, array $record): array`. | Dùng với record đã authorize. Currency options trả available/items/default_id. Archived chỉ hiển thị đúng ID đã lưu. [Contracts](../../src/Controller/ContractsController.php) · [Contract tests](../../tests/TestCase/Controller/ContractManagementTest.php) |
| [OrgStructureHierarchyService](../../src/Service/OrgStructureHierarchyService.php) | Nhận OrgStructuresTable. `getTree(string $keyword = '', ?array $allowedIds = null): array`, `getTreeOptions(?array $allowedIds = null): array`, `getSelfAndDescendantIds(int $orgStructureId, ?array $allowedIds = null): array`, `getSelfAndDescendantIdsForMany(array $orgStructureIds, ?array $allowedIds = null): array`, `canAssignParent(int $parentId, ?int $nodeId): bool`. | Tree và scope theo consumer, mở rộng descendant trong filter chưa đủ để chứng minh ACL. [OrgStructuresTest](../../tests/TestCase/Controller/OrgStructuresTest.php) |
| [Employee Lookup](../../src/Controller/EmployeesController.php) | `EmployeesController::lookup(): void` phục vụ GET có context hợp lệ, authorize consumer. `OptionService::searchEmployees(Table $employees, string $keyword): array` trả tối đa 30 options theo tên/mã. | Contracts, hồ sơ, Leave/OT, Duty và công theo context. Kiểm projection/record scope trước mở quyền đích. [EmployeesTest](../../tests/TestCase/Controller/EmployeesTest.php) |
| Common API | `getOptions()`, `getTree()`, `lookup()` thuộc Controller consumer, đọc [API action map](../../config/api.php) và [ApiErrorMiddleware](../../src/Middleware/ApiErrorMiddleware.php). | Legacy Options endpoint trong V1 là tài liệu mapping. Đăng ký endpoint V2 theo route và quyền consumer. [Permission mapping](../migration/permission-mapping.md) |
| [HrmRecordAttachmentService](../../src/Service/HrmRecordAttachmentService.php) | `store(UploadedFileInterface $file, string $module): string`, `find(?string $relative, string $module): ?string`, `remove(?string $relative, string $module): void`. | Rewards/Disciplines kiểm record quyền ở Controller, validate tệp và lưu root theo config ngoài webroot đã duyệt. [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) |
| [DutyWorkflowService](../../src/Service/DutyWorkflowService.php) | `transition(EmployeeDutiesTable\|DutyRestsTable $table, int $id, string $action, int $actor): void`. | Chuyển trạng thái và transaction của trực/nghỉ sau trực. [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) |
| Shared attendance services | `WorkdayAnalysisService::analyse(string $month, array $employeeIds, int $userId, bool $preview): array`, AttendanceCalculationService, legacy resolver và Duty helpers. | HTTP/CLI share contract và guard. Input/output và chữ ký pipeline ở [Attendance KB](../business/attendance-knowledge-base.md). |
