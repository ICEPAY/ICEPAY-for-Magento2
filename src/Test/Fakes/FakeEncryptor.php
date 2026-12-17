<?php

declare(strict_types=1);

namespace Icepay\Payment\Test\Fakes;

use Magento\Framework\Encryption\EncryptorInterface;

final class FakeEncryptor implements EncryptorInterface
{
    private const PREFIX = 'encrypted:';

    public function getHash($password, $salt = false)
    {
        return $this->hash($password);
    }

    public function hash($data)
    {
        return hash('sha256', (string) $data);
    }

    public function validateHash($password, $hash)
    {
        return $this->hash($password) === $hash;
    }

    public function isValidHash($password, $hash)
    {
        return $this->validateHash($password, $hash);
    }

    public function validateHashVersion($hash, $validateCount = false)
    {
        return true;
    }

    public function encrypt($data)
    {
        return self::PREFIX . $data;
    }

    public function decrypt($data)
    {
        return str_starts_with((string) $data, self::PREFIX) ? substr((string) $data, strlen(self::PREFIX)) : '';
    }

    public function validateKey($key)
    {
        return true;
    }
}
