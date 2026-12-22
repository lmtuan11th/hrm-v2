<?php
declare(strict_types=1);

namespace App\Service;

use App\Exception\ApiProblemException;
use App\Model\Entity\LeaveBudget;
use Cake\Core\Configure;
use Cake\Datasource\EntityInterface;
use Cake\Datasource\FactoryLocator;
use Cake\Datasource\Locator\LocatorInterface;
use Cake\Log\Log;
use Cake\ORM\Table;
use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;
use Throwable;

/** Preview in batches, and recalculate inside the transaction that persists each employee. */
final class LeaveBudgetAnalysisService
{
    public const BATCH_SIZE = 100;
    private readonly LocatorInterface $tables;

    /** The injected locator also supports an isolated test datasource. */
    public function __construct(
        ?LocatorInterface $tables = null,
        private readonly LeaveBudgetCalculator $calculator = new LeaveBudgetCalculator(),
    ) {
        $this->tables = $tables ?? FactoryLocator::get('Table');
    }

    /** Independent of workday and monthly attendance flags. */
    public static function writesEnabled(): bool
    {
        return Configure::read('HRM.leaveBudgetWriteEnabled', false) === true;
    }

    /** The controller resolves explicit authorized IDs before calling this service. */
    public function analyse(
        int $year,
        array $ids,
        int $actor,
        bool $preview = true,
        ?DateTimeImmutable $asOf = null,
    ): array {
        if ($year < 1900 || $year > 9998 || !$ids || $actor < 1 || $actor > 4294967295) {
            throw new ApiProblemException('Năm, người thực hiện hoặc phạm vi nhân viên không hợp lệ.', 422);
        }
        foreach ($ids as $id) {
            if (!is_int($id) || $id < 1 || $id > 2147483647) {
                throw new ApiProblemException('ID nhân viên không hợp lệ.', 422);
            }
        }
        $ids = array_values(array_unique($ids));
        if (!$preview) {
            $this->requireWrites();
        }
        $asOf ??= new DateTimeImmutable('today');
        $cutoff = $asOf->format('Y-m-d 23:59:59');
        if ((int)$asOf->format('Y') !== $year) {
            $cutoff = "$year-12-31 23:59:59";
        }
        $source = new LeaveBudgetSource($this->tables);
        $result = [
            'year_budget' => $year,
            'preview' => $preview,
            'grade_cutoff' => $cutoff,
            'requested' => count($ids),
            'calculated' => 0,
            'skipped' => 0,
            'details' => [],
        ];
        foreach (array_chunk($ids, self::BATCH_SIZE) as $batch) {
            $contexts = $preview ? $source->contexts($year, $batch, $cutoff) : [];
            foreach ($batch as $id) {
                try {
                    $data = $preview
                        ? $this->calculate($year, $contexts[$id] ?? [])
                        : $this->persist($source, $year, $id, $actor, $cutoff);
                    $result['calculated']++;
                    $result['details'][] = [
                        'employee_id' => $id,
                        'status' => 'success',
                        'base_annual_entitlement' => $data['base_annual_entitlement'],
                        'months' => $data['details'],
                    ];
                } catch (Throwable $error) {
                    $result['skipped']++;
                    $result['details'][] = [
                        'employee_id' => $id,
                        'status' => 'skipped',
                        'message' => $error::class === RuntimeException::class || $error instanceof ApiProblemException
                            ? $error->getMessage() : 'Không thể tính hoặc lưu phép năm.',
                    ];
                    if ($error::class !== RuntimeException::class && !$error instanceof ApiProblemException) {
                        Log::warning('Leave budget analysis failed (' . $error::class . ').');
                    }
                }
            }
        }

        return $result;
    }

    /** Calculate only when the employee and the selected grade are present. */
    private function calculate(int $year, array $context): array
    {
        if (!$context) {
            throw new RuntimeException('Nhân viên không tồn tại hoặc đã lưu trữ.');
        }
        if (!$context['grade']) {
            throw new RuntimeException('Thiếu phương thức tính công hợp lệ.');
        }
        if (!$context['has_annual_types']) {
            throw new RuntimeException('Chưa cấu hình loại nghỉ AnnualLeave.');
        }

        return $this->calculator->calculate($year, $context);
    }

    /** Re-read inputs under the existing attendance configuration and employee locks before saving. */
    private function persist(LeaveBudgetSource $source, int $year, int $id, int $actor, string $cutoff): array
    {
        $master = $this->tables->get('LeaveBudgets');
        $detail = $this->tables->get('LeaveBudgetDetails');
        $db = $master->getConnection();
        if ($detail->getConnection() !== $db || $this->tables->get('Employees')->getConnection() !== $db) {
            throw new RuntimeException('Các bảng phép năm phải cùng datasource.');
        }

        return AttendanceConfigurationRules::write($db, function () use (
            $db,
            $master,
            $detail,
            $source,
            $year,
            $id,
            $actor,
            $cutoff,
        ): array {
            DutyFields::lockEmployee($db, $id, activeOnly: true);
            $row = $this->header($master, $id, $year, $actor);
            $data = $this->calculate($year, $source->contexts($year, [$id], $cutoff, lockReferences: true)[$id] ?? []);
            $now = new DateTimeImmutable();
            $row->patch([
                'month_start' => "$year-01-01",
                'month_end' => "$year-12-01",
                'modified_by' => $actor,
                'modified' => $now,
                'is_deleted' => 0,
            ], ['guard' => false]);
            $master->saveOrFail($row, ['atomic' => false, 'associated' => []]);
            $existing = [];
            foreach ($detail->find()->where(['leave_budget_id' => $row->id])->all() as $item) {
                $month = $item->month->format('Y-m-d');
                if ($month < "$year-01-01" || $month > "$year-12-01" || !str_ends_with($month, '-01')) {
                    throw new RuntimeException('Có tháng quỹ phép ngoài khóa năm/tháng. Cần đối soát dữ liệu cũ.');
                }
                $existing[$month] = $item;
            }
            foreach ($data['details'] as $values) {
                $item = $existing[$values['month']] ?? $detail->newEmptyEntity();
                if ($item->isNew()) {
                    $item->patch([
                        'leave_budget_id' => $row->id,
                        'created_by' => $actor,
                        'created' => $now,
                    ], ['guard' => false]);
                }
                $item->patch($values + [
                    'modified_by' => $actor,
                    'modified' => $now,
                    'is_deleted' => 0,
                ], ['guard' => false]);
                $detail->saveOrFail($item, ['atomic' => false, 'associated' => []]);
            }

            return $data;
        });
    }

    /** Include tombstones in the business-key lookup so repeated analysis keeps IDs. */
    private function header(Table $table, int $id, int $year, int $actor): EntityInterface
    {
        $key = ['employee_id' => $id, 'year_budget' => $year, 'leave_type' => 'AnnualLeave'];
        $row = AttendanceConfigurationRules::locked($table->find()->where($key), $table->getConnection())->first();
        if ($row === null) {
            $row = $table->newEmptyEntity();
            $row->patch($key + [
                'month_start' => "$year-01-01",
                'month_end' => "$year-12-01",
                'addin_last_year' => 0,
                'created_by' => $actor,
                'created' => new DateTimeImmutable(),
            ], ['guard' => false]);
        }

        return $row;
    }

    /** Version the exact editable header fields for the carry form. */
    public static function carryVersion(array $row): string
    {
        $values = [];
        foreach (['id', 'addin_last_year', 'expire_last_year', 'description', 'is_deleted', 'modified'] as $field) {
            $value = $row[$field] ?? null;
            $values[] = $value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : (string)$value;
        }

        return hash('sha256', serialize($values));
    }

    /** Carry can be managed before formula configuration. Previous month snapshots remain traceable. */
    public function saveCarry(int $year, int $id, int $actor, array $input, string $version): void
    {
        $this->requireWrites();
        if ($year < 1900 || $year > 9998 || $id < 1 || $id > 2147483647 || $actor < 1 || $actor > 4294967295) {
            throw new ApiProblemException('Năm, nhân viên hoặc người thực hiện không hợp lệ.', 422);
        }
        $table = $this->tables->get('LeaveBudgets');
        $db = $table->getConnection();
        AttendanceConfigurationRules::write($db, function () use (
            $table,
            $db,
            $id,
            $year,
            $actor,
            $input,
            $version,
        ): void {
            DutyFields::lockEmployee($db, $id, activeOnly: true);
            $row = $this->header($table, $id, $year, $actor);
            $current = $row->isNew() ? [] : $row->toArray();
            if (!hash_equals(self::carryVersion($current), $version)) {
                throw new ApiProblemException('Quỹ phép đã thay đổi. Vui lòng tải lại.', 409);
            }
            $values = $input + [
                'addin_last_year' => $row->addin_last_year,
                'expire_last_year' => $row->expire_last_year?->format('Y-m-d'),
            ];
            if ((float)$values['addin_last_year'] > 0 && !$values['expire_last_year']) {
                throw new ApiProblemException('Cần nhập hạn sử dụng phép tồn.', 422);
            }
            $row = $table->patchEntity($row, $input, [
                'fields' => LeaveBudget::CARRY_FIELDS,
                'validate' => 'carry',
            ]);
            if ($row->hasErrors()) {
                throw new ApiProblemException('Thông tin phép tồn không hợp lệ.', 422);
            }
            $row->patch([
                'is_deleted' => 0,
                'modified_by' => $actor,
                'modified' => new DateTimeImmutable(),
            ], ['guard' => false]);
            $table->saveOrFail($row, ['atomic' => false, 'associated' => []]);
        });
    }

    /** Enforce the same guard for analysis and carry maintenance. */
    private function requireWrites(): void
    {
        if (!self::writesEnabled()) {
            throw new ApiProblemException('Chưa bật ghi quỹ phép năm.', 403);
        }
    }
}
