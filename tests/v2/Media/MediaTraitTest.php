<?php

declare(strict_types=1);

namespace Xmf\Test\Media;

use PHPUnit\Framework\TestCase;
use Xmf\Media\MediaAwareInterface;
use Xmf\Media\MediaTrait;

final class MediaTraitTest extends TestCase
{
    private \XoopsObject $object;

    protected function setUp(): void
    {
        $this->object = new class extends \XoopsObject implements MediaAwareInterface {
            use MediaTrait;

            public function __construct()
            {
                $this->initVar('id', XOBJ_DTYPE_INT, 0);
                $this->initVar('title', XOBJ_DTYPE_TXTBOX, '');
                $this->initMediaField();
            }
        };
    }

    public function testInitMediaFieldRegistersVar(): void
    {
        $this->assertArrayHasKey('media_id', $this->object->vars);
    }

    public function testGetMediaIdDefaultsToZero(): void
    {
        $this->assertSame(0, $this->object->getMediaId());
    }

    public function testSetMediaIdUpdatesValue(): void
    {
        $this->object->setMediaId(42);
        $this->assertSame(42, $this->object->getMediaId());
    }

    public function testImplementsMediaAwareInterface(): void
    {
        $this->assertInstanceOf(MediaAwareInterface::class, $this->object);
    }

    public function testMultipleSetMediaIdCalls(): void
    {
        $this->object->setMediaId(10);
        $this->assertSame(10, $this->object->getMediaId());

        $this->object->setMediaId(20);
        $this->assertSame(20, $this->object->getMediaId());
    }
}
