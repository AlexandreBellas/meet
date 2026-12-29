<?php

namespace Tests\Unit\Library;

use Meeting_labels;
use Tests\TestCase;

class MeetingLabelsTest extends TestCase
{
    private Meeting_labels $labels;

    protected function setUp(): void
    {
        require_once APPPATH . 'libraries/Meeting_labels.php';

        $this->labels = new Meeting_labels();
    }

    public function testValidLabelIsAccepted(): void
    {
        $this->assertTrue($this->labels->is_valid('30min'));
        $this->assertTrue($this->labels->is_valid('60min'));
        $this->assertTrue($this->labels->is_valid('intro-call'));
    }

    public function testUnknownStyleLabelsCanStillBeWellFormed(): void
    {
        $this->assertTrue($this->labels->is_valid('missing-meeting'));
        $this->assertNull($this->labels->find_service([['id' => 1, 'name' => '30min']], 'missing-meeting'));
    }

    public function testMaliciousLabelsAreRejected(): void
    {
        $rejected = [
            '../',
            '..%2f',
            '%2e%2e',
            '<script>',
            '30min<script>',
            '30min/../login',
            '30 min',
            '30MIN',
            '30_min',
            '',
            str_repeat('a', 65),
            "30min\n",
            'login/../30min',
        ];

        foreach ($rejected as $label) {
            $this->assertFalse($this->labels->is_valid($label), $label);
            $this->assertNull($this->labels->find_service([['id' => 1, 'name' => '30min']], $label), $label);
        }
    }

    public function testServiceNameBecomesItsLabel(): void
    {
        $this->assertSame('30min', $this->labels->slugify('30min'));
        $this->assertSame('30-min', $this->labels->slugify('30 Min'));
        $this->assertSame('intro-call', $this->labels->slugify('Intro Call'));
    }

    public function testReservedControllerNamesAreNotUsedAsLabels(): void
    {
        $this->assertTrue($this->labels->is_reserved('login'));
        $this->assertTrue($this->labels->is_reserved('booking'));
        $this->assertTrue($this->labels->is_reserved('api'));

        $assigned = $this->labels->assign_labels([['id' => 7, 'name' => 'Login']]);

        $this->assertSame('login-7', $assigned[7]);
        $this->assertNull($this->labels->find_service([['id' => 7, 'name' => 'Login']], 'login'));
    }

    public function testFindServiceReturnsTheMatchingPublicService(): void
    {
        $services = [
            ['id' => 1, 'name' => '30min'],
            ['id' => 2, 'name' => '60min'],
        ];

        $match = $this->labels->find_service($services, '60min');

        $this->assertNotNull($match);
        $this->assertSame(2, $match['id']);
    }
}
