<?php

declare(strict_types=1);

use App\Extensions\Chatbot\System\Security\ChatbotFramePolicy;

it('builds an exact frame-ancestors allowlist from chatbot trusted domains', function () {
    expect(ChatbotFramePolicy::fromTrustedDomains([
        'HTTPS://CCARESERVICES.CO.UK/contact',
        'www.pleoreachoutcic.co.uk',
        '',
    ]))->toBe(
        "frame-ancestors 'self' https://ccareservices.co.uk https://www.pleoreachoutcic.co.uk"
    );
});

it('preserves the existing unrestricted setting when no trusted domains are configured', function () {
    expect(ChatbotFramePolicy::fromTrustedDomains(null))->toBeNull()
        ->and(ChatbotFramePolicy::fromTrustedDomains([]))->toBeNull()
        ->and(ChatbotFramePolicy::fromTrustedDomains(''))->toBeNull()
        ->and(ChatbotFramePolicy::fromTrustedDomains('[]'))->toBeNull();
});

it('fails closed when trusted domains are configured but none are valid', function () {
    expect(ChatbotFramePolicy::fromTrustedDomains([
        '*.example.com',
        'not a valid hostname',
    ]))->toBe("frame-ancestors 'self'");
});

it('keeps commerce credentials out of the public chatbot resource while retaining server-side commerce access', function () {
    $resource = file_get_contents(app_path('Extensions/Chatbot/System/Http/Resources/Api/ChatbotResource.php'));
    $ecommerceApi = file_get_contents(app_path('Extensions/ChatbotEcommerce/System/Http/Controllers/Api/ChatbotEcommerceApiController.php'));
    $ecommerceTools = file_get_contents(app_path('Extensions/ChatbotEcommerce/System/Services/EcommerceToolService.php'));
    $embedScript = file_get_contents(app_path('Extensions/Chatbot/resources/assets/js/external-chatbot.js'));

    expect($resource)->not->toContain("'shopify_access_token'")
        ->and($resource)->not->toContain("'woocommerce_consumer_key'")
        ->and($resource)->not->toContain("'woocommerce_consumer_secret'")
        ->and($ecommerceApi)->toContain('$chatbot->shopify_access_token')
        ->and($ecommerceApi)->toContain('$chatbot->woocommerce_consumer_key')
        ->and($ecommerceApi)->toContain('$chatbot->woocommerce_consumer_secret')
        ->and($ecommerceTools)->toContain('$chatbot->shopify_access_token')
        ->and($ecommerceTools)->toContain('$chatbot->woocommerce_consumer_key')
        ->and($ecommerceTools)->toContain('$chatbot->woocommerce_consumer_secret')
        ->and($embedScript)->not->toContain('shopify_access_token')
        ->and($embedScript)->not->toContain('woocommerce_consumer_key')
        ->and($embedScript)->not->toContain('woocommerce_consumer_secret');
});
