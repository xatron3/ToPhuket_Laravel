<?php

namespace Tests\Unit;

use App\Support\TextDiff;
use PHPUnit\Framework\TestCase;

class TextDiffTest extends TestCase
{
    public function test_it_marks_added_text_and_keeps_the_shared_text(): void
    {
        $segments = TextDiff::segments('Hello world.', 'Hello brave new world.');

        $this->assertSame('Hello world.', $this->oldText($segments));
        $this->assertSame('Hello brave new world.', $this->newText($segments));
        $this->assertContains('added', array_column($segments, 'type'));
        $this->assertNotContains('removed', array_column($segments, 'type'));
    }

    public function test_it_marks_removed_text_and_keeps_the_shared_text(): void
    {
        $segments = TextDiff::segments('Hello brave new world.', 'Hello world.');

        $this->assertSame('Hello brave new world.', $this->oldText($segments));
        $this->assertSame('Hello world.', $this->newText($segments));
        $this->assertContains('removed', array_column($segments, 'type'));
        $this->assertNotContains('added', array_column($segments, 'type'));
    }

    public function test_it_treats_html_tags_as_tokens_so_markup_changes_show_next_to_the_text(): void
    {
        $segments = TextDiff::segments('<p>Old copy.</p>', '<p>New copy.</p>');

        $removed = $this->textOfType($segments, 'removed');
        $added = $this->textOfType($segments, 'added');
        $equal = $this->textOfType($segments, 'equal');

        $this->assertSame(['Old'], $removed);
        $this->assertSame(['New'], $added);
        $this->assertStringContainsString('<p>', implode('', $equal));
        $this->assertStringContainsString('</p>', implode('', $equal));

        $markupChange = TextDiff::segments('<p>Keep</p>', '<h2>Keep</h2>');

        $this->assertSame(['<p>', '</p>'], $this->textOfType($markupChange, 'removed'));
        $this->assertSame(['<h2>', '</h2>'], $this->textOfType($markupChange, 'added'));
    }

    public function test_it_handles_empty_and_identical_values(): void
    {
        $this->assertSame([], TextDiff::segments('', ''));
        $this->assertSame([['type' => 'equal', 'text' => 'Same']], TextDiff::segments('Same', 'Same'));
        $this->assertSame([['type' => 'added', 'text' => 'New']], TextDiff::segments('', 'New'));
        $this->assertSame([['type' => 'removed', 'text' => 'Old']], TextDiff::segments('Old', ''));
    }

    public function test_it_falls_back_to_whole_blocks_for_large_different_values(): void
    {
        $old = str_repeat('old words here ', 200);
        $new = str_repeat('brand new sentence ', 200);

        $segments = TextDiff::segments($old, $new);

        $this->assertSame($old, $this->oldText($segments));
        $this->assertSame($new, $this->newText($segments));
        $this->assertContains('removed', array_column($segments, 'type'));
        $this->assertContains('added', array_column($segments, 'type'));
    }

    /**
     * @param  array<int, array{type: string, text: string}>  $segments
     */
    private function oldText(array $segments): string
    {
        return implode('', array_map(
            static fn (array $segment): string => $segment['type'] === 'added' ? '' : $segment['text'],
            $segments
        ));
    }

    /**
     * @param  array<int, array{type: string, text: string}>  $segments
     */
    private function newText(array $segments): string
    {
        return implode('', array_map(
            static fn (array $segment): string => $segment['type'] === 'removed' ? '' : $segment['text'],
            $segments
        ));
    }

    /**
     * @param  array<int, array{type: string, text: string}>  $segments
     * @return array<int, string>
     */
    private function textOfType(array $segments, string $type): array
    {
        return array_values(array_map(
            static fn (array $segment): string => $segment['text'],
            array_filter($segments, static fn (array $segment): bool => $segment['type'] === $type)
        ));
    }
}
