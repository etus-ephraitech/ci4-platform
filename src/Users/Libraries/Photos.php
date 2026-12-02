<?php

declare(strict_types=1);

namespace Ephraitech\Platform\Users\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use Ephraitech\Platform\Config\PlatformConfig;
use RuntimeException;
use Throwable;

/**
 * Profile pictures. An upload (JPEG, PNG or WebP, up to 5 MB) is cut to a
 * square from its middle, made 320 pixels wide and kept as a JPEG in
 * writable/uploads/photos/<user id>-<random>.jpg. The random part changes
 * with every new picture, so the file can be cached for good and its
 * address cannot be guessed. The users table keeps the file name.
 */
final class Photos
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    private const SIZE = 320;

    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    /**
     * Keep an uploaded picture as the person's photo.
     *
     * @throws RuntimeException with a message for the person
     */
    public function store(int $userId, ?UploadedFile $file): string
    {
        if ($file === null || ! $file->isValid()) {
            throw new RuntimeException('Choose a picture' . ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE ? ' (' . $file->getErrorString() . ')' : '') . '.');
        }

        return $this->storeFile($userId, $file->getTempName(), (int) $file->getSize());
    }

    /**
     * Keep a picture already on the server (an upload, or a file in a test).
     *
     * @throws RuntimeException with a message for the person
     */
    public function storeFile(int $userId, string $path, int $bytes): string
    {
        if ($bytes > self::MAX_BYTES) {
            throw new RuntimeException('The picture is larger than 5 MB. Choose a smaller one.');
        }

        if (! extension_loaded('gd')) {
            throw new RuntimeException('Pictures cannot be processed on this server (PHP\'s gd extension is off).');
        }

        $info = @getimagesize($path);

        if ($info === false || ! in_array($info[2], self::TYPES, true)) {
            throw new RuntimeException('That file is not a picture. Use a JPEG, PNG or WebP photo.');
        }

        [$width, $height] = $info;

        if ($width < 64 || $height < 64) {
            throw new RuntimeException('The picture is too small. Use one at least 64 pixels wide.');
        }

        $dir = self::folder();

        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException('The picture could not be stored on the server.');
        }

        $name = $userId . '-' . bin2hex(random_bytes(8)) . '.jpg';
        $side = min($width, $height);

        try {
            service('image', 'gd', null, false)
                ->withFile($path)
                ->reorient()
                ->crop($side, $side, intdiv($width - $side, 2), intdiv($height - $side, 2))
                ->resize(self::SIZE, self::SIZE)
                ->convert(IMAGETYPE_JPEG)
                ->save($dir . $name, 85);
        } catch (Throwable $e) {
            log_message('error', 'Photo for user {id} failed: {message}', ['id' => $userId, 'message' => $e->getMessage()]);

            throw new RuntimeException('The picture could not be read. Try another photo.');
        }

        $old = $this->nameOf($userId);
        $this->save($userId, $name);

        if ($old !== null) {
            @unlink($dir . $old);
        }

        return $name;
    }

    public function remove(int $userId): bool
    {
        $old = $this->nameOf($userId);

        if ($old === null) {
            return false;
        }

        $this->save($userId, null);
        @unlink(self::folder() . $old);

        return true;
    }

    public function nameOf(int $userId): ?string
    {
        $auth = PlatformConfig::auth();
        $row  = db_connect($auth->DBGroup)->table($auth->table('users'))->select('photo')->where('id', $userId)->get()->getRowArray();

        return self::valid($row['photo'] ?? null);
    }

    /**
     * The path of a stored photo, or null for a name that is not one.
     */
    public static function path(string $name): ?string
    {
        $name = self::valid($name);

        return $name === null || ! is_file(self::folder() . $name) ? null : self::folder() . $name;
    }

    /**
     * The address of a photo, or null.
     */
    public static function url(?string $name): ?string
    {
        $name = self::valid($name);

        return $name === null ? null : site_url('photos/' . substr($name, 0, -4));
    }

    private static function valid(mixed $name): ?string
    {
        return is_string($name) && preg_match('/^\d+-[a-f0-9]{16}\.jpg$/', $name) === 1 ? $name : null;
    }

    private function save(int $userId, ?string $name): void
    {
        $auth = PlatformConfig::auth();
        db_connect($auth->DBGroup)->table($auth->table('users'))->where('id', $userId)->update(['photo' => $name]);
    }

    private static function folder(): string
    {
        return WRITEPATH . 'uploads/photos/';
    }
}
