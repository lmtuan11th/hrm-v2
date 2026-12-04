<?php
declare(strict_types=1);

namespace App\Command;

use App\Exception\ApiProblemException;
use App\Service\WorkdayAnalysisService;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Log\Log;
use Throwable;

class AnalyseWorkdaysCommand extends Command
{
    public static function defaultName(): string
    {
        return 'analyse_workdays';
    }

    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return parent::buildOptionParser($parser)
            ->addArgument('month', ['help' => 'Tháng YYYY-MM', 'required' => true])
            ->addOption('user-id', ['help' => 'ID người yêu cầu', 'required' => true])
            ->addOption('employee-id', ['help' => 'ID nhân viên. Bỏ trống để lấy mọi hồ sơ còn hiệu lực.'])
            ->addOption('preview', ['help' => 'Xem trước, không ghi dữ liệu', 'boolean' => true, 'default' => false]);
    }

    public function execute(Arguments $args, ConsoleIo $io): ?int
    {
        $employeeId = $args->getOption('employee-id');
        $userId = $args->getOption('user-id');
        if ($employeeId !== null && !$this->validId($employeeId, 2147483647)) {
            $io->err('employee-id không hợp lệ.');
            return self::CODE_ERROR;
        }
        if (!$this->validId($userId, PHP_INT_MAX)) {
            $io->err('user-id không hợp lệ.');
            return self::CODE_ERROR;
        }

        try {
            $result = (new WorkdayAnalysisService($this->getTableLocator()))->analyse(
                (string)$args->getArgument('month'),
                $employeeId === null ? [] : [(int)$employeeId],
                (int)$userId,
                (bool)$args->getOption('preview')
            );
        } catch (ApiProblemException $exception) {
            $io->err($exception->getMessage());
            return self::CODE_ERROR;
        } catch (Throwable $exception) {
            Log::error('Analyse Workdays CLI: ' . $exception::class);
            $io->err('Không thể phân tích ngày công. Kiểm tra nhật ký hệ thống.');
            return self::CODE_ERROR;
        }

        foreach ($result['details'] as $row) {
            $io->out($row['employee_id'] . ': ' . $row['status'] . ' - ' . $row['message']);
        }
        $io->out('Đã phân tích: ' . $result['calculated'] . ', bỏ qua: ' . $result['skipped']);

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
