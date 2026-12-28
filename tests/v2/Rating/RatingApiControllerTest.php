<?php

declare(strict_types=1);

namespace Xmf\Test\Rating;

use PHPUnit\Framework\TestCase;
use Xmf\Api\ApiResponse;
use Xmf\Enum\RatingStyle;
use Xmf\Rating\RatingApiController;
use Xmf\Rating\RatingManager;
use XoopsSqliteDatabase;

final class RatingApiControllerTest extends TestCase
{
    private RatingApiController $controller;
    private RatingManager $manager;
    private XoopsSqliteDatabase $db;

    protected function setUp(): void
    {
        $this->db = XoopsSqliteDatabase::create();
        $this->db->exec(RatingManager::createTableSql('xoops'));
        $this->manager = new RatingManager($this->db);
        $this->controller = new RatingApiController($this->manager);
    }

    public function testRateWithValidParams(): void
    {
        $response = $this->controller->rate([
            'module'     => 'xmfportal',
            'entityType' => 'page',
            'entityId'   => 1,
            'uid'        => 5,
            'value'      => '4',
            'style'      => 'stars',
        ]);

        self::assertTrue($response->success);
        self::assertSame(200, $response->statusCode);
        self::assertIsArray($response->data);
        self::assertArrayHasKey('aggregate', $response->data);
        $aggregate = $response->data['aggregate'];
        self::assertSame(1, $aggregate->total);
        self::assertSame(4.0, $aggregate->average);
    }

    public function testRateWithIpAddress(): void
    {
        $response = $this->controller->rate([
            'module'     => 'xmfportal',
            'entityType' => 'page',
            'entityId'   => 1,
            'uid'        => 5,
            'value'      => '+1',
            'style'      => 'thumbs',
            'ipAddress'  => '192.168.1.1',
        ]);

        self::assertTrue($response->success);
        self::assertSame(1, $response->data['aggregate']->total);
    }

    public function testRateMissingModule(): void
    {
        $response = $this->controller->rate([
            'entityType' => 'page',
            'entityId'   => 1,
            'uid'        => 5,
            'value'      => '4',
            'style'      => 'stars',
        ]);

        self::assertFalse($response->success);
        self::assertSame(400, $response->statusCode);
        self::assertNotNull($response->message);
        self::assertStringContainsString('module', $response->message);
    }

    public function testRateMissingMultipleFields(): void
    {
        $response = $this->controller->rate([]);

        self::assertFalse($response->success);
        self::assertSame(400, $response->statusCode);
        self::assertNotNull($response->message);
        self::assertStringContainsString('module', $response->message);
        self::assertStringContainsString('entityType', $response->message);
        self::assertStringContainsString('entityId', $response->message);
        self::assertStringContainsString('uid', $response->message);
        self::assertStringContainsString('value', $response->message);
        self::assertStringContainsString('style', $response->message);
    }

    public function testRateInvalidStyle(): void
    {
        $response = $this->controller->rate([
            'module'     => 'mod',
            'entityType' => 'post',
            'entityId'   => 1,
            'uid'        => 5,
            'value'      => '4',
            'style'      => 'invalid_style',
        ]);

        self::assertFalse($response->success);
        self::assertSame(400, $response->statusCode);
        self::assertNotNull($response->message);
        self::assertStringContainsString('Invalid rating style', $response->message);
    }

    public function testRateUpdatesExistingVote(): void
    {
        // First vote
        $this->controller->rate([
            'module'     => 'mod',
            'entityType' => 'post',
            'entityId'   => 1,
            'uid'        => 5,
            'value'      => '3',
            'style'      => 'stars',
        ]);

        // Update vote
        $response = $this->controller->rate([
            'module'     => 'mod',
            'entityType' => 'post',
            'entityId'   => 1,
            'uid'        => 5,
            'value'      => '5',
            'style'      => 'stars',
        ]);

        self::assertTrue($response->success);
        $aggregate = $response->data['aggregate'];
        self::assertSame(1, $aggregate->total);
        self::assertSame(5.0, $aggregate->average);
    }

    public function testRateAcceptsStringEntityId(): void
    {
        $response = $this->controller->rate([
            'module'     => 'mod',
            'entityType' => 'post',
            'entityId'   => '42',
            'uid'        => '7',
            'value'      => '+1',
            'style'      => 'thumbs',
        ]);

        self::assertTrue($response->success);
        self::assertSame(1, $response->data['aggregate']->total);
    }

    public function testAggregateReturnsSuccess(): void
    {
        // Seed two ratings
        $this->manager->record('mod', 'post', 1, 1, '5', RatingStyle::Stars5);
        $this->manager->record('mod', 'post', 1, 2, '3', RatingStyle::Stars5);

        $response = $this->controller->aggregate('mod', 'post', 1);

        self::assertTrue($response->success);
        self::assertSame(200, $response->statusCode);
        self::assertIsArray($response->data);
        self::assertArrayHasKey('aggregate', $response->data);
        $aggregate = $response->data['aggregate'];
        self::assertSame(2, $aggregate->total);
        self::assertSame(4.0, $aggregate->average);
    }

    public function testAggregateEmptyEntity(): void
    {
        $response = $this->controller->aggregate('mod', 'post', 999);

        self::assertTrue($response->success);
        $aggregate = $response->data['aggregate'];
        self::assertSame(0, $aggregate->total);
        self::assertSame(0.0, $aggregate->average);
    }

    public function testAggregateWithCounts(): void
    {
        $this->manager->record('mod', 'post', 1, 1, 'like', RatingStyle::Reactions);
        $this->manager->record('mod', 'post', 1, 2, 'like', RatingStyle::Reactions);
        $this->manager->record('mod', 'post', 1, 3, 'love', RatingStyle::Reactions);

        $response = $this->controller->aggregate('mod', 'post', 1);

        self::assertTrue($response->success);
        $aggregate = $response->data['aggregate'];
        self::assertSame(3, $aggregate->total);
        self::assertSame(2, $aggregate->countFor('like'));
        self::assertSame(1, $aggregate->countFor('love'));
    }
}
