<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Model\Table\DemoCategoriesTable;
use App\Policy\DemoCategoriesTablePolicy;
use Authorization\AuthorizationService;
use Authorization\AuthorizationServiceInterface;
use Authorization\Policy\MapResolver;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Psr\Http\Message\ServerRequestInterface;

/** Chạy middleware và Policy thật với các bảng giả lập, không nạp datasource. */
final class DemoCategoriesTestApplication extends Application
{
    public function __construct(
        string $configDir,
        private readonly TableLocator $tables,
        private readonly DemoCategoriesTable $categories,
    ) {
        parent::__construct($configDir);
    }

    /** @inheritDoc */
    public function bootstrap(): void
    {
        $this->addPlugin('Authentication');
        $this->addPlugin('Authorization');
        FactoryLocator::add('Table', $this->tables);
    }

    /** Giữ Policy thật khi Table là lớp do PHPUnit sinh. */
    public function getAuthorizationService(ServerRequestInterface $request): AuthorizationServiceInterface
    {
        return new AuthorizationService(new MapResolver([
            $this->categories::class => new DemoCategoriesTablePolicy(),
        ]));
    }
}
