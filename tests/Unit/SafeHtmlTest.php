<?php

namespace Tests\Unit;

use App\Support\SafeHtml;
use PHPUnit\Framework\TestCase;

class SafeHtmlTest extends TestCase
{
    public function test_keeps_simple_formatting_and_vietnamese_text(): void
    {
        $html = '<p>Bấm <strong>Space</strong> và <em>giữ</em></p><ol><li>Nhất chớm</li></ol><ul><li><b>Nhì</b> ưu</li></ul>';

        $this->assertSame($html, SafeHtml::clean($html));
    }

    public function test_removes_scripts_attributes_links_and_unknown_tags(): void
    {
        $dirty = '<p onclick="x()" style="color:red">A<script>alert(1)</script><a href="javascript:alert(1)">B</a><img src=x onerror=alert(1)></p><div><span class="c">C</span></div><iframe src="//evil"></iframe><!-- note -->';

        $this->assertSame('<p>AB</p>C', SafeHtml::clean($dirty));
    }

    public function test_empty_content_has_no_visible_text(): void
    {
        $this->assertSame('', SafeHtml::clean('  '));
        $this->assertSame('', SafeHtml::text(SafeHtml::clean('<p>&nbsp;</p><p><br></p>')));
    }
}
