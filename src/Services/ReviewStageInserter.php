<?php

declare(strict_types=1);

namespace Ddr\ForgeTestBranches\Services;

use Illuminate\Container\Attributes\Singleton;

#[Singleton]
class ReviewStageInserter
{
    /**
     * GitLab drops its default stages as soon as the file declares its own,
     * so they are written along with the new one to keep the existing jobs
     * valid.
     */
    private const string DEFAULT_STAGES = "stages:\n  - review\n  - build\n  - test\n  - deploy";

    /** The top-level `stages` key with its list, either `[a, b]` or one item per line. */
    private const string STAGES = '/^stages:[^\S\r\n]*(?:\[[^\]]*\]|(?:#[^\r\n]*)?(?:\R[^\S\r\n]*(?:[-#][^\r\n]*)?(?=\R|\z))*)/m';

    /** The `stages` key with no item, either `[]` or nothing before the next key. */
    private const string EMPTY_STAGES = '/^stages:[^\S\r\n]*(?:\[\s*\])?(?=[^\S\r\n]*(?:#[^\r\n]*)?(?:\R|\z))(?!(?:[^\S\r\n]*(?:#[^\r\n]*)?\R)+[^\S\r\n]*-)/m';

    private const string REVIEW_ITEM = '/(?:^[^\S\r\n]*-|[\[,])\s*(["\']?)review\1\s*(?:[,\]#]|$)/m';

    private const string INLINE_LIST_START = '/^(stages:[^\S\r\n]*\[)\s*/m';

    private const string FIRST_LINE_ITEM = '/^(stages:[^\r\n]*(\R)(?:[^\S\r\n]*(?:#[^\r\n]*)?\R)*)([^\S\r\n]*)-/m';

    public function insert(string $pipeline): string
    {
        $stages = str($pipeline)->match(self::STAGES);

        if ($stages->isEmpty()) {
            return self::DEFAULT_STAGES . "\n\n" . $pipeline;
        }

        if ($stages->isMatch(self::EMPTY_STAGES)) {
            return str($pipeline)->replaceMatches(self::EMPTY_STAGES, self::DEFAULT_STAGES)->toString();
        }

        if ($stages->isMatch(self::REVIEW_ITEM)) {
            return $pipeline;
        }

        return str($pipeline)
            ->replaceMatches(self::INLINE_LIST_START, '$1review, ')
            ->replaceMatches(self::FIRST_LINE_ITEM, '$1$3- review$2$3-')
            ->toString();
    }
}
