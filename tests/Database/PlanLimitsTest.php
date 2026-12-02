<?php

declare(strict_types=1);

namespace Ephraitech\Platform\Tests\Database;

use Ephraitech\Platform\Config\PlatformConfig;
use Ephraitech\Platform\Controllers\TenantsController;
use Ephraitech\Platform\Tests\Support\PlatformTestCase;
use Ephraitech\Platform\Users\Libraries\StaffService;
use ReflectionMethod;
use RuntimeException;

/**
 * Plan limits (plan_limit(), the staff cap) and retired plans.
 */
final class PlanLimitsTest extends PlatformTestCase
{
    protected string $tenancy = 'multi';

    protected function setUp(): void
    {
        parent::setUp();

        helper('platform');

        $config        = PlatformConfig::get();
        $config->plans = [
            'pro'   => ['title' => 'Pro', 'modules' => ['*'], 'limits' => ['staff' => 2, 'patients' => 500, 'sms' => null]],
            'old'   => ['title' => 'Old', 'modules' => ['*'], 'retired' => true],
            'other' => ['title' => 'Other', 'modules' => ['*']],
        ];
        $config->defaultPlan = 'pro';

        service('tenancy')->create('acme', 'Acme Ltd', 'pro');
        service('tenancy')->create('globex', 'Globex', 'old');
    }

    public function testPlanLimitReadsTheTenantsPlan(): void
    {
        $this->assertSame(500, plan_limit('patients', 'acme'));
        $this->assertNull(plan_limit('sms', 'acme'), 'null: no limit');
        $this->assertNull(plan_limit('branches', 'acme'), 'absent: no limit');
        $this->assertNull(plan_limit('patients', 'globex'));
        $this->assertNull(plan_limit('patients'), 'no tenant selected');
        $this->assertSame(2, service('tenancy')->runAs('acme', static fn (): ?int => plan_limit('staff')));
    }

    public function testTheStaffCapStopsTheNextAccountOnly(): void
    {
        $owner = $this->createUser('owner@acme.test', ['owner'], 'acme');
        $other = $this->createUser('someone@globex.test', ['user'], 'globex');

        service('tenancy')->runAs('acme', function () use ($owner, $other): void {
            $staff = new StaffService();

            $this->assertSame(1, $staff->memberCount());
            $staff->create(['first_name' => 'Peter', 'last_name' => null, 'job_title' => null], 'peter@acme.test', null, ['user'], 'link', $owner, '127.0.0.1');
            $this->assertSame(2, $staff->memberCount());

            foreach (['new@acme.test', 'someone@globex.test'] as $email) {
                try {
                    $staff->create(['first_name' => 'Too', 'last_name' => 'Many', 'job_title' => null], $email, null, ['user'], 'link', $owner, '127.0.0.1');
                    $this->fail('a third staff account was added on a plan of two: ' . $email);
                } catch (RuntimeException $e) {
                    $this->assertStringContainsString('allows 2 staff accounts', $e->getMessage());
                }
            }

            // Already a member: that message, not the cap.
            try {
                $staff->create(['first_name' => 'Peter', 'last_name' => null, 'job_title' => null], 'peter@acme.test', null, ['user'], 'link', $owner, '127.0.0.1');
                $this->fail('a member was added twice');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('already a member', $e->getMessage());
            }

            $this->assertSame([], service('authAuthorizer')->rolesFor($other, 'acme'));
        });

        // Another plan, no cap.
        $globexOwner = $this->createUser('owner@globex.test', ['owner'], 'globex');
        service('tenancy')->runAs('globex', static fn () => (new StaffService())->create(['first_name' => 'A', 'last_name' => null, 'job_title' => null], 'a@globex.test', null, ['user'], 'link', $globexOwner, '127.0.0.1'));
        $this->addToAssertionCount(1);
    }

    public function testRetiredPlansAreOfferedOnlyToTheirOwnTenants(): void
    {
        $form = new ReflectionMethod(TenantsController::class, 'form');

        $options = static function (?string $current) use ($form): array {
            $field = $form->invoke(new TenantsController(), false, $current)->getField('plan');

            return $field->getOptions();
        };

        $this->assertSame(['pro' => 'Pro', 'other' => 'Other'], $options(null));
        $this->assertSame(['pro' => 'Pro', 'old' => 'Old (retired)', 'other' => 'Other'], $options('old'));
    }
}
