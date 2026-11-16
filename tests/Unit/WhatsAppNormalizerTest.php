<?php

namespace Tests\Unit;

use App\Services\WhatsAppNormalizer;
use PHPUnit\Framework\TestCase;

class WhatsAppNormalizerTest extends TestCase
{
    private WhatsAppNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->normalizer = new WhatsAppNormalizer;
    }

    public function test_indonesian_local_prefix_zero_becomes_62(): void
    {
        $this->assertSame('6281234567890', $this->normalizer->normalize('081234567890'));
    }

    public function test_existing_62_prefix_is_preserved(): void
    {
        $this->assertSame('6281234567890', $this->normalizer->normalize('6281234567890'));
    }

    public function test_formatting_characters_are_stripped(): void
    {
        $this->assertSame('6281234567890', $this->normalizer->normalize('+62 812-3456-7890'));
        $this->assertSame('6281234567890', $this->normalizer->normalize('(0812) 3456 7890'));
        $this->assertSame('6281234567890', $this->normalizer->normalize('  081234567890  '));
    }

    public function test_valid_international_numbers_are_preserved(): void
    {
        $this->assertSame('14155552671', $this->normalizer->normalize('+14155552671'));
        $this->assertSame('14155552671', $this->normalizer->normalize('14155552671'));
        $this->assertSame('60123456789', $this->normalizer->normalize('+60 12-345 6789'));
    }

    public function test_empty_and_whitespace_input_is_rejected(): void
    {
        $this->assertNull($this->normalizer->normalize(''));
        $this->assertNull($this->normalizer->normalize('   '));
    }

    public function test_letters_and_mixed_content_are_rejected(): void
    {
        $this->assertNull($this->normalizer->normalize('abc12345678'));
        $this->assertNull($this->normalizer->normalize('081234567890ext5'));
        $this->assertNull($this->normalizer->normalize('0812+3456+7890'));
    }

    public function test_unsupported_formats_are_rejected(): void
    {
        $this->assertNull($this->normalizer->normalize('0812.3456.7890'));
        $this->assertNull($this->normalizer->normalize('006281234567890'));
        $this->assertNull($this->normalizer->normalize('+081234567890'));
    }

    public function test_too_short_and_too_long_numbers_are_rejected(): void
    {
        $this->assertNull($this->normalizer->normalize('12345'));
        $this->assertNull($this->normalizer->normalize('62812'));
        $this->assertNull($this->normalizer->normalize('081234567890123456789'));
        $this->assertNull($this->normalizer->normalize('1234567890123456'));
    }

    public function test_link_uses_https_wa_me_with_encoded_message(): void
    {
        $link = $this->normalizer->link('6281234567890', 'Test Excavator');

        $this->assertSame(
            'https://wa.me/6281234567890?text='.rawurlencode('Halo, saya tertarik untuk menyewa Test Excavator. Apakah peralatan tersebut masih tersedia?'),
            $link
        );
    }

    public function test_link_encodes_special_characters_in_equipment_name(): void
    {
        $link = $this->normalizer->link('6281234567890', 'Excavator & "Loader" <x>');

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $link);
        $this->assertStringContainsString(rawurlencode('Excavator & "Loader" <x>'), $link);
        $this->assertStringNotContainsString('<x>', $link);
    }

    public function test_mask_keeps_only_prefix_and_last_two_digits(): void
    {
        $this->assertSame('62*********90', $this->normalizer->mask('6281234567890'));
        $this->assertSame('****', $this->normalizer->mask('1234'));
    }
}
