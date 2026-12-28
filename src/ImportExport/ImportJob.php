<?php
declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\ImportExport;

use Xmf\Container\Container;
use Xmf\Queue\JobInterface;
use Xmf\Queue\QueuedJob;

/**
 * Queue job for asynchronous import processing.
 *
 * Resolves the persist callback from the Container by service ID,
 * since closures are not serializable.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
#[QueuedJob(queue: 'import', retries: 1, timeout: 300)]
final class ImportJob implements JobInterface
{
    private readonly string $jobId;

    /**
     * @param class-string<FormatInterface> $formatClass
     * @param string $input Raw input data
     * @param string $pipelineId Container service ID for the persist callback
     */
    public function __construct(
        private readonly string $formatClass,
        private readonly string $input,
        private readonly string $pipelineId,
    ) {
        $this->jobId = bin2hex(random_bytes(16));
    }

    public function handle(Container $c): void
    {
        /** @var FormatInterface $format */
        $format = new ($this->formatClass)();

        /** @var \Closure(array<string, mixed>): bool $persist */
        $persist = $c->get($this->pipelineId);

        $pipeline = new ImportPipeline(
            format: $format,
            persist: $persist,
        );

        $pipeline->run($this->input);
    }

    public function getId(): string
    {
        return $this->jobId;
    }
}
