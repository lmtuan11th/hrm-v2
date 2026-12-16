<?php
declare(strict_types=1);

namespace App\Test\Support;

use App\Application;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;

final class WorkHistoryTestApplication extends Application
{
    /** Use the isolated fixture locator for every controller and policy. */
    public function __construct(string $configDir, private readonly TableLocator $tables)
    {
        parent::__construct($configDir);
    }

    /** Never load production datasources in the integration suite. */
    public function bootstrap(): void
    {
        $this->addPlugin('Authentication');
        $this->addPlugin('Authorization');
        FactoryLocator::add('Table', $this->tables);
    }
}
