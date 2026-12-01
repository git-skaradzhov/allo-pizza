<?php

namespace Tests\Unit;

use App\Rules\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberRuleTest extends TestCase
{
    #[DataProvider('validNumbers')]
    public function test_accepts_dialable_numbers(string $value): void
    {
        $this->assertTrue(PhoneNumber::isValid($value));
    }

    #[DataProvider('invalidNumbers')]
    public function test_rejects_text_and_too_short_numbers(string $value): void
    {
        $this->assertFalse(PhoneNumber::isValid($value));
    }

    public static function validNumbers(): array
    {
        return [
            'mobile' => ['0888123456'],
            'spaced mobile' => ['0899 679 006'],
            'international' => ['+359 89 3711081'],
            'international compact' => ['+359882878532'],
            'ruse landline' => ['082 820 820'],
            'dashes and brackets' => ['(082) 82-08-20'],
            'foreign mobile' => ['07446260433'],
            'surrounding spaces' => ['  0888123456 '],
        ];
    }

    public static function invalidNumbers(): array
    {
        return [
            'name in cyrillic' => ['Тест'],
            'full name' => ['Иван Иванов'],
            'latin text' => ['test'],
            'digits with letters' => ['0888abc456'],
            'too short' => ['08765432'],
            'too long' => ['+1234567890123456'],
            'plus in the middle' => ['0888+123456'],
            'only separators' => ['--- ---'],
            'empty' => [''],
        ];
    }
}
