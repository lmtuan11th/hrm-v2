<?php
declare(strict_types=1);

namespace App\Enum;

enum AttendanceMissingLogStatus: string
{
    case MissingIn = 'MissingIn';
    case MissingOut = 'MissingOut';
    case MissingBoth = 'MissingBoth';
    case InvalidTime = 'InvalidTime';
    case NotRequired = 'NotRequired';
    case Pending = 'Pending';
    case NotAnalyzed = 'NotAnalyzed';
    case Valid = 'Valid';
    case NeedsReview = 'NeedsReview';

    /** Captions are shared by the selectors, detail and workbook. */
    public function label(): string
    {
        return match ($this) {
            self::MissingIn => 'Thiếu giờ vào',
            self::MissingOut => 'Thiếu giờ ra',
            self::MissingBoth => 'Thiếu giờ vào và giờ ra',
            self::InvalidTime => 'Giờ chấm công không hợp lệ',
            self::NotRequired => 'Không yêu cầu chấm công',
            self::Pending => 'Chưa đến thời điểm kiểm tra',
            self::NotAnalyzed => 'Chưa phân tích ngày công',
            self::Valid => 'Hợp lệ',
            self::NeedsReview => 'Cần đối soát',
        };
    }

    /** Count missing punches, never absence days or deductions. */
    public function countMissing(): int
    {
        return match ($this) {
            self::MissingIn, self::MissingOut => 1,
            self::MissingBoth => 2,
            default => 0,
        };
    }
}
