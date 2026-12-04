<?php
declare(strict_types=1);

namespace App\Command;

use App\Exception\ApiProblemException;
use App\Service\AttendanceCalculationService;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Log\Log;
use Throwable;

class CalculateAttendancesCommand extends Command
{
    public static function defaultName(): string
    {
        return 'calculate_attendances';
    }

    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return parent::buildOptionParser($parser)
            ->addArgument('month', ['help' => 'Tháng tính công YYYY-MM', 'required' => true])
            ->addOption('user-id', ['help' => 'ID người yêu cầu tính công', 'required' => true])
            ->addOption('employee-id', ['help' => 'ID nhân viên'])
            ->addOption('all', ['help' => 'Xác nhận phạm vi toàn bộ nhân viên của kỳ', 'boolean' => true])
            ->addOption('preview', ['help' => 'Xem trước, chỉ đọc', 'boolean' => true, 'default' => false]);
    }

    public function execute(Arguments $args, ConsoleIo $io): ?int
    {
        $employeeId = $args->getOption('employee-id');
        $all = $args->getOption('all') === true;
        if (($employeeId === null && !$all) || ($employeeId !== null && $all)) {
            $io->err('Chọn đúng một phạm vi bằng --employee-id hoặc --all.');
            return self::CODE_ERROR;
        }
        if ($employeeId !== null && !$this->validId($employeeId, 2147483647)) {
            $io->err('employee-id không hợp lệ.');
            return self::CODE_ERROR;
        }
        $userId = $args->getOption('user-id');
        if (!$this->validId($userId, PHP_INT_MAX)) {
            $io->err('user-id không hợp lệ.');
            return self::CODE_ERROR;
        }

        try {
            $result = (new AttendanceCalculationService($this->getTableLocator()))->calculate(
                (string)$args->getArgument('month'),
                $employeeId === null ? [] : [(int)$employeeId],
                (int)$userId,
                $args->getOption('preview') === true
            );
        } catch (ApiProblemException $exception) {
            $io->err($exception->getMessage());
            return self::CODE_ERROR;
        } catch (Throwable $exception) {
            Log::error('Calculate Attendances CLI: ' . $exception::class);
            $io->err('Không thể tính bảng công. Kiểm tra nhật ký hệ thống.');
            return self::CODE_ERROR;
        }

        foreach ($result['details'] as $detail) {
            $io->out($detail['employee_id'] . ': ' . $detail['status'] . ' - ' . $detail['message']);
        }
        $io->out('Đã tính: ' . $result['calculated'] . ', bỏ qua: ' . $result['skipped']);

        return $result['skipped'] > 0 ? self::CODE_ERROR : self::CODE_SUCCESS;
    }

    private function validId(mixed $value, int $max): bool
    {
        if ((!is_int($value) && !is_string($value)) || !ctype_digit((string)$value)) {
            return false;
        }
        $digits = ltrim((string)$value, '0');

        return (int)$digits > 0 && (int)$digits <= $max && (string)(int)$digits === $digits;
    }
}
