<?php
declare(strict_types=1);

namespace App\Model\Table;

use ArrayObject;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class DemoCategoriesTable extends Table
{
    private const TEXT_WHITESPACE = '\s\p{Z}\x{FEFF}';

    /** @inheritDoc */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('demo_categories');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
    }

    /** Chuẩn hóa trường văn bản trước validation và giữ lỗi kiểu cho Validator. */
    public function beforeMarshal(EventInterface $event, ArrayObject $data): void
    {
        $whitespace = '[' . self::TEXT_WHITESPACE . ']';
        foreach (['code', 'name', 'description'] as $field) {
            $value = $data[$field] ?? null;
            if (!is_string($value)) {
                continue;
            }

            $trimmed = preg_replace('/\A' . $whitespace . '+|' . $whitespace . '+\z/u', '', $value);
            if ($trimmed !== null) {
                $data[$field] = $field === 'description' && $trimmed === '' ? null : $trimmed;
            }
        }
    }

    /** Kiểm tra kiểu và miền giá trị trước khi ORM chuyển kiểu. */
    public function validationDefault(Validator $validator): Validator
    {
        $isText = static fn(mixed $value): bool => is_string($value)
            && mb_check_encoding($value, 'UTF-8') && !str_contains($value, "\0");
        $hasText = static fn(mixed $value): bool => is_string($value)
            && preg_match('/[^' . self::TEXT_WHITESPACE . ']/u', $value) === 1;

        $validator
            ->add('code', 'string', ['rule' => $isText, 'message' => 'Mã danh mục mẫu phải là văn bản hợp lệ.'])
            ->maxLength('code', 45, 'Mã danh mục mẫu tối đa 45 ký tự.')
            ->requirePresence('code', 'create', 'Vui lòng nhập mã danh mục mẫu.')
            ->notEmptyString('code', 'Vui lòng nhập mã danh mục mẫu.')
            ->add('code', 'notBlank', ['rule' => $hasText, 'message' => 'Vui lòng nhập mã danh mục mẫu.']);

        $validator
            ->add('name', 'string', ['rule' => $isText, 'message' => 'Tên danh mục mẫu phải là văn bản hợp lệ.'])
            ->maxLength('name', 255, 'Tên danh mục mẫu tối đa 255 ký tự.')
            ->requirePresence('name', 'create', 'Vui lòng nhập tên danh mục mẫu.')
            ->notEmptyString('name', 'Vui lòng nhập tên danh mục mẫu.')
            ->add('name', 'notBlank', ['rule' => $hasText, 'message' => 'Vui lòng nhập tên danh mục mẫu.']);

        $validator
            ->allowEmptyString('description')
            ->add('description', 'string', ['rule' => $isText, 'message' => 'Mô tả phải là văn bản hợp lệ.'])
            ->maxLength('description', 500, 'Mô tả tối đa 500 ký tự.');

        $orderMessage = 'Thứ tự phải là số nguyên từ 0 đến 2147483647.';
        $validator
            ->notEmptyString('order_no', $orderMessage)
            ->add('order_no', 'integerRange', [
                'rule' => static fn(mixed $value): bool => (is_int($value)
                    || (is_string($value) && ctype_digit($value)))
                    && $value >= 0 && $value <= 2147483647,
                'message' => $orderMessage,
            ]);

        $statusMessage = 'Trạng thái sử dụng phải là 0 hoặc 1.';
        $validator
            ->notEmptyString('is_active', $statusMessage)
            ->add('is_active', 'binaryStatus', [
                'rule' => static fn(mixed $value): bool => in_array($value, [0, 1, '0', '1'], true),
                'message' => $statusMessage,
            ]);

        return $validator;
    }

    /** Kiểm tra mã trên toàn bảng, bao gồm bản ghi đã xóa mềm. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['code']), 'uniqueCode', ['errorField' => 'code']);

        return $rules;
    }

    /** Giữ các mục chưa xóa, gồm cả mục đã ngừng sử dụng. */
    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['DemoCategories.is_deleted' => 0]);
    }

    /** @param array{keyword?: string, is_active?: string} $filters */
    public function findSearch(SelectQuery $query, array $filters = []): SelectQuery
    {
        $query = $this->findVisible($query);
        $keyword = $filters['keyword'] ?? '';
        $status = $filters['is_active'] ?? '';

        if ($keyword !== '') {
            $pattern = '%' . $keyword . '%';
            $query->where(['OR' => ['DemoCategories.code LIKE' => $pattern, 'DemoCategories.name LIKE' => $pattern]]);
        }

        if ($status !== '') {
            $query->where(['DemoCategories.is_active' => (int)$status]);
        }

        return $query->orderBy(['DemoCategories.order_no' => 'ASC', 'DemoCategories.id' => 'ASC']);
    }
}
