<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Services;

use Illuminate\Container\Attributes\Singleton;

#[Singleton]
class DatabaseNamer
{
    /**
     * MySQL truncates identifiers at 63 bytes, but usernames are capped at
     * 32 characters — well below the 63 the Forge API allows for a database
     * name. The same generated name is reused for both, so it is truncated
     * to the tighter limit.
     */
    private const int MAX_MYSQL_IDENTIFIER_LENGTH = 32;

    public function name(string $slug): string
    {
        $prefix = config('forge-test-branches.database.prefix');
        $name = str($slug)->replace('-', '_')->prepend($prefix);

        if ($name->length() <= self::MAX_MYSQL_IDENTIFIER_LENGTH) {
            return $name->toString();
        }

        $suffix = str(md5($slug))->substr(0, 6)->prepend('_');

        return $name
            ->substr(0, self::MAX_MYSQL_IDENTIFIER_LENGTH - $suffix->length())
            ->rtrim('_')
            ->append($suffix->toString())
            ->toString();
    }
}
