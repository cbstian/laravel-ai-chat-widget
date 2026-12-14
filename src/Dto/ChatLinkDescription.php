<?php

declare(strict_types=1);

namespace Cbstian\AiChat\Dto;

/**
 * Cómo mostrar un link de una respuesta. Si el texto del link es solo un número de cita
 * (`[1](url)` o `[[1]](url)`), el widget lo muestra como «1 · label». El title va como tooltip.
 */
final readonly class ChatLinkDescription
{
    public function __construct(
        public string $label,
        public ?string $title = null,
        public bool $newTab = true,
    ) {}
}
