<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Portal;

use App\Application;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;

final class PortalFixtureApplication extends Application
{
    public function __construct(string $configDir, private readonly TableLocator $tables)
    {
        parent::__construct($configDir);
    }

    public function bootstrap(): void
    {
        $this->addPlugin('Authentication');
        $this->addPlugin('Authorization');
        FactoryLocator::add('Table', $this->tables);
    }
}
