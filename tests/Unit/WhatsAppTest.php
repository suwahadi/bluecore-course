<?php

use App\Support\WhatsApp;

it('shows a WhatsApp number in local form grouped by four digits', function () {
    expect(WhatsApp::display('6281818182878'))->toBe('0818-1818-2878')
        ->and(WhatsApp::display('628123456789'))->toBe('0812-3456-789')
        ->and(WhatsApp::display('62812345678901'))->toBe('0812-3456-78901')
        ->and(WhatsApp::display('62812345'))->toBe('0812-345');
});
