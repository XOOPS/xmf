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
 * Queue job for asynchronous export processing.
 *
 * Resolves the entity source and stores the result via Container services.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
#[QueuedJob(queue: 'export', retries: 1, timeout: 300)]
final class ExportJob implements JobInterface
{
    private readonly string $jobId;

    /**
     * @param class-string<FormatInterface> $formatClass
     * @param string $pipelineId Container service ID for the entity iterable
     * @param string $resultKey Container service ID to store the ExportResult
     */
    public function __construct(
        private readonly string $formatClass,
        private readonly string $pipelineId,
        private readonly string $resultKey,
    ) {
        $this->jobId = bin2hex(random_bytes(16));
    }

    public function handle(Container $c): void
    {
        /** @var FormatInterface $format */
        $format = new ($this->formatClass)();

        /** @var iterable<int, object|array<string, mixed>> $entities */
        $entities = $c->get($this->pipelineId);

        $pipeline = new ExportPipeline(format: $format);
        $result = $pipeline->run($entities);

        // Store result in container for retrieval
        $c->factory($this->resultKey, static fn(): ExportResult => $result, true);
    }

    public function getId(): string
    {
        return $this->jobId;
    }
}
