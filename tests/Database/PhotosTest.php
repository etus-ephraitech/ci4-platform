<?php

declare(strict_types=1);

namespace Ephraitech\Platform\Tests\Database;

use Ephraitech\Platform\Tests\Support\PlatformTestCase;
use Ephraitech\Platform\Users\Libraries\Photos;
use RuntimeException;

/**
 * Profile pictures: cut square from the middle, 320 pixels, a new random
 * name each time, the old file removed; anything that is not a picture
 * refused with a message for the person.
 */
final class PhotosTest extends PlatformTestCase
{
    /**
     * @var list<string>
     */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    private function picture(int $width, int $height, string $type = 'png'): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 20, 80, 160));
        $path = tempnam(sys_get_temp_dir(), 'photo') . '.' . $type;
        $type === 'png' ? imagepng($image, $path) : imagejpeg($image, $path);
        $this->files[] = $path;

        return $path;
    }

    public function testAPictureIsKeptAsASquare(): void
    {
        helper('platform');

        $user   = $this->createUser('jane@example.com');
        $photos = new Photos();
        $path   = $this->picture(900, 600);

        $first = $photos->storeFile((int) $user->id, $path, (int) filesize($path));
        $this->assertMatchesRegularExpression('/^' . $user->id . '-[a-f0-9]{16}\.jpg$/', $first);
        $this->assertSame($first, $photos->nameOf((int) $user->id));

        $stored = Photos::path($first);
        $this->assertNotNull($stored);
        [$width, $height, $type] = getimagesize($stored);
        $this->assertSame([320, 320, IMAGETYPE_JPEG], [$width, $height, $type]);

        // A new picture gets a new name; the old file goes.
        $second = $photos->storeFile((int) $user->id, $this->picture(400, 400, 'jpg'), 1000);
        $this->assertNotSame($first, $second);
        $this->assertNull(Photos::path($first));
        $this->assertStringContainsString('/photos/' . substr($second, 0, -4), (string) Photos::url($second));

        // The picture in place of the initials.
        $user = model(\Ephraitech\Auth\Models\UserModel::class, false)->find($user->id);
        $this->assertStringContainsString('<img src=', avatar($user, 'sm', 'Jane Doe'));
        $this->assertStringContainsString('>JD</span>', avatar(['photo' => null], 'sm', 'Jane Doe'));

        $this->assertTrue($photos->remove((int) $user->id));
        $this->assertNull($photos->nameOf((int) $user->id));
        $this->assertNull(Photos::path($second));
        $this->assertFalse($photos->remove((int) $user->id));
    }

    public function testWhatIsNotAPictureIsRefused(): void
    {
        $user   = $this->createUser('jane@example.com');
        $photos = new Photos();
        $text   = tempnam(sys_get_temp_dir(), 'photo');
        file_put_contents($text, 'not a picture');
        $this->files[] = $text;

        foreach ([[$text, 20, 'not a picture'], [$this->picture(40, 40), 500, 'too small'], [$this->picture(400, 400), Photos::MAX_BYTES + 1, 'larger than 5 MB']] as [$path, $bytes, $message]) {
            try {
                $photos->storeFile((int) $user->id, $path, $bytes);
                $this->fail('Kept: ' . $message);
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }

        $this->assertNull($photos->nameOf((int) $user->id));
        $this->assertNull(Photos::path('../../.env'));
        $this->assertNull(Photos::url('1-zz.jpg'));
    }
}
