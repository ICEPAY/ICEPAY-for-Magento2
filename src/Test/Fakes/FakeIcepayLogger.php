<?php

declare(strict_types=1);

namespace Icepay\Payment\Test\Fakes;

use Icepay\Payment\Logger;

final class FakeIcepayLogger extends Logger
{
    private array $records = [];

    public function __construct()
    {
    }

    public function __call(string $name, array $arguments): void
    {
        $this->records[] = ['level' => $name, 'message' => (string) ($arguments[0] ?? '')];
    }

    public function errorMessages(): array
    {
        return array_column(
            array_values(array_filter(
                $this->records,
                static fn (array $record): bool => $record['level'] === 'error'
            )),
            'message'
        );
    }
}
