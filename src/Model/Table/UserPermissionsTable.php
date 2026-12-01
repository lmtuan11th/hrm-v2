<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * UserPermissions Model
 *
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @property \App\Model\Table\PermissionsTable&\Cake\ORM\Association\BelongsTo $Permissions
 *
 * @method \App\Model\Entity\UserPermission newEmptyEntity()
 * @method \App\Model\Entity\UserPermission newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\UserPermission> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\UserPermission get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\UserPermission findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\UserPermission patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\UserPermission> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\UserPermission|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\UserPermission saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\UserPermission>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\UserPermission>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\UserPermission>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\UserPermission> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\UserPermission>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\UserPermission>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\UserPermission>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\UserPermission> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class UserPermissionsTable extends Table
{
    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('user_permissions');
        $this->setDisplayField(['user_id', 'permission_id']);
        $this->setPrimaryKey(['user_id', 'permission_id']);

        $this->addBehavior('Timestamp');

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Permissions', [
            'foreignKey' => 'permission_id',
            'joinType' => 'INNER',
        ]);
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->boolean('is_allowed')
            ->notEmptyString('is_allowed');

        return $validator;
    }

    /**
     * Returns a rules checker object that will be used for validating
     * application integrity.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['user_id'], 'Users'), ['errorField' => 'user_id']);
        $rules->add($rules->existsIn(['permission_id'], 'Permissions'), ['errorField' => 'permission_id']);

        return $rules;
    }
}
