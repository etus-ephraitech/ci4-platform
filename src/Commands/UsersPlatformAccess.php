<?php

declare(strict_types=1);

namespace Ephraitech\Platform\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Ephraitech\Auth\Models\UserModel;
use Ephraitech\Platform\Commands\Concerns\ReadsOptions;
use Ephraitech\Platform\Users\Libraries\StaffService;

/**
 * Multi-tenant: accounts holding a workspace role or permission given
 * platform-wide (with no workspace selected). Such access holds in every
 * workspace; --remove takes it away, keeping the roles given inside
 * workspaces.
 */
class UsersPlatformAccess extends BaseCommand
{
    use ReadsOptions;

    protected $group       = 'Platform';
    protected $name        = 'users:platform-access';
    protected $description = 'Lists (and with --remove takes away) workspace roles and permissions given platform-wide.';
    protected $usage       = 'users:platform-access [--remove]';
    protected $options     = ['--remove' => 'Take them away (roles inside workspaces stay; the people are signed out of the apps).'];

    public function run(array $params): int
    {
        if (! service('tenancy')->isMulti()) {
            CLI::write('Single install: every role is given to the one team.', 'yellow');

            return EXIT_SUCCESS;
        }

        $staff = new StaffService();
        $found = $staff->misplacedAccess();

        if ($found === []) {
            CLI::write('None: only platform roles and permissions are given outside workspaces.', 'green');

            return EXIT_SUCCESS;
        }

        $remove = $this->option('remove') !== null;
        $rows   = [];

        foreach ($found as $id => $access) {
            $user  = model(UserModel::class, false)->find($id);
            $label = $user !== null ? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) . ' <' . ($user->getEmail() ?? '') . '>' : '#' . $id;

            if ($remove && $user !== null) {
                $staff->removeMisplacedAccess($user);
                service('auditTrail')->record('Users', 'user.platform_access', 'Took away workspace access given platform-wide from ' . $label . ' (command line)', 'user', $id, [
                    'roles'       => ['from' => implode(', ', $access['roles']), 'to' => ''],
                    'permissions' => ['from' => implode(', ', $access['permissions']), 'to' => ''],
                ]);
            }

            $rows[] = [(string) $id, $label, implode(', ', $access['roles']), implode(', ', $access['permissions'])];
        }

        CLI::table($rows, ['Id', 'Account', 'Roles', 'Permissions']);
        CLI::write($remove
            ? 'Taken away. Give these people their roles inside their own workspaces.'
            : 'Run again with --remove to take them away, or open each account under Staff with no workspace selected.', $remove ? 'green' : 'yellow');

        return EXIT_SUCCESS;
    }
}
