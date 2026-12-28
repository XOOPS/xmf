<?php

declare(strict_types=1);

namespace Xmf\Test\Object;

use PHPUnit\Framework\TestCase;

final class MultiLingualTraitTest extends TestCase
{
    private function createObject(): \XoopsObject
    {
        return new class extends \XoopsObject {
            use \Xmf\Object\MultiLingualTrait;

            public function __construct()
            {
                $this->initVar('title', XOBJ_DTYPE_TXTBOX, 'Default Title');
                $this->initVar('title_en', XOBJ_DTYPE_TXTBOX, '');
                $this->initVar('title_fr', XOBJ_DTYPE_TXTBOX, '');
            }
        };
    }

    public function testGetLocalizedVar(): void
    {
        $obj = $this->createObject();
        $obj->setVar('title_fr', 'Titre');
        $this->assertSame('Titre', $obj->getLocalizedVar('title', 'fr'));
    }

    public function testGetLocalizedVarFallback(): void
    {
        $obj = $this->createObject();
        $this->assertSame('Default Title', $obj->getLocalizedVar('title', 'de'));
    }

    public function testSetLocalizedVar(): void
    {
        $obj = $this->createObject();
        $obj->setLocalizedVar('title', 'English Title', 'en');
        $this->assertSame('English Title', $obj->getVar('title_en'));
    }

    public function testGetAvailableLanguages(): void
    {
        $obj = $this->createObject();
        $langs = $obj->getAvailableLanguages();
        $this->assertContains('en', $langs);
        $this->assertContains('fr', $langs);
    }
}
