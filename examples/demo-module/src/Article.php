<?php

declare(strict_types=1);

namespace XmfDemo;

use Xmf\Attribute\Field;
use Xmf\Enum\DataType;
use Xmf\Enum\ObjectStatus;
use Xmf\Enum\RowStatus;
use Xmf\Object\AccessorsTrait;
use Xmf\Object\AuditTrailTrait;
use Xmf\Object\ChangeTrackingTrait;
use Xmf\Object\CommonFieldsTrait;
use Xmf\Object\JsonFieldsTrait;
use Xmf\Object\MultiLingualTrait;
use Xmf\Object\SeoFieldsTrait;
use Xmf\Object\XmfObjectTrait;

/**
 * Article entity — the main content object.
 *
 * Demonstrates PHP 8.4 property hooks + asymmetric visibility as a typed
 * facade over XoopsObject::$vars, with #[Field] attributes for introspection.
 *
 * All 7 Object traits working together:
 * - ChangeTrackingTrait: dirty-field detection for partial UPDATEs
 * - XmfObjectTrait:      type-coerced getVar, isNew wrapper
 * - AccessorsTrait:       formatted timestamps, usernames, truncation
 * - AuditTrailTrait:      row_flag soft-delete, isActive check
 * - SeoFieldsTrait:       meta_title, meta_description, meta_keywords, short_url
 * - JsonFieldsTrait:      encode/decode/merge JSON stored in text columns
 * - MultiLingualTrait:    per-language field variants (title_fr, etc.)
 * - CommonFieldsTrait:    initCommonVar() concrete helper
 */
class Article extends \XoopsObject
{
    use ChangeTrackingTrait;
    use XmfObjectTrait;
    use AccessorsTrait;
    use AuditTrailTrait;
    use CommonFieldsTrait;
    use SeoFieldsTrait;
    use JsonFieldsTrait;
    use MultiLingualTrait;

    // ----------------------------------------------------------------
    // PHP 8.4 Property Hooks — typed facade over XoopsObject vars
    //
    // IMPORTANT: Use `set { }` block form, NOT `set =>` arrow form.
    // Arrow form implicitly assigns the return value to backing storage,
    // which fails because setVar() returns void.
    // ----------------------------------------------------------------

    #[Field(column: 'article_id', type: DataType::Integer, label: 'ID')]
    public private(set) int $id {
        get => (int) $this->getVar('article_id', 'n');
        set { $this->setVar('article_id', $value); }
    }

    #[Field(column: 'uid', type: DataType::Integer, label: 'Author')]
    public int $uid {
        get => (int) $this->getVar('uid', 'n');
        set { $this->setVar('uid', $value); }
    }

    #[Field(column: 'title', type: DataType::TxtBox, maxLength: 255, required: true, label: 'Title')]
    public string $title {
        get => (string) $this->getVar('title', 'n');
        set {
            if (strlen($value) > 255) {
                throw new \InvalidArgumentException('Title must not exceed 255 characters');
            }
            $this->setVar('title', $value);
        }
    }

    #[Field(column: 'status', type: DataType::Integer, label: 'Status')]
    public ObjectStatus $status {
        get => ObjectStatus::from((int) $this->getVar('status', 'n'));
        set { $this->setVar('status', $value->value); }
    }

    #[Field(column: 'category_id', type: DataType::Integer, label: 'Category')]
    public int $categoryId {
        get => (int) $this->getVar('category_id', 'n');
        set { $this->setVar('category_id', $value); }
    }

    #[Field(column: 'body', type: DataType::TxtArea, label: 'Body')]
    public string $body {
        get => (string) $this->getVar('body', 'n');
        set { $this->setVar('body', $value); }
    }

    #[Field(column: 'author_email', type: DataType::TxtBox, label: 'Author Email')]
    public string $authorEmail {
        get => (string) $this->getVar('author_email', 'n');
        set { $this->setVar('author_email', $value); }
    }

    #[Field(column: 'date_created', type: DataType::MediumTime, label: 'Created')]
    public int $dateCreated {
        get => (int) $this->getVar('date_created', 'n');
        set { $this->setVar('date_created', $value); }
    }

    #[Field(column: 'date_updated', type: DataType::MediumTime, label: 'Updated')]
    public int $dateUpdated {
        get => (int) $this->getVar('date_updated', 'n');
        set { $this->setVar('date_updated', $value); }
    }

    #[Field(column: 'date_publish', type: DataType::MediumTime, label: 'Publish Date')]
    public int $datePublish {
        get => (int) $this->getVar('date_publish', 'n');
        set { $this->setVar('date_publish', $value); }
    }

    #[Field(column: 'date_expire', type: DataType::MediumTime, label: 'Expiry Date')]
    public int $dateExpire {
        get => (int) $this->getVar('date_expire', 'n');
        set { $this->setVar('date_expire', $value); }
    }

    #[Field(column: 'weight', type: DataType::Integer, label: 'Weight')]
    public int $weight {
        get => (int) $this->getVar('weight', 'n');
        set { $this->setVar('weight', $value); }
    }

    #[Field(column: 'tags_json', type: DataType::TxtArea, label: 'Tags (JSON)')]
    public string $tagsJson {
        get => (string) $this->getVar('tags_json', 'n');
        set { $this->setVar('tags_json', $value); }
    }

    #[Field(column: 'title_fr', type: DataType::TxtBox, label: 'Title (FR)')]
    public string $titleFr {
        get => (string) $this->getVar('title_fr', 'n');
        set { $this->setVar('title_fr', $value); }
    }

    // SEO properties
    #[Field(column: 'meta_title', type: DataType::TxtBox, label: 'Meta Title')]
    public string $metaTitle {
        get => (string) $this->getVar('meta_title', 'n');
        set { $this->setVar('meta_title', $value); }
    }

    #[Field(column: 'meta_description', type: DataType::TxtArea, label: 'Meta Description')]
    public string $metaDescription {
        get => (string) $this->getVar('meta_description', 'n');
        set { $this->setVar('meta_description', $value); }
    }

    #[Field(column: 'meta_keywords', type: DataType::TxtBox, label: 'Meta Keywords')]
    public string $metaKeywords {
        get => (string) $this->getVar('meta_keywords', 'n');
        set { $this->setVar('meta_keywords', $value); }
    }

    #[Field(column: 'short_url', type: DataType::TxtBox, label: 'Short URL')]
    public string $shortUrl {
        get => (string) $this->getVar('short_url', 'n');
        set { $this->setVar('short_url', $value); }
    }

    // Audit properties
    #[Field(column: 'row_flag', type: DataType::TxtBox, label: 'Row Flag')]
    public string $rowFlag {
        get => (string) $this->getVar('row_flag', 'n');
        set { $this->setVar('row_flag', $value); }
    }

    #[Field(column: 'row_uid', type: DataType::Integer, label: 'Row User')]
    public int $rowUid {
        get => (int) $this->getVar('row_uid', 'n');
        set { $this->setVar('row_uid', $value); }
    }

    #[Field(column: 'row_dt', type: DataType::MediumTime, label: 'Row DateTime')]
    public int $rowDt {
        get => (int) $this->getVar('row_dt', 'n');
        set { $this->setVar('row_dt', $value); }
    }

    // ----------------------------------------------------------------
    // Constructor — registers fields with XoopsObject via initVar()
    // ----------------------------------------------------------------

    public function __construct()
    {
        $this->initCommonFields();
        $this->initSeoFields();
        $this->initAuditFields();

        // Additional fields
        $this->initVar('category_id', DataType::Integer->value, 0);
        $this->initVar('body', DataType::TxtArea->value, '');
        $this->initVar('author_email', DataType::TxtBox->value, '');
        $this->initVar('date_publish', DataType::MediumTime->value, 0);
        $this->initVar('date_expire', DataType::MediumTime->value, 0);
        $this->initVar('tags_json', DataType::TxtArea->value, '');

        // Multilingual variant
        $this->initVar('title_fr', DataType::TxtBox->value, '');
    }

    protected function initCommonFields(): void
    {
        $this->initVar('article_id', DataType::Integer->value);
        $this->initCommonVar('uid');
        $this->initCommonVar('title');
        $this->initCommonVar('status');
        $this->initCommonVar('date_created');
        $this->initCommonVar('date_updated');
        $this->initCommonVar('weight');
    }

    protected function initSeoFields(): void
    {
        $this->initSeoVars();
    }

    protected function initAuditFields(): void
    {
        $this->initAuditVars();
    }
}
