<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Model\Entity\AttendanceSymbol;
use Cake\Database\Driver\Mysql;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use DateTimeImmutable;

class AttendanceSymbolsTable extends Table
{
    public const MEASURES = ['work_days', 'leave_days', 'holiday_days', 'holiday_work_days'];
    public const FIELDS = [
        'rule_key', 'code', 'label', 'category', ...self::MEASURES,
        'sort_order', 'date_effective', 'date_expiry', 'description',
    ];

    /** The physical unique index includes soft-deleted rows. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('attendance_symbols');
        $this->setPrimaryKey('id');
        $this->setDisplayField('label');
        $this->addBehavior('Timestamp');
    }

    /** Validate exact request strings before Cake casts dates and decimals. */
    public function validationDefault(Validator $validator): Validator
    {
        $limits = ['rule_key' => 64, 'code' => 32, 'label' => 255, 'category' => 100, 'description' => 255];
        foreach ($limits as $key => $len) {
            if ($key === 'description') {
                $validator->allowEmptyString($key);
            } else {
                $validator->requirePresence($key, 'create')->notEmptyString($key, 'Vui lòng nhập đầy đủ thông tin.');
            }
            $validator->add($key, 'text', [
                'rule' => static fn($v) => is_string($v) && preg_match('/\S/u', $v) && !str_contains($v, "\0"),
                'message' => 'Văn bản không hợp lệ.',
            ])->maxLength($key, $len, "Tối đa $len ký tự.");
        }
        $validator->add('code', 'reserved', [
            'rule' => static fn($v) => !in_array($v, ['OFF', 'Nn'], true),
            'message' => 'OFF và Nn là ký hiệu đặc biệt của báo cáo.',
        ]);
        foreach (self::MEASURES as $field) {
            $validator->requirePresence($field, 'create')->notEmptyString($field)->add($field, 'precision', [
                'rule' => static fn($v) => (is_string($v) || is_int($v))
                    && preg_match('/\A\d{1,4}(?:\.\d{1,6})?\z/', (string)$v) === 1,
                'message' => 'Nhập số từ 0 đến 9999.999999, tối đa 6 chữ số thập phân.',
            ]);
        }
        $validator->notEmptyString('sort_order')->add('sort_order', 'range', [
            'rule' => static fn($v) => (is_int($v) || is_string($v)) && ctype_digit((string)$v) && $v <= 2147483647,
            'message' => 'Thứ tự phải là số nguyên từ 0 đến 2147483647.',
        ]);
        $validator->requirePresence('date_effective', 'create')->notEmptyDate('date_effective')
            ->allowEmptyDate('date_expiry');
        foreach (['date_effective', 'date_expiry'] as $field) {
            $validator->add($field, 'iso', [
                'rule' => static fn($v) => is_string($v) && preg_match('/\A[1-9]\d{3}-\d\d-\d\d\z/', $v)
                    && DateTimeImmutable::createFromFormat('!Y-m-d', $v)->format('Y-m-d') === $v,
                'message' => 'Ngày không hợp lệ.',
            ]);
        }

        return $validator;
    }

    /** Interval endpoints are inclusive. */
    public function findEffective(SelectQuery $query, string $from, ?string $to = null): SelectQuery
    {
        return $query->where(['is_deleted' => false, 'date_effective <=' => $to ?? $from])
            ->where(['OR' => ['date_expiry IS' => null, 'date_expiry >=' => $from]])
            ->orderByAsc('sort_order')->orderByAsc('id');
    }

    /** The lookup date filters the interval. Status is always relative to today. */
    public function findSearch(SelectQuery $query, array $filters): SelectQuery
    {
        $query->where(['is_deleted' => false]);
        if ($filters['keyword'] !== '') {
            $like = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['OR' => ['rule_key LIKE' => $like, 'code LIKE' => $like, 'label LIKE' => $like]]);
        }
        if ($filters['category'] !== '') {
            $query->where(['category' => $filters['category']]);
        }
        if ($filters['effective_on'] !== '') {
            $this->findEffective($query, $filters['effective_on']);
        }
        $today = date('Y-m-d');
        match ($filters['status']) {
            'current' => $this->findEffective($query, $today),
            'future' => $query->where(['date_effective >' => $today]),
            'expired' => $query->where(['date_expiry <' => $today]),
            '' => null,
            default => throw new ApiProblemException('Trạng thái không hợp lệ.', 400),
        };

        return $query->orderByAsc('sort_order')->orderByAsc('id');
    }

    /** Serialize even inserts into an empty catalog and conflicts across different rule keys. */
    public function withWriteLock(callable $operation): mixed
    {
        $db = $this->getConnection();
        $mysql = $db->getDriver() instanceof Mysql;
        $name = "CONCAT('attendance_symbols.', MD5(DATABASE()))";
        if ($mysql && (int)$db->execute("SELECT GET_LOCK($name, 5)")->fetch('num')[0] !== 1) {
            throw new ApiProblemException('Danh mục đang được cập nhật. Vui lòng thử lại.', 409);
        }
        try {
            return $db->transactional($operation);
        } finally {
            if ($mysql) {
                $db->execute("SELECT RELEASE_LOCK($name)");
            }
        }
    }

    /** Run inside the catalog lock, after closing the predecessor in a split transaction. */
    public function checkInterval(AttendanceSymbol $item): void
    {
        $from = $item->date_effective->format('Y-m-d');
        $to = $item->date_expiry?->format('Y-m-d');
        if ($to && $to < $from) {
            $item->setError('date_expiry', ['range' => 'Ngày hết hiệu lực phải từ ngày hiệu lực trở đi.']);

            return;
        }
        $others = $this->find()->useWriteRole();
        if (!$item->isNew()) {
            $others->where(['id !=' => $item->id]);
        }
        if ((clone $others)->where(['rule_key' => $item->rule_key, 'date_effective' => $from])->first()) {
            throw new ApiProblemException('Mã nghiệp vụ đã dùng ngày này, kể cả phiên bản đã xóa.', 409);
        }
        $overlap = $this->findEffective($others, $from, $to ?? '9999-12-31')
            ->where(['OR' => ['rule_key' => $item->rule_key, 'code' => $item->code]])->first();
        if ($overlap) {
            $message = $overlap->rule_key === $item->rule_key
                ? 'Khoảng hiệu lực chồng lấn với phiên bản cùng mã nghiệp vụ.'
                : 'Ký hiệu đã được dùng cho nghiệp vụ khác trong khoảng này.';
            throw new ApiProblemException($message, 409);
        }
    }
}
