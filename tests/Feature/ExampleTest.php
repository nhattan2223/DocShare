<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_home_page_renders_status_for_the_message_dialog(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null]);
        (require database_path('migrations/2026_01_01_000001_create_docshare_tables.php'))->up();

        $this->withSession(['status' => 'Đã lưu.'])->get('/')
            ->assertOk()
            ->assertSee('id="message-dialog"', false)
            ->assertSee('<div data-page-message>Đã lưu.</div>', false);
    }
}
