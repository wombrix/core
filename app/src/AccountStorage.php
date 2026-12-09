<?php

declare(strict_types=1);

namespace WomBrix;

use InvalidArgumentException;

final readonly class AccountStorage
{
    public function __construct(private string $root)
    {
    }

    public function directory(string $account): string
    {
        if (!LocalAccounts::isUsername($account)) {
            throw new InvalidArgumentException('Invalid account name');
        }

        return $account === LocalAccounts::OPERATOR
            ? $this->root.'/workspace'
            : $this->root.'/accounts/'.$account;
    }
}
