<?php

declare(strict_types=1);

use Cbstian\AiChat\Livewire\AiChatWidget;
use Cbstian\AiChat\Models\AiChatTurnLog;
use Cbstian\AiChat\Tests\Fixtures\FakeChatAgent;
use Cbstian\AiChat\Tests\Fixtures\InvoiceLinkDescriber;
use Cbstian\AiChat\Tests\Fixtures\User;
use Livewire\Livewire;

it('renders an empty root for a guest', function () {
    Livewire::test(AiChatWidget::class)
        ->assertOk()
        ->assertDontSee('Asistente IA', false);
});

it('renders the floating widget for an authenticated user', function () {
    $user = User::query()->create([
        'name' => 'Seba',
        'email' => 'widget@example.test',
    ]);

    $this->actingAs($user);

    Livewire::test(AiChatWidget::class)
        ->assertOk()
        ->assertSee('Asistente IA', false);
});

it('sends a message through the widget using the fake gateway', function () {
    FakeChatAgent::fake(['Hola desde el widget.']);

    $user = User::query()->create([
        'name' => 'Seba',
        'email' => 'widget-send@example.test',
    ]);

    $this->actingAs($user);

    // submit() encola ask() vía $this->js(); en tests hay que invocar ask() a mano.
    // Livewire stream() escribe a stdout; lo bufferizamos para no marcar risky.
    ob_start();

    try {
        Livewire::test(AiChatWidget::class)
            ->set('open', true)
            ->set('prompt', 'Hola widget')
            ->call('submit')
            ->assertSet('pendingQuestion', 'Hola widget')
            ->call('ask')
            ->assertSet('error', null)
            ->assertSet('pendingQuestion', '');
    } finally {
        ob_end_clean();
    }

    FakeChatAgent::assertPrompted('Hola widget');
    FakeChatAgent::assertPromptedTimes(1);

    expect(AiChatTurnLog::query()->count())->toBe(1);
    expect(AiChatTurnLog::query()->first()->succeeded)->toBeTrue();
});

it('keeps earlier messages when a remounted widget sends another one', function () {
    FakeChatAgent::fake([
        'Primera respuesta.',
        'Segunda respuesta.',
    ]);

    $user = User::query()->create([
        'name' => 'Seba',
        'email' => 'widget-continue@example.test',
    ]);

    $this->actingAs($user);

    ob_start();

    try {
        Livewire::test(AiChatWidget::class)
            ->set('open', true)
            ->set('prompt', 'Primer mensaje')
            ->call('submit')
            ->call('ask')
            ->assertSee('Primer mensaje')
            ->assertSee('Primera respuesta.');

        Livewire::test(AiChatWidget::class)
            ->set('open', true)
            ->assertSee('Primer mensaje')
            ->assertSee('Primera respuesta.')
            ->set('prompt', 'Segundo mensaje')
            ->call('submit')
            ->call('ask')
            ->assertSee('Primer mensaje')
            ->assertSee('Primera respuesta.')
            ->assertSee('Segundo mensaje')
            ->assertSee('Segunda respuesta.');
    } finally {
        ob_end_clean();
    }
});

it('ships markdown table styles that stay visible inside the panel', function () {
    $css = file_get_contents(dirname(__DIR__, 2).'/resources/css/ai-chat.css');

    expect($css)
        ->toContain('.pc-ai-chat__table')
        ->toContain('overflow-x: auto')
        ->toContain('border-collapse: collapse')
        ->toContain('display: table-cell')
        ->toContain('.pc-ai-chat__md a')
        ->toContain('.pc-ai-chat__md pre')
        ->toContain('.pc-ai-chat__md ul')
        ->toContain('.pc-ai-chat__stream { white-space: pre-wrap; }');
});

it('renders markdown tables inside a scrollable wrapper', function () {
    $user = User::query()->create([
        'name' => 'Seba',
        'email' => 'table@example.test',
    ]);

    $this->actingAs($user);

    Livewire::test(AiChatWidget::class)
        ->set('open', true)
        ->set('messages', [
            ['role' => 'assistant', 'content' => <<<'MD'
| Nombre | Estado |
| --- | --- |
| Ana | Activo |
MD],
        ])
        ->assertSee('<div class="pc-ai-chat__table"><table>', false)
        ->assertSee('Ana')
        ->assertSee('Activo');
});

it('opens external markdown links in a new tab', function () {
    $user = User::query()->create([
        'name' => 'Seba',
        'email' => 'external-link@example.test',
    ]);

    $this->actingAs($user);

    Livewire::test(AiChatWidget::class)
        ->set('open', true)
        ->set('messages', [
            ['role' => 'assistant', 'content' => 'Ver [guía](https://example.com/guia).'],
        ])
        ->assertSee('class="pc-ai-chat__md"', false)
        ->assertSee('href="https://example.com/guia"', false)
        ->assertSee('target="_blank"', false)
        ->assertSee('rel="noopener noreferrer"', false)
        ->assertSee('guía');
});

it('keeps relative markdown links in the same tab', function () {
    $user = User::query()->create([
        'name' => 'Seba',
        'email' => 'relative-link@example.test',
    ]);

    $this->actingAs($user);

    Livewire::test(AiChatWidget::class)
        ->set('open', true)
        ->set('messages', [
            ['role' => 'assistant', 'content' => 'Ver [factura](/facturas/1).'],
        ])
        ->assertSee('href="/facturas/1"', false)
        ->assertDontSee('target="_blank"', false);
});

it('keeps mailto links in the same tab', function () {
    $user = User::query()->create([
        'name' => 'Seba',
        'email' => 'mailto-link@example.test',
    ]);

    $this->actingAs($user);

    Livewire::test(AiChatWidget::class)
        ->set('open', true)
        ->set('messages', [
            ['role' => 'assistant', 'content' => 'Escribe a [soporte](mailto:a@b.test).'],
        ])
        ->assertSee('href="mailto:a@b.test"', false)
        ->assertDontSee('target="_blank"', false);
});

it('shows the live answer as preformatted text', function () {
    $user = User::query()->create([
        'name' => 'Seba',
        'email' => 'stream@example.test',
    ]);

    $this->actingAs($user);

    Livewire::test(AiChatWidget::class)
        ->set('open', true)
        ->set('pendingQuestion', 'Hola')
        ->set('streamingAnswer', "Primera línea\n\nSegunda línea")
        ->assertSee('pc-ai-chat__stream', false)
        ->assertSee('Primera línea');
});

it('escapes raw html tables in assistant messages', function () {
    $user = User::query()->create([
        'name' => 'Seba',
        'email' => 'raw-table@example.test',
    ]);

    $this->actingAs($user);

    Livewire::test(AiChatWidget::class)
        ->set('open', true)
        ->set('messages', [
            ['role' => 'assistant', 'content' => '<table><tr><td>secreto</td></tr></table>'],
        ])
        ->assertDontSee('<table>', false)
        ->assertSee('<table><tr><td>secreto</td></tr></table>');
});

it('escapes raw html in assistant messages', function () {
    $user = User::query()->create([
        'name' => 'Seba',
        'email' => 'xss@example.test',
    ]);

    $this->actingAs($user);

    Livewire::test(AiChatWidget::class)
        ->set('open', true)
        ->set('messages', [
            ['role' => 'assistant', 'content' => '<script>alert(1)</script>'],
        ])
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('<script>alert(1)</script>');
});

it('shows described citations as readable chips that open in a new tab', function () {
    config(['ai-chat.link_describer' => InvoiceLinkDescriber::class]);
    $user = User::query()->create([
        'name' => 'Seba',
        'email' => 'cite-chip@example.test',
    ]);

    $this->actingAs($user);

    Livewire::test(AiChatWidget::class)
        ->set('open', true)
        ->set('messages', [
            ['role' => 'assistant', 'content' => 'Pagada [1](/facturas/7) y ver [la otra](/facturas/8) o [guía](/guia).'],
        ])
        ->assertSee('class="pc-ai-chat__cite"', false)
        ->assertSee('<span class="pc-ai-chat__cite-number">1</span>', false)
        ->assertSee('Factura 7 de &lt;Andes&gt;', false)
        ->assertSee('title="Cobranzas · 10-03-2024 12:00"', false)
        ->assertSee('target="_blank" rel="noopener noreferrer" class="pc-ai-chat__cite"', false)
        ->assertSee('la otra')
        ->assertSee('<a href="/guia">', false);
});

it('leaves links untouched without a link describer', function () {
    config(['ai-chat.link_describer' => null]);
    $user = User::query()->create([
        'name' => 'Seba',
        'email' => 'cite-plain@example.test',
    ]);

    $this->actingAs($user);

    Livewire::test(AiChatWidget::class)
        ->set('open', true)
        ->set('messages', [
            ['role' => 'assistant', 'content' => 'Pagada [1](/facturas/7).'],
        ])
        ->assertDontSee('pc-ai-chat__cite', false)
        ->assertDontSee('target="_blank"', false);
});
