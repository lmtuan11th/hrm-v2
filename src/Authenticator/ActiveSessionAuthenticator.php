<?php
declare(strict_types=1);

namespace App\Authenticator;

use Authentication\Authenticator\Result;
use Authentication\Authenticator\ResultInterface;
use Authentication\Authenticator\SessionAuthenticator;
use Cake\ORM\Locator\LocatorAwareTrait;
use Psr\Http\Message\ServerRequestInterface;

class ActiveSessionAuthenticator extends SessionAuthenticator
{
    use LocatorAwareTrait;

    /** Reject sessions whose account was locked or removed after sign-in. */
    public function authenticate(ServerRequestInterface $request): ResultInterface
    {
        $result = parent::authenticate($request);
        if (!$result->isValid()) {
            return $result;
        }

        $id = $result->getData()['id'] ?? null;
        if (
            (is_int($id) || is_string($id))
            && filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false
            && $this->fetchTable('Users')->exists(['Users.id' => $id, 'Users.is_active' => true])
        ) {
            return $result;
        }

        $session = $request->getAttribute('session');
        $session->delete($this->getConfig('sessionKey'));
        $session->delete($this->getConfig('impersonateSessionKey'));

        return new Result(null, Result::FAILURE_IDENTITY_NOT_FOUND);
    }
}
