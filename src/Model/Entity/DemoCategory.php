<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property int $order_no
 * @property bool $is_active
 * @property int $created_by
 * @property int $modified_by
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 * @property bool $is_deleted
 */
class DemoCategory extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'name' => true,
        'description' => true,
        'order_no' => true,
        'is_active' => true,
        '*' => false,
    ];
}
