<?php

declare(strict_types=1);

namespace Xmf\Test\ImportExport;

use PHPUnit\Framework\TestCase;
use Xmf\ImportExport\RowError;
use Xmf\Validation\ConstraintViolation;
use Xmf\Validation\ValidationResult;

final class RowErrorTest extends TestCase
{
    public function testConstruction(): void
    {
        $result = new ValidationResult([
            new ConstraintViolation('name', 'Required', 'required'),
        ]);
        $error = new RowError(3, $result, ['name' => '']);

        self::assertSame(3, $error->rowIndex);
        self::assertSame($result, $error->validationResult);
        self::assertSame(['name' => ''], $error->sourceData);
    }

    public function testDefaultSourceData(): void
    {
        $result = new ValidationResult();
        $error = new RowError(0, $result);

        self::assertSame([], $error->sourceData);
    }

    public function testJsonSerialize(): void
    {
        $violation = new ConstraintViolation('email', 'Invalid email', 'email');
        $result = new ValidationResult([$violation]);
        $error = new RowError(5, $result, ['email' => 'bad']);

        $json = $error->jsonSerialize();

        self::assertSame(5, $json['rowIndex']);
        self::assertIsArray($json['errors']);
        self::assertSame(['email' => 'bad'], $json['sourceData']);
    }

    public function testJsonRoundTrip(): void
    {
        $violation = new ConstraintViolation('x', 'fail', 'test');
        $result = new ValidationResult([$violation]);
        $error = new RowError(1, $result, ['x' => 'val']);

        $encoded = json_encode($error, JSON_THROW_ON_ERROR);
        $decoded = json_decode($encoded, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(1, $decoded['rowIndex']);
        self::assertIsArray($decoded['errors']);
    }
}
