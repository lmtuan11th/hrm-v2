<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\Payroll\PayrollWorkflowService;
use PHPUnit\Framework\TestCase;

final class PayrollWorkflowTest extends TestCase
{
    public function testOnlyPermittedTransitionsAreAvailable(): void
    {
        $expected = ['Draft' => 'approve', 'Approved' => 'lock', 'Locked' => 'unlock'];
        foreach ([null, 'new', 'Draft', 'Approved', 'Locked', 'Paid', 'Other'] as $state) {
            foreach (array_keys(PayrollWorkflowService::ACTIONS) as $action) {
                $allowed = ($expected[$state] ?? null) === $action || ($state === 'Approved' && $action === 'revokeApproval');
                $sync = $state === 'Locked' ? 'frozen' : 'current';
                self::assertSame($allowed, PayrollWorkflowService::check($action, $state, $sync) === null);
            }
        }
        foreach (['stale', 'invalid', 'unverified'] as $sync) {
            self::assertNotNull(PayrollWorkflowService::check('approve', 'Draft', $sync));
            self::assertNotNull(PayrollWorkflowService::check('lock', 'Approved', $sync));
        }
        self::assertNull(PayrollWorkflowService::check('revokeApproval', 'Approved', 'stale'));
        self::assertNotNull(PayrollWorkflowService::check('unlock', 'Locked', 'unverified'));
    }
}
