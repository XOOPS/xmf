<?php

declare(strict_types=1);

namespace XmfDemo;

use Xmf\Attribute\Field;
use Xmf\Enum\DataType;
use Xmf\Object\ChangeTrackingTrait;
use Xmf\Object\TreeTrait;

/**
 * Category entity — hierarchical content organizer.
 *
 * Demonstrates PHP 8.4 property hooks with TreeTrait + ChangeTrackingTrait.
 */
class Category extends \XoopsObject
{
    use ChangeTrackingTrait;
    use TreeTrait;

    // ----------------------------------------------------------------
    // PHP 8.4 Property Hooks
    // ----------------------------------------------------------------

    #[Field(column: 'category_id', type: DataType::Integer, label: 'ID')]
    public private(set) int $id {
        get => (int) $this->getVar('category_id', 'n');
        set { $this->setVar('category_id', $value); }
    }

    #[Field(column: 'parent_id', type: DataType::Integer, label: 'Parent')]
    public int $parentId {
        get => (int) $this->getVar('parent_id', 'n');
        set { $this->setVar('parent_id', $value); }
    }

    #[Field(column: 'name', type: DataType::TxtBox, maxLength: 255, required: true, label: 'Name')]
    public string $name {
        get => (string) $this->getVar('name', 'n');
        set { $this->setVar('name', $value); }
    }

    #[Field(column: 'weight', type: DataType::Integer, label: 'Weight')]
    public int $weight {
        get => (int) $this->getVar('weight', 'n');
        set { $this->setVar('weight', $value); }
    }

    // ----------------------------------------------------------------
    // Constructor
    // ----------------------------------------------------------------

    public function __construct()
    {
        $this->initVar('category_id', DataType::Integer->value);
        $this->initVar('parent_id', DataType::Integer->value, 0);
        $this->initVar('name', DataType::TxtBox->value, '');
        $this->initVar('weight', DataType::Integer->value, 0);
    }
}
