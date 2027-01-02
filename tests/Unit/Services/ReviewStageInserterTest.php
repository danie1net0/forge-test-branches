<?php

declare(strict_types=1);

use Ddr\ForgeTestBranches\Services\ReviewStageInserter;

test('adds the review stage in the format of the existing list', function (string $pipeline, string $expected): void {
    expect(new ReviewStageInserter()->insert($pipeline))->toBe($expected);
})->with([
    'indented items' => ["stages:\n  - test\n", "stages:\n  - review\n  - test\n"],
    'items without indentation' => ["stages:\n- test\n- deploy\n", "stages:\n- review\n- test\n- deploy\n"],
    'comments and blank lines before the items' => ["stages: # order\n\n  # first\n    - test\n", "stages: # order\n\n  # first\n    - review\n    - test\n"],
    'Windows line endings' => ["stages:\r\n  - test\r\n", "stages:\r\n  - review\r\n  - test\r\n"],
    'inline list' => ["stages: [build, test]\n", "stages: [review, build, test]\n"],
    'inline list over several lines' => ["stages: [\n  build,\n  test\n]\n", "stages: [review, build,\n  test\n]\n"],
    'after other keys' => ["image: php\n\nstages:\n  - test\n\ntest:\n  stage: test\n", "image: php\n\nstages:\n  - review\n  - test\n\ntest:\n  stage: test\n"],
]);

test('adds the review stage when the word only appears elsewhere', function (string $pipeline, string $expected): void {
    expect(new ReviewStageInserter()->insert($pipeline))->toBe($expected);
})->with([
    'in a job' => ["stages:\n  - test\n\ncode_review:\n  script:\n    - review\n", "stages:\n  - review\n  - test\n\ncode_review:\n  script:\n    - review\n"],
    'in another stage' => ["stages:\n  - code-review\n  - review-apps\n", "stages:\n  - review\n  - code-review\n  - review-apps\n"],
    'in another inline stage' => ['stages: [code-review, review-apps]', 'stages: [review, code-review, review-apps]'],
    'in a comment' => ["stages:\n  # review\n  - test # review\n", "stages:\n  # review\n  - review\n  - test # review\n"],
]);

test('leaves the pipeline untouched when it already has the review stage', function (string $pipeline): void {
    expect(new ReviewStageInserter()->insert($pipeline))->toBe($pipeline);
})->with([
    'first item' => ["stages:\n  - review\n  - test\n"],
    'last item, after a comment and a blank line' => ["stages:\n  - test\n\n  # apps\n  - review"],
    'item with a comment' => ["stages:\n  - review # apps\n"],
    'quoted item' => ["stages:\n  - 'review'\n"],
    'Windows line endings' => ["stages:\r\n  - test\r\n  - review\r\n"],
    'inline list' => ['stages: [test, "review"]'],
    'start of an inline list' => ['stages: [review, test]'],
]);

test('keeps the default stages of GitLab when the pipeline declares none', function (string $pipeline): void {
    expect(new ReviewStageInserter()->insert($pipeline))
        ->toBe("stages:\n  - review\n  - build\n  - test\n  - deploy\n\n{$pipeline}");
})->with([
    'job only' => ["test_job:\n  script: test\n"],
    'word in a comment' => ["# stages: none\ntest_job:\n  script: test\n"],
    'key inside a job' => ["test_job:\n  stages:\n    - review\n"],
]);

test('fills an empty list of stages with the default stages of GitLab', function (string $pipeline, string $expected): void {
    expect(new ReviewStageInserter()->insert($pipeline))->toBe($expected);
})->with([
    'empty inline list' => ["stages: []\n\nunit:\n  script: test\n", "stages:\n  - review\n  - build\n  - test\n  - deploy\n\nunit:\n  script: test\n"],
    'empty inline list with a space and a comment' => ["stages: [ ] # none\n", "stages:\n  - review\n  - build\n  - test\n  - deploy # none\n"],
    'no value' => ["stages:\n\n# unit tests\nunit:\n  script:\n    - test\n", "stages:\n  - review\n  - build\n  - test\n  - deploy\n\n# unit tests\nunit:\n  script:\n    - test\n"],
    'no value at the end of the file' => ['stages:', "stages:\n  - review\n  - build\n  - test\n  - deploy"],
    'Windows line endings' => ["stages: []\r\nunit:\r\n  script: test\r\n", "stages:\n  - review\n  - build\n  - test\n  - deploy\r\nunit:\r\n  script: test\r\n"],
]);

test('is shared by the container', function (): void {
    expect(resolve(ReviewStageInserter::class))->toBe(resolve(ReviewStageInserter::class));
});
