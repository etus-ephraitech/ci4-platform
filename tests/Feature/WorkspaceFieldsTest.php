<?php

declare(strict_types=1);

namespace Ephraitech\Platform\Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use Ephraitech\Platform\Controllers\TenantsController;
use Ephraitech\Platform\Forms\TenantForm;
use Ephraitech\Platform\Tests\Support\PlatformTestCase;
use ReflectionMethod;

/**
 * Modules add their own fields to the New workspace form
 * (platform.tenant.form) and act on them inside the new workspace
 * (platform.tenant.created). The fixture Crm module asks for a greeting.
 */
final class WorkspaceFieldsTest extends PlatformTestCase
{
    use FeatureTestTrait;

    protected string $tenancy = 'multi';

    protected function setUp(): void
    {
        parent::setUp();

        config('Filters')->globals['before'] = ['platform'];
        service('auth')->session()->login($this->createUser('root@platform.test', ['superadmin']));
    }

    public function testTheFormHasTheModulesFields(): void
    {
        $form = $this->form(true);

        $this->assertTrue($form->has('crm_greeting'));
        $this->assertStringContainsString('Karibu', (string) $form);

        // In its own fieldset, before the owner.
        $html = (string) $form;
        $this->assertLessThan(strpos($html, 'owner_email'), strpos($html, 'crm_greeting'));
    }

    public function testTheModuleActsInsideTheNewWorkspace(): void
    {
        $r = $this->post('tenants', ['name' => 'Acme Ltd', 'slug' => 'acme', 'plan' => 'pro', 'status' => 'active', 'crm_greeting' => 'Karibu']);

        $r->assertRedirectTo(site_url('tenants/acme'));
        $this->assertStringContainsString('Clients greet with Karibu.', (string) session('message'));
        $this->assertSame('Karibu', service('tenancy')->runAs('acme', static fn (): mixed => service('platformSettings')->get('crm.greeting')));
        $this->assertStringContainsString('Noted centrally.', (string) session('message'));
        $this->assertSame('Central knows acme', service('platformSettings')->get('branding.footer'), 'the central step runs with no workspace selected');
    }

    public function testTheModulesRulesApply(): void
    {
        $form = $this->form(true);

        $this->assertFalse($form->validate(['name' => 'Acme Ltd', 'slug' => 'acme', 'plan' => 'pro', 'status' => 'active', 'crm_greeting' => 'Yo']));
        $this->assertArrayHasKey('crm_greeting', $form->getErrors());
    }

    public function testAFailingModuleKeepsTheWorkspaceAndSaysSo(): void
    {
        $r = $this->post('tenants', ['name' => 'Broken Ltd', 'slug' => 'broken', 'plan' => 'pro', 'status' => 'active', 'crm_greeting' => 'Hello']);

        $r->assertRedirectTo(site_url('tenants/broken'));
        $this->assertNotNull(service('tenancy')->find('broken'));
        $this->assertStringContainsString('Not finished: the greeting broke', (string) session('message'));
    }

    public function testChangingAWorkspaceDoesNotAskAgain(): void
    {
        $this->assertFalse($this->form(false)->has('crm_greeting'));
    }

    private function form(bool $isNew): TenantForm
    {
        $controller = new TenantsController();
        $controller->initController(service('request'), service('response'), service('logger'));

        return (new ReflectionMethod($controller, 'form'))->invoke($controller, $isNew);
    }
}
