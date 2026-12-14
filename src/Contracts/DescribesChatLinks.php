<?php

declare(strict_types=1);

namespace Cbstian\AiChat\Contracts;

use Cbstian\AiChat\Dto\ChatLinkDescription;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Opcional. La app describe los links de las respuestas (por ejemplo, el asunto de un registro citado)
 * para que el widget muestre algo más legible que el texto del link. Config: `ai-chat.link_describer`.
 */
interface DescribesChatLinks
{
    /**
     * @param  list<string>  $hrefs  Links únicos de la respuesta, tal como vienen en el Markdown.
     * @param  array<string, mixed>  $context  Contexto del widget (`@livewire('ai-chat-widget', ['context' => …])`).
     * @return array<string, ChatLinkDescription> Por href. Los que no se describan quedan como están.
     */
    public function describe(array $hrefs, Authenticatable $user, array $context): array;
}
