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

    public function testExplicitLabelIsIndependentFromTheDisplayTitle(): void
    {
        $services = [
            ['id' => 1, 'name' => 'Meeting with Alexandre', 'slug' => '30min'],
        ];

        $match = $this->labels->find_service($services, '30min');

        $this->assertNotNull($match);
        $this->assertSame('Meeting with Alexandre', $match['name']);
        $this->assertNull($this->labels->find_service($services, 'meeting-with-alexandre'));
    }

    public function testEmptyLabelFallsBackToTheSlugifiedName(): void
    {
        $services = [
            ['id' => 1, 'name' => '30 Min', 'slug' => ''],
        ];

        $match = $this->labels->find_service($services, '30-min');

        $this->assertNotNull($match);
        $this->assertSame(1, $match['id']);
    }

    public function testAdminRejectsInvalidReservedAndDuplicateLabels(): void
    {
        $services = [
            ['id' => 1, 'name' => 'Meeting with Alexandre', 'slug' => '30min'],
            ['id' => 2, 'name' => '60min', 'slug' => ''],
        ];

        $this->assertSame('invalid', $this->labels->admin_label_error('30 Min', $services));
        $this->assertSame('reserved', $this->labels->admin_label_error('login', $services));
        $this->assertSame('duplicate', $this->labels->admin_label_error('30min', $services));
        $this->assertSame('duplicate', $this->labels->admin_label_error('60min', $services));
        $this->assertNull($this->labels->admin_label_error('30min', $services, 1));
        $this->assertNull($this->labels->admin_label_error('', $services));
    }
}
