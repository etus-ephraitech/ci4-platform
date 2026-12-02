<?php

declare(strict_types=1);

namespace Ephraitech\Platform\Users\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Ephraitech\Platform\Controllers\BaseModuleController;
use Ephraitech\Platform\Users\Libraries\Photos;
use RuntimeException;

/**
 * Profile pictures: one's own (from the account menu), and serving them to
 * people who are signed in. Staff pictures are changed on Staff.
 */
class PhotosController extends BaseModuleController
{
    /**
     * A stored photo. The name is random and changes with every picture,
     * so the browser may keep it for good.
     */
    public function show(string $name): ResponseInterface
    {
        $path = Photos::path($name . '.jpg');

        if ($path === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setHeader('Content-Type', 'image/jpeg')
            ->setHeader('Cache-Control', 'private, max-age=31536000, immutable')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }

    public function mine(): string
    {
        $user = user();

        return $this->page('Ephraitech\Platform\Users\Views\account\photo', 'Your photo', [
            'user' => $user,
        ], [['Your photo']]);
    }

    public function saveMine(): RedirectResponse
    {
        try {
            (new Photos())->store((int) user_id(), $this->request->getFile('photo'));
        } catch (RuntimeException $e) {
            return redirect()->route('users.photo.mine')->with('error', $e->getMessage());
        }

        audit('Users', 'user.photo', 'Changed their photo', 'user', user_id());

        return redirect()->route('users.photo.mine')->with('message', 'Photo saved.');
    }

    public function removeMine(): RedirectResponse
    {
        if ((new Photos())->remove((int) user_id())) {
            audit('Users', 'user.photo', 'Removed their photo', 'user', user_id());
        }

        return redirect()->route('users.photo.mine')->with('message', 'Photo removed: your initials show instead.');
    }
}
