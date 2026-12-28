<?php

declare(strict_types=1);

namespace Xmf\Test\Api;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Xmf\Api\AuthMode;
use Xmf\Api\HttpMethod;
use Xmf\Api\Operation;
use Xmf\Api\OperationExecutor;
use Xmf\Api\OperationRegistry;
use Xmf\Api\OperationRouter;
use Xmf\Api\ProblemDetails;
use Xmf\Api\RequestContext;
use Xmf\Api\StateProcessorInterface;
use Xmf\Api\StateProviderInterface;

final class OperationTest extends TestCase
{
    public function testRegistryRejectsAmbiguousRoutesAndRouterExtractsParameters(): void
    {
        $registry = new OperationRegistry();
        $operation = new Operation(
            'article.show',
            HttpMethod::Get,
            '/api/articles/{slug}',
            AuthMode::Optional,
            provider: 'article.provider',
        );
        $registry->register($operation);
        $registry->register(new Operation(
            'article.list',
            HttpMethod::Get,
            '/api/articles',
            provider: 'article.list.provider',
        ));

        $match = (new OperationRouter($registry))->match(HttpMethod::Get, '/api/articles/hello%20xoops');
        self::assertNotNull($match);
        self::assertSame('article.show', $match->operation->name);
        self::assertSame(['slug' => 'hello xoops'], $match->routeParameters);

        $this->expectException(\LogicException::class);
        $registry->register(new Operation(
            'article.by-id',
            HttpMethod::Get,
            '/api/articles/{id}',
            provider: 'other.provider',
        ));
    }

    public function testRouterReportsAllowedMethods(): void
    {
        $registry = new OperationRegistry();
        $registry->register(new Operation('article.show', HttpMethod::Get, '/articles/{slug}', provider: 'provider'));
        $registry->register(new Operation('article.update', HttpMethod::Put, '/articles/{slug}', processor: 'processor'));

        self::assertSame(
            [HttpMethod::Get, HttpMethod::Put],
            (new OperationRouter($registry))->allowedMethods('/articles/example'),
        );
    }

    public function testExecutorUsesProviderForReadsAndProcessorForWrites(): void
    {
        $provider = new class implements StateProviderInterface {
            public function provide(Operation $operation, RequestContext $context): mixed
            {
                return $context->route('slug');
            }
        };
        $processor = new class implements StateProcessorInterface {
            public function process(mixed $input, Operation $operation, RequestContext $context): mixed
            {
                return ['input' => $input, 'actor' => $context->identity];
            }
        };
        $container = new class($provider, $processor) implements ContainerInterface {
            public function __construct(private object $provider, private object $processor)
            {
            }

            public function get(string $id): mixed
            {
                return $id === 'provider' ? $this->provider : $this->processor;
            }

            public function has(string $id): bool
            {
                return in_array($id, ['provider', 'processor'], true);
            }
        };
        $executor = new OperationExecutor($container);

        self::assertSame('first', $executor->execute(
            new Operation('read', HttpMethod::Get, '/items/{slug}', provider: 'provider'),
            new RequestContext(['slug' => 'first']),
        ));
        self::assertSame(['input' => ['name' => 'new'], 'actor' => 7], $executor->execute(
            new Operation('write', HttpMethod::Post, '/items', processor: 'processor'),
            new RequestContext(identity: 7),
            ['name' => 'new'],
        ));
    }

    public function testProblemDetailsRejectsReservedExtensions(): void
    {
        $problem = new ProblemDetails(422, 'Validation failed', extensions: ['errors' => ['title' => 'required']]);
        self::assertSame(422, $problem->jsonSerialize()['status']);
        self::assertArrayNotHasKey('detail', $problem->jsonSerialize());

        $this->expectException(\InvalidArgumentException::class);
        new ProblemDetails(400, 'Bad request', extensions: ['status' => 999]);
    }
}
