<?php

declare(strict_types=1);

namespace Modules\Crm\Libraries;

use Ephraitech\Forms\Form;

/**
 * Fixture: a module's own field on the New workspace form, kept as a
 * setting inside the new workspace.
 */
final class NewWorkspace
{
    public function fields(Form $form): void
    {
        $form->fieldset('Clients', static function () use ($form): void {
            $form->select('crm_greeting', 'Greeting', ['Hello' => 'Hello', 'Karibu' => 'Karibu'])->rules('required|in_list[Hello,Karibu]')->default('Hello');
        });
    }

    /**
     * @param array<string, mixed> $tenant
     * @param array<string, mixed> $data
     */
    public function created(array $tenant, array $data): ?string
    {
        if ($tenant['slug'] === 'broken') {
            throw new \RuntimeException('the greeting broke');
        }

        service('platformSettings')->save('crm', ['greeting' => (string) $data['crm_greeting']]);

        return 'Clients greet with ' . $data['crm_greeting'] . '.';
    }

    /**
     * With no workspace selected: the platform's own record of it.
     *
     * @param array<string, mixed> $tenant
     * @param array<string, mixed> $data
     */
    public function central(array $tenant, array $data): ?string
    {
        service('platformSettings')->save('branding', ['footer' => 'Central knows ' . $tenant['slug']]);

        return service('tenancy')->has() ? 'Wrongly inside.' : 'Noted centrally.';
    }
}
