<?php
declare(strict_types=1);

namespace App\Model\Table;

use ArrayObject;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use DateTimeImmutable;

class EthnicsTable extends Table
{
    public const MAX_SIGNED_INT = 2147483647;

    private const TEXT_WHITESPACE = '\s\p{Z}\x{FEFF}';

    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('ethnics');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
    }

    public function beforeMarshal(EventInterface $event, ArrayObject $data): void
    {
        $whitespace = '[' . self::TEXT_WHITESPACE . ']';
        foreach (['code', 'name', 'description'] as $field) {
            $value = $data[$field] ?? null;
            if (is_string($value)) {
                $data[$field] = preg_replace('/\A' . $whitespace . '+|' . $whitespace . '+\z/u', '', $value) ?? $value;
            }
        }

        if (($data['order_no'] ?? null) === '') {
            $data['order_no'] = null;
        }
    }

    public function validationDefault(Validator $validator): Validator
    {
        $isText = static fn(mixed $value): bool => is_string($value)
            && mb_check_encoding($value, 'UTF-8') && !str_contains($value, "\0");
        $hasText = static fn(mixed $value): bool => is_string($value)
            && preg_match('/[^' . self::TEXT_WHITESPACE . ']/u', $value) === 1;

        $validator
            ->requirePresence('code', 'create', 'Vui lòng nhập mã dân tộc.')
            ->notEmptyString('code', 'Vui lòng nhập mã dân tộc.')
            ->add('code', 'string', ['rule' => $isText, 'message' => 'Mã dân tộc phải là văn bản hợp lệ.'])
            ->add('code', 'notBlank', ['rule' => $hasText, 'message' => 'Vui lòng nhập mã dân tộc.'])
            ->maxLength('code', 32, 'Mã dân tộc tối đa 32 ký tự.');

        $validator
            ->requirePresence('name', 'create', 'Vui lòng nhập tên dân tộc.')
            ->notEmptyString('name', 'Vui lòng nhập tên dân tộc.')
            ->add('name', 'string', ['rule' => $isText, 'message' => 'Tên dân tộc phải là văn bản hợp lệ.'])
            ->add('name', 'notBlank', ['rule' => $hasText, 'message' => 'Vui lòng nhập tên dân tộc.'])
            ->maxLength('name', 50, 'Tên dân tộc tối đa 50 ký tự.');

        $validator
            ->allowEmptyString('description')
            ->add('description', 'string', ['rule' => $isText, 'message' => 'Mô tả phải là văn bản hợp lệ.'])
            ->maxLength('description', 100, 'Mô tả tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('order_no')
            ->add('order_no', 'nonNegativeInteger', [
                'rule' => static function (mixed $value): bool {
                    if (is_string($value) && ctype_digit($value)) {
                        $value = ltrim($value, '0') ?: '0';
                        $value = filter_var($value, FILTER_VALIDATE_INT);
                    }

                    return is_int($value) && $value >= 0 && $value <= self::MAX_SIGNED_INT;
                },
                'message' => 'Thứ tự phải là số nguyên từ 0 đến 2147483647.',
            ]);

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['code']), 'uniqueCode', ['errorField' => 'code']);

        return $rules;
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['Ethnics.is_deleted' => 0]);
    }

    /** @param array{keyword?: string, code?: string, name?: string, date_from?: string, date_to?: string} $filters */
    public function findSearch(SelectQuery $query, array $filters = []): SelectQuery
    {
        $query = $this->findVisible($query);
        $keyword = $filters['keyword'] ?? '';
        if ($keyword !== '') {
            $pattern = '%' . $keyword . '%';
            $query->where(['OR' => ['Ethnics.code LIKE' => $pattern, 'Ethnics.name LIKE' => $pattern]]);
        }

        foreach (['code', 'name'] as $field) {
            $value = $filters[$field] ?? '';
            if ($value !== '') {
                $query->where(['Ethnics.' . $field . ' LIKE' => '%' . $value . '%']);
            }
        }

        $from = $filters['date_from'] ?? '';
        $to = $filters['date_to'] ?? '';
        if ($from !== '') {
            $query->where(['Ethnics.created >=' => $from . ' 00:00:00']);
        }
        if ($to !== '') {
            if ($to === '9999-12-31') {
                $query->where(['Ethnics.created <=' => $to . ' 23:59:59.999999']);
            } else {
                $nextDay = (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d');
                $query->where(['Ethnics.created <' => $nextDay . ' 00:00:00']);
            }
        }

        return $query->orderBy(['Ethnics.order_no' => 'ASC', 'Ethnics.id' => 'ASC']);
    }

    /** Đối chiếu mã trên connection ghi sau khi giao dịch gặp duplicate key. */
    public function hasCodeCollision(string $code, ?int $id): bool
    {
        $query = $this->find()
            ->useWriteRole()
            ->select(['Ethnics.id'])
            ->where(['Ethnics.code' => $code]);
        if ($id !== null) {
            $query->where(['Ethnics.id !=' => $id]);
        }

        return $query->first() !== null;
    }
}
