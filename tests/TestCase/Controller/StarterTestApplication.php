<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Model\Table\UsersTable;
use Authorization\AuthorizationService;
use Authorization\AuthorizationServiceInterface;
use Authorization\IdentityInterface;
use Authorization\Policy\MapResolver;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Psr\Http\Message\ServerRequestInterface;

final class StarterTestApplication extends Application
{
    public function __construct(string $configDir, private readonly UsersTable $users)
    {
        parent::__construct($configDir);
    }

    public function bootstrap(): void
    {
        $this->addPlugin('Authentication');
        $this->addPlugin('Authorization');
        $locator = (new TableLocator())->allowFallbackClass(false);
        $locator->set('Users', $this->users);
        FactoryLocator::add('Table', $locator);
    }

    public function getAuthorizationService(ServerRequestInterface $request): AuthorizationServiceInterface
    {
        $policy = new class {
            public function canIndex(IdentityInterface $identity, UsersTable $users): bool
            {
                return true;
            }
        };

        return new AuthorizationService(new MapResolver([$this->users::class => $policy]));
    }
}
