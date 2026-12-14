# Changelog

## Unreleased

### Added
- Descripción opcional de links (`ai-chat.link_describer`, contrato `DescribesChatLinks`, DTO `ChatLinkDescription`). La app dice qué es cada link de la respuesta; una cita numérica `[1](url)` se muestra como chip «1 · asunto» con tooltip y abre en otra pestaña, así la conversación no se pierde. Sin la clase configurada, nada cambia.
- Soporte para Content-Security-Policy estricta. El JS del dictado ya no es un `<script>` inline: se sirve como archivo externo (`GET /ai-chat/assets/voice.js?id=<hash>`, ruta `ai-chat.voice-script`, sin middleware ni sesión) y la vista lo carga con `@assets` de Livewire, una vez por página y en el `<head>`. Funciona con `script-src 'self'` sin nonce y sin publicar vistas, también al navegar con `wire:navigate`.
- `@aiChatStyles` y el `<script src>` del dictado llevan `nonce` cuando la app usa `Vite::useCspNonce()`.
- Compactación opcional del historial reenviado al proveedor (`AI_CHAT_HISTORY`, default apagado). No reescribe `steps`. Oculta el preámbulo previo a una tool al streamear y al recargar.
- Catálogo opcional de tools MCP de la propia app (`AI_CHAT_MCP`, default apagado). Solo tools `#[IsReadOnly]`, in-process. `laravel/mcp` queda en `suggest` / `require-dev`.
- Dictado por voz opcional y apagado por defecto (`voice.enabled`). Drivers `browser` (Web Speech), `laravel-ai` (`Transcription`) y `xai` (`POST /v1/stt`). La API key no sale al navegador. Sin cambios si no se enciende.

### Fixed
- `SpeechToTextManager::driver()` tipa el argumento. En Laravel 13 `prefer-lowest` la cobertura de tipos se quedaba bajo 100 %.
- El POST de xAI arma el multipart con `attach()`. En Laravel 12 `prefer-lowest`, PHPStan no aceptaba esa lista como cuerpo de `post()`.
- `composer serve` vuelve a copiar `workbench/.env` al arrancar. Si no, Testbench seguía con el `.env` viejo del skeleton y el driver se quedaba en `browser`.

### Changed
- Quien usa el chat ya no puede ocultar el micrófono. Si la voz está encendida, el botón se muestra. Apagarlo en una pantalla sigue siendo `@livewire('ai-chat-widget', ['voice' => false])`.
- El botón del micrófono no muestra «Grabando…» ni «Transcribiendo…» y no cambia de tamaño. El estado se ve por el color y una animación; el texto queda solo para lectores de pantalla.
- El micrófono en reposo usa el mismo fondo que enviar (`--pc-ai-primary`) con icono claro. En oscuro ya no queda gris sobre negro. Grabando sigue en rojo.

### Changed
- Requiere `laravel/ai` ^1.0. Los logs de tokens leen `inputTokens` y `outputTokens`. El historial del widget solo muestra turnos `completed`.
- Las respuestas en Markdown muestran links, listas, código, citas e imágenes. Los links http(s) abren en una pestaña nueva.

### Added
- Tools `ListMarkdownDocuments` y `ReadMarkdownDocument` para que el LLM lea Markdown de directorios configurados.
- `ai-chat:install` genera el agente, el factory y el gate de acceso en la app.
- Guía `docs/INTEGRATION.md`, guideline y skill de Laravel Boost para agentes que integran el paquete.

### Fixed
- Con `AI_CHAT_PERSIST=false`, abrir el chat ya no consulta `ai_chat_sessions`.
- El hook de Filament incluye `@aiChatStyles`.
- El HTML crudo del welcome y de las respuestas se escapa al renderizar Markdown.
- `ai-chat.agent`, `ai-chat.access` y `ai-chat.driver` tienen que implementar su contrato.

### Changed
- Namespace PHP: `PazCiudadana\AiChat` → `Cbstian\AiChat`.

### Changed
- Identidad pública: `cbstian/laravel-ai-chat-widget`.
- README, MIT (© Sebastian Aguilera) y VERSIONING.md (SemVer).

### Added
- Suite Pest con gateway fake de laravel/ai (`FakeChatAgent::fake`).
- Tests de acceso, driver, widget Livewire, config e install.
- Skeleton oficial Laravel como `cbstian/laravel-ai-chat-widget`.
- Widget Livewire flotante (FAB, expand/collapse, streaming, welcome MD).
- Contratos ResolvesChatAgent / ResolvesChatAccess / ChatDriver.
- AgentChatDriver sobre laravel/ai.
- Migraciones opcionales de sesiones y logs verbosos.
- CSS `.pc-ai-chat` y comando `ai-chat:install`.
- README + docs/BITACORA.md.
