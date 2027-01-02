<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Services;

use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Stringable;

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

    private const int HASH_SUFFIX_LENGTH = 7;

    public function name(string $slug): string
    {
        $name = $this->fullName($slug);

        if ($name->length() <= self::MAX_MYSQL_IDENTIFIER_LENGTH) {
            return $name->toString();
        }

        return $name
            ->substr(0, self::MAX_MYSQL_IDENTIFIER_LENGTH - self::HASH_SUFFIX_LENGTH)
            ->rtrim('_')
            ->append($this->hashSuffix($slug))
            ->toString();
    }

    /**
     * Every name the database of a slug may have on the server, the current
     * one first.
     *
     * @return array<int, string>
     */
    public function knownNames(string $slug): array
    {
        return collect([$this->name($slug), $this->nameBeforeVersion221($slug)])->unique()->all();
    }

    /**
     * Up to 2.2.0 only the slug was shortened, never the prefix, so a prefix
     * of 25 characters or more gave another name. From 26 on, the available
     * length is negative and cuts the slug from its end: this is how those
     * versions behaved, and the name has to match theirs.
     */
    private function nameBeforeVersion221(string $slug): string
    {
        $name = $this->fullName($slug);

        if ($name->length() <= self::MAX_MYSQL_IDENTIFIER_LENGTH) {
            return $name->toString();
        }

        $prefix = str(config('forge-test-branches.database.prefix'));
        $availableLength = self::MAX_MYSQL_IDENTIFIER_LENGTH - self::HASH_SUFFIX_LENGTH - $prefix->length();

        return str($slug)
            ->replace('-', '_')
            ->substr(0, $availableLength)
            ->rtrim('_')
            ->prepend($prefix->toString())
            ->append($this->hashSuffix($slug))
            ->toString();
    }

    private function fullName(string $slug): Stringable
    {
        return str($slug)->replace('-', '_')->prepend(config('forge-test-branches.database.prefix'));
    }

    private function hashSuffix(string $slug): string
    {
        return '_' . str(md5($slug))->substr(0, 6);
    }
}
