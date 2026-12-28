<?php

declare(strict_types=1);

namespace Xmf\Test\Blueprint;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Blueprint\AutoAdminController;
use Xmf\Blueprint\AutoAdminFormFactory;
use Xmf\Blueprint\BlueprintDefinition;

#[CoversClass(AutoAdminController::class)]
#[CoversClass(AutoAdminFormFactory::class)]
final class AutoAdminFormFactoryTest extends TestCase
{
    #[Test]
    public function itBuildsAnInvoiceEditFormInsteadOfReturningPhpSource(): void
    {
        $definition = new BlueprintDefinition('billingdemo');
        $definition->addEntity('invoice', [
            ['name' => 'invoice_id', 'type' => 'INT'],
            ['name' => 'document_no', 'type' => 'TXTBOX', 'maxlength' => 50, 'required' => true],
            ['name' => 'customer_id', 'type' => 'INT', 'required' => true],
            ['name' => 'currency_code', 'type' => 'TXTBOX', 'maxlength' => 3, 'required' => true, 'default' => 'USD'],
            ['name' => 'document_date', 'type' => 'DATE'],
            ['name' => 'due_date', 'type' => 'DATE'],
            ['name' => 'status', 'type' => 'TXTBOX', 'maxlength' => 20, 'required' => true, 'default' => 'draft'],
        ]);

        $entity = new \XoopsObject();
        $entity->initVar('invoice_id', XOBJ_DTYPE_INT, 1);
        $entity->initVar('document_no', XOBJ_DTYPE_TXTBOX, 'INV-2026-0001');
        $entity->initVar('customer_id', XOBJ_DTYPE_INT, 42);
        $entity->initVar('currency_code', XOBJ_DTYPE_TXTBOX, 'USD');
        $entity->initVar('document_date', XOBJ_DTYPE_TXTBOX, '2026-08-13');
        $entity->initVar('due_date', XOBJ_DTYPE_TXTBOX, '');
        $entity->initVar('status', XOBJ_DTYPE_TXTBOX, 'draft');

        $form = (new AutoAdminFormFactory())->build(
            $definition,
            'invoice',
            $entity,
            'invoice_id',
            1,
        );

        $elementNames = array_map(
            static fn(\XoopsFormElement $element): string => $element->getName(),
            $form->getElements(),
        );

        self::assertSame([
            'document_no',
            'customer_id',
            'currency_code',
            'document_date',
            'due_date',
            'status',
            'op',
            'invoice_id',
            'submit',
        ], $elementNames);
        self::assertInstanceOf(\XoopsFormHidden::class, $form->getElements()[6]);
        self::assertInstanceOf(\XoopsFormHidden::class, $form->getElements()[7]);
        self::assertStringContainsString('action="invoice.php"', $form->render());
        self::assertStringNotContainsString('<?php', $form->render());
    }

    #[Test]
    public function editHandlerRendersTheRuntimeFormInsteadOfGeneratedControllerSource(): void
    {
        $definition = new BlueprintDefinition('billingdemo');
        $definition->addEntity('invoice', [
            ['name' => 'invoice_id', 'type' => 'INT'],
            ['name' => 'document_no', 'type' => 'TXTBOX', 'required' => true],
            ['name' => 'currency_code', 'type' => 'TXTBOX', 'default' => 'USD'],
        ]);

        $entity = new \XoopsObject();
        $entity->initVar('invoice_id', XOBJ_DTYPE_INT, 1);
        $entity->initVar('document_no', XOBJ_DTYPE_TXTBOX, 'INV-2026-0001');
        $entity->initVar('currency_code', XOBJ_DTYPE_TXTBOX, 'USD');
        $entity->unsetNew();

        $handler = new \XoopsPersistableObjectHandler(
            null,
            'billingdemo_invoice',
            \XoopsObject::class,
            'invoice_id',
            'document_no',
        );
        $handler->insert($entity);

        $previousGet = $_GET;
        $previousRequest = $_REQUEST;
        $previousTpl = $GLOBALS['xoopsTpl'] ?? null;
        $_GET = ['invoice_id' => '1'];
        $_REQUEST = $_GET;
        $GLOBALS['xoopsTpl'] = new class {
            /** @var array<string, mixed> */
            public array $assigned = [];

            public function assign(string $name, mixed $value): void
            {
                $this->assigned[$name] = $value;
            }
        };

        $method = new \ReflectionMethod(AutoAdminController::class, 'handleEdit');
        ob_start();
        try {
            $method->invoke(
                new AutoAdminController(),
                $handler,
                $definition,
                'invoice',
                'invoice_id',
            );
            $html = (string) ob_get_contents();
        } finally {
            ob_end_clean();
            $_GET = $previousGet;
            $_REQUEST = $previousRequest;
            if (null === $previousTpl) {
                unset($GLOBALS['xoopsTpl']);
            } else {
                $GLOBALS['xoopsTpl'] = $previousTpl;
            }
        }

        self::assertStringContainsString('action="invoice.php"', $html);
        self::assertStringNotContainsString('<?php', $html);
        self::assertStringNotContainsString('switch ($op)', $html);
    }
}
