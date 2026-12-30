<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Enum\MaritalStatus;
use App\Exception\ApiProblemException;
use App\Model\Table\EmployeesTable;
use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Throwable;

final class EmployeeExcelExporter
{
    // Explicit allowlist. Reference keys contain display names, never the underlying IDs.
    private const COLUMNS = [
        'code' => ['Mã nhân viên', 18],
        'employee_name' => ['Họ và tên nhân viên', 32],
        'status' => ['Trạng thái nhân viên', 22],
        'org_structure_name' => ['Đơn vị tổ chức', 32],
        'location_name' => ['Địa điểm làm việc', 26],
        'position_name' => ['Vị trí công việc', 26],
        'job_title_name' => ['Chức danh công việc', 26],
        'date_employment' => ['Ngày vào làm việc', 17, 'date'],
        'nick_name' => ['Tên gọi khác', 22],
        'gender' => ['Giới tính', 14],
        'dob' => ['Ngày sinh', 16, 'date'],
        'yob' => ['Năm sinh', 12, 'number'],
        'marital_status' => ['Tình trạng hôn nhân', 20],
        'place_of_birth_id' => ['Tỉnh thành nơi sinh', 22],
        'place_of_birth' => ['Nơi sinh', 35],

        'employee_type_id' => ['Loại nhân viên', 22],
        'employee_group_id' => ['Nhóm nhân viên', 22],
        'employee_level_id' => ['Cấp bậc nhân viên', 22],
        'direct_supervisor_id' => ['Người quản lý trực tiếp', 28],
        'senior_manager_id' => ['Quản lý cấp cao', 28],
        'date_effective' => ['Ngày hiệu lực công việc', 19, 'date'],
        'labor_form_id' => ['Hình thức lao động', 22],
        'labor_type_id' => ['Loại lao động', 22],
        'cost_center_id' => ['Trung tâm chi phí', 24],

        'mobile_phone' => ['Điện thoại di động', 21],
        'business_email' => ['Email công ty', 32],
        'private_email' => ['Email cá nhân', 32],
        'home_phone' => ['Điện thoại nhà', 20],
        'business_phone' => ['Điện thoại công việc', 22],
        'permanent_country_id' => ['Quốc gia thường trú', 22],
        'permanent_province_id' => ['Tỉnh thành thường trú', 24],
        'permanent_district_id' => ['Quận huyện thường trú', 24],
        'permanent_ward_id' => ['Phường xã thường trú', 24],
        'permanent_address' => ['Địa chỉ thường trú chi tiết', 44],
        'temporary_country_id' => ['Quốc gia tạm trú', 22],
        'temporary_province_id' => ['Tỉnh thành tạm trú', 24],
        'temporary_district_id' => ['Quận huyện tạm trú', 24],
        'temporary_ward_id' => ['Phường xã tạm trú', 24],
        'temporary_address' => ['Địa chỉ tạm trú chi tiết', 44],

        'id_number' => ['Số CCCD hoặc giấy tờ định danh', 26],
        'date_id_number' => ['Ngày cấp giấy tờ định danh', 20, 'date'],
        'place_id_number_id' => ['Tỉnh thành nơi cấp giấy tờ', 24],
        'place_id_number' => ['Nơi cấp giấy tờ định danh', 32],
        'passport_no' => ['Số hộ chiếu', 21],
        'date_passport' => ['Ngày cấp hộ chiếu', 18, 'date'],
        'date_expiry_passport' => ['Ngày hết hạn hộ chiếu', 20, 'date'],
        'place_passport' => ['Nơi cấp hộ chiếu', 30],
        'nationality_id' => ['Quốc tịch', 21],
        'ethnic_id' => ['Dân tộc', 18],
        'religion_id' => ['Tôn giáo', 22],
        'origin_id' => ['Tỉnh thành nguyên quán', 24],
        'origin_country' => ['Quốc gia nguyên quán', 26],
        'graduation_id' => ['Trình độ tốt nghiệp', 24],
        'education_id' => ['Trình độ học vấn', 24],

        'card_code' => ['Mã chấm công', 20],
        'date_card_code' => ['Ngày cấp mã chấm công', 20, 'date'],
        'att_grade_type_id' => ['Cấp bậc chấm công', 24],
        'annual_leave_days' => ['Số ngày phép năm', 18, 'number'],
        'pit_code' => ['Mã số thuế cá nhân', 22],
        'date_pit_code' => ['Ngày cấp mã số thuế', 20, 'date'],
        'place_pit_code' => ['Nơi cấp mã số thuế', 28],

        'social_ins_no' => ['Số bảo hiểm xã hội', 22],
        'social_ins_register_date' => ['Ngày đăng ký BHXH', 19, 'date'],
        'social_ins_issued_date' => ['Ngày cấp BHXH', 18, 'date'],
        'social_ins_issued_place' => ['Nơi cấp BHXH', 30],
        'socical_ins_no_join' => ['Không tham gia BHXH', 20, 'flag'],
        'status_book_social' => ['Trạng thái sổ BHXH', 26],
        'unemployment_ins_register_date' => ['Ngày đăng ký BHTN', 19, 'date'],
        'union_joined_date' => ['Ngày gia nhập công đoàn', 20, 'date'],

        'date_end_probation' => ['Ngày kết thúc thử việc', 20, 'date'],
        'date_quit_request' => ['Ngày đề nghị nghỉ việc', 20, 'date'],
        'date_quit' => ['Ngày nghỉ việc', 17, 'date'],
        'termination_type' => ['Loại chấm dứt lao động', 25],
        'reason_resign_id' => ['Lý do nghỉ việc', 28],
        'is_handover' => ['Đã bàn giao', 16, 'flag'],
        'date_handover' => ['Ngày bàn giao', 17, 'date'],
        'emergency_contact_name' => ['Người liên hệ khẩn cấp', 30],
        'emergency_relation_type' => ['Quan hệ với người liên hệ khẩn cấp', 24],
        'emergency_contact_phone' => ['Điện thoại liên hệ khẩn cấp', 24],
    ];

    public static function fields(): array
    {
        return array_keys(self::COLUMNS);
    }

    public function create(iterable $rows): Spreadsheet
    {
        $book = new Spreadsheet();
        try {
            $sheet = $book->getActiveSheet();
            $sheet->setTitle('Danh sách nhân viên');
            $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
            $sheet->setCellValueExplicit('A1', 'STT', DataType::TYPE_STRING);
            $sheet->getColumnDimension('A')->setWidth(8);
            $letters = [];
            foreach (self::COLUMNS as $field => [$label, $width]) {
                $letter = Coordinate::stringFromColumnIndex(count($letters) + 2);
                $letters[$field] = $letter;
                $sheet->setCellValueExplicit($letter . '1', $label, DataType::TYPE_STRING);
                $sheet->getColumnDimension($letter)->setWidth($width);
            }
            $last = end($letters);
            $line = 1;
            $limit = ini_parse_quantity((string)ini_get('memory_limit'));
            foreach ($rows as $row) {
                // Leave room for styling and the XLSX writer, without returning a partial file.
                if ($line >= 1048576 || ($limit > 0 && memory_get_usage(true) > $limit * 0.55)) {
                    throw new ApiProblemException('Danh sách quá lớn. Vui lòng thu hẹp bộ lọc để xuất Excel.', 422);
                }
                $line++;
                $sheet->setCellValue('A' . $line, $line - 1);
                foreach ($letters as $field => $letter) {
                    $value = $row[$field];
                    if ($value === null || $value === '') {
                        continue;
                    }
                    $type = self::COLUMNS[$field][2] ?? 'text';
                    $cell = $letter . $line;
                    if ($type === 'date' && $value instanceof DateTimeInterface) {
                        $sheet->setCellValueExplicit($cell, Date::PHPToExcel($value), DataType::TYPE_NUMERIC);
                    } elseif ($type === 'number' && is_numeric($value)) {
                        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_NUMERIC);
                    } else {
                        $sheet->setCellValueExplicit($cell, $this->label($field, $value), DataType::TYPE_STRING);
                    }
                }
            }
            $sheet->getStyle("A1:$last$line")->applyFromArray([
                'alignment' => ['wrapText' => true, 'vertical' => 'center'],
                'borders' => ['allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D6E5E5'],
                ]],
            ]);
            $sheet->getStyle("A1:{$last}1")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '115E59']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'CCFBF1']],
                'alignment' => ['horizontal' => 'center'],
            ]);
            if ($line > 1) {
                foreach ($letters as $field => $letter) {
                    if ((self::COLUMNS[$field][2] ?? '') === 'date') {
                        $sheet->getStyle("{$letter}2:$letter$line")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                    }
                }
            }
            $sheet->getRowDimension(1)->setRowHeight(36);
            $sheet->freezePane('A2');
            $sheet->setAutoFilter("A1:$last$line");

            return $book;
        } catch (Throwable $error) {
            $book->disconnectWorksheets();
            throw $error;
        }
    }

    private function label(string $field, mixed $value): string
    {
        return match ($field) {
            'gender' => match ($value) {
                'Male' => 'Nam',
                'Female' => 'Nữ',
                'Other' => 'Khác',
                default => (string)$value,
            },
            'marital_status' => MaritalStatus::labelOf((int)$value),
            'status' => EmployeesTable::statusLabel(trim((string)$value)),
            'socical_ins_no_join', 'is_handover' => $value ? 'Có' : 'Không',
            default => (string)$value,
        };
    }
}
