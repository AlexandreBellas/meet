<?php

namespace Tests\Unit\Language;

use Tests\TestCase;

class PublicPageTitleTest extends TestCase
{
    public function testEveryLanguageDefinesThePublicMeetingTitle(): void
    {
        $files = glob(APPPATH . 'language/*/translations_lang.php');

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $lang = [];
            include $file;

            $this->assertArrayHasKey('page_title_meet_person', $lang, $file);
            $this->assertSame(1, substr_count($lang['page_title_meet_person'], '%s'), $file);
            $this->assertStringContainsString(
                'Alexandre Batistella',
                sprintf($lang['page_title_meet_person'], 'Alexandre Batistella'),
                $file,
            );
        }
    }

    public function testEnglishPublicMeetingTitleStaysMeetAlexandreBatistella(): void
    {
        $lang = [];
        include APPPATH . 'language/english/translations_lang.php';

        $this->assertSame('Meet %s', $lang['page_title_meet_person']);
        $this->assertSame('Meet Alexandre Batistella', sprintf($lang['page_title_meet_person'], 'Alexandre Batistella'));
        $this->assertSame('I\'d love to chat. Grab a time that suits you.', $lang['booking_preview_description']);
    }

    public function testPreviewDescriptionIsTranslatedInEveryLanguage(): void
    {
        $lang = [];
        include APPPATH . 'language/english/translations_lang.php';
        $english = $lang['booking_preview_description'];

        $files = glob(APPPATH . 'language/*/translations_lang.php');
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $language = basename(dirname($file));
            $lang = [];
            include $file;

            $this->assertArrayHasKey('booking_preview_description', $lang, $file);
            $this->assertNotSame('', trim((string) $lang['booking_preview_description']), $file);

            if ($language === 'english') {
                continue;
            }

            $this->assertNotSame($english, $lang['booking_preview_description'], $language);
        }
    }
}
