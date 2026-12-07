<?php

namespace Tests\Feature;

use App\Services\AdminProductService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HelplineSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'database.connections.admin_erp' => null,
        ]);
        DB::purge('admin_erp');
    }

    public function test_it_fetches_normalizes_and_parses_dynamic_helpline_settings_from_api(): void
    {
        Http::fake([
            '*/api/helpline' => Http::response([
                'success' => true,
                'data' => [
                    'company_name' => 'HotelERP Support',
                    'helpline_number' => '+91 98765-43210',
                    'whatsapp_support' => '9876543210',
                    'support_email' => 'support@hotelerp.test',
                    'monday_friday_timing' => '9:30 AM - 7:00 PM',
                    'saturday_timing' => '10 AM to 5 PM',
                    'sunday_timing' => 'Closed',
                    'helpline_active' => '1',
                ],
            ], 200),
        ]);

        $settings = app(AdminProductService::class)->getHelplineSettings(true);

        $this->assertTrue($settings['is_active']);
        $this->assertSame('HotelERP Support', $settings['company_name']);
        $this->assertSame('+91 98765-43210', $settings['phone']);
        $this->assertSame('tel:+919876543210', $settings['phone_href']);
        $this->assertSame('9876543210', $settings['whatsapp_display']);
        $this->assertSame('919876543210', $settings['whatsapp']);
        $this->assertSame('support@hotelerp.test', $settings['email']);

        $monFri = $settings['schedule']['mon_fri'];
        $this->assertFalse($monFri['is_closed']);
        $this->assertSame('9:30 AM – 7:00 PM', $monFri['time_text']);
        $this->assertSame('9:30 AM – 7 PM', $monFri['short_time']);
        $this->assertSame(570, $monFri['start_minutes']);
        $this->assertSame(1140, $monFri['end_minutes']);
        $this->assertSame('9:30 AM', $monFri['start_text']);
        $this->assertSame('7:00 PM', $monFri['end_text']);

        $sat = $settings['schedule']['saturday'];
        $this->assertFalse($sat['is_closed']);
        $this->assertSame('10:00 AM – 5:00 PM', $sat['time_text']);
        $this->assertSame('10 AM – 5 PM', $sat['short_time']);
        $this->assertSame(600, $sat['start_minutes']);
        $this->assertSame(1020, $sat['end_minutes']);

        $sun = $settings['schedule']['sunday'];
        $this->assertTrue($sun['is_closed']);
        $this->assertSame('Closed', $sun['time_text']);
        $this->assertNull($sun['start_minutes']);
        $this->assertNull($sun['end_minutes']);

        $modalHtml = view('partials.helpline')->render();
        $this->assertStringContainsString('id="helplineSupportModal"', $modalHtml);
        $this->assertStringContainsString('HotelERP Support', $modalHtml);
        $this->assertStringContainsString('tel:+919876543210', $modalHtml);
        $this->assertStringContainsString('https://wa.me/919876543210', $modalHtml);
        $this->assertStringContainsString('support@hotelerp.test', $modalHtml);
        $this->assertStringContainsString('9:30 AM – 7:00 PM', $modalHtml);
    }

    public function test_it_hides_helpline_widgets_when_helpline_active_is_zero(): void
    {
        Http::fake([
            '*/api/helpline' => Http::response([
                'success' => true,
                'data' => [
                    'helpline_number' => '+91 9876543210',
                    'whatsapp_support' => '+91 9876543210',
                    'support_email' => 'support@hotelerp.test',
                    'monday_friday_timing' => '10:00 AM – 6:00 PM',
                    'saturday_timing' => '10:00 AM – 1:00 PM',
                    'sunday_timing' => 'Closed',
                    'helpline_active' => '0',
                ],
            ], 200),
        ]);

        $settings = app(AdminProductService::class)->getHelplineSettings(true);
        $this->assertFalse($settings['is_active']);

        $modalHtml = trim(view('partials.helpline')->render());
        $this->assertSame('', $modalHtml);
    }
}
