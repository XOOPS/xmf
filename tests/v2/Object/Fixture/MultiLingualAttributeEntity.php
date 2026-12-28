<?php

declare(strict_types=1);

namespace Xmf\Test\Object\Fixture;

use Xmf\Attribute\Column;
use Xmf\Attribute\Table;
use Xmf\Object\MultiLingualTrait;
use Xmf\Repository\EntityBridge;

/**
 * An attribute entity — no \XoopsObject, no $vars — carrying localized columns.
 */
#[Table('xmf_test_multilingual')]
class MultiLingualAttributeEntity
{
    use EntityBridge;
    use MultiLingualTrait;

    #[Column('id', primaryKey: true, autoIncrement: true)]
    public private(set) int $id = 0;

    #[Column('title')]
    public string $title = 'Apple pie';

    #[Column('title_en')]
    public string $titleEn = 'Apple pie';

    #[Column('title_es')]
    public string $titleEs = '';
}
