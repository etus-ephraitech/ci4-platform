<?php

declare(strict_types=1);

namespace Ephraitech\Platform\Database\Migrations;

use CodeIgniter\Database\Migration;
use Ephraitech\Platform\Config\PlatformConfig;

/**
 * A profile picture on the users table owned by ephraitech/ci4-auth: the
 * file's name in writable/uploads/photos (see Users\Libraries\Photos).
 * Written by the platform directly, so it need not be in
 * $userAllowedFields.
 */
class AddPhotoToUsers extends Migration
{
    public function up(): void
    {
        $table = PlatformConfig::auth()->table('users');

        if (! in_array('photo', $this->db->getFieldNames($table), true)) {
            $this->forge->addColumn($table, ['photo' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true]]);
        }
    }

    public function down(): void
    {
        $table = PlatformConfig::auth()->table('users');

        if (in_array('photo', $this->db->getFieldNames($table), true)) {
            $this->forge->dropColumn($table, 'photo');
        }
    }
}
