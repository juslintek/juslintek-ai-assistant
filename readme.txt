=== Juslintek AI Assistant ===
Contributors: juslintek
Tags: ai, openai, mcp, content generation, assistant
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 2.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bring-your-own-model AI assistant: OpenAI-compatible routing, encrypted API keys, MCP server and Abilities API integration.

== Description ==

Juslintek AI Assistant lets site administrators connect their own OpenAI-compatible AI endpoint (hosted APIs or self-hosted servers such as Ollama, LM Studio, or vLLM), store provider API keys encrypted at rest, and expose WordPress tools over an authenticated MCP REST server and the WordPress Abilities API.

**Features:**

* Bring-your-own-model (BYOM) OpenAI-compatible endpoint routing with local fallback support
* Encrypted API key storage (`KeyVault` using AES-256-CBC and site `AUTH_KEY`)
* Authenticated MCP server REST endpoints (`/wp-json/juslintek-ai/v1/mcp/*`)
* Content generation REST endpoint (`/wp-json/juslintek-ai/v1/generate`) for block editor integrations
* WordPress Abilities API category and abilities (`juslintek-ai/*`)
* WP-CLI commands (`wp juslintek-ai status`, `ask`, `configure`, `generate-post`, `providers`, `key`, `mcp-info`)

== Installation ==

1. Upload the `juslintek-ai-assistant` folder to `/wp-content/plugins/`, or upload the plugin ZIP through **Plugins -> Add New**.
2. Activate **Juslintek AI Assistant** from the **Plugins** screen in WordPress.
3. Configure your endpoint, model, and API key under **Settings -> Juslintek AI Assistant**.

== Frequently Asked Questions ==

= Does this plugin make external HTTP requests? =

Only when you explicitly configure a remote AI provider endpoint or API key and invoke content generation, WP-CLI, MCP tools, or the `juslintek-ai/analyze-seo` ability. The plugin does not phone home or send telemetry.

= Does this plugin require a paid subscription or managed account? =

No. You supply your own OpenAI-compatible API endpoint/key or point to a local self-hosted model server.

= Where do I get support? =

Open an issue on the plugin's GitHub repository: https://github.com/juslintek/juslintek-ai-assistant.

== Third-Party Services ==

This plugin acts as a user-configured Bring-Your-Own-Model (BYOM) client and sends prompts or content context to an external OpenAI-compatible AI provider only when you explicitly configure an endpoint or API key and invoke generation features. When an administrator invokes the `juslintek-ai/analyze-seo` ability, the plugin also fetches the explicitly requested target URL via `wp_safe_remote_get()`.

= Supported user-configured OpenAI-compatible providers =

* OpenAI (`https://api.openai.com/v1`): [Terms of Use](https://openai.com/policies/terms-of-use) | [Privacy Policy](https://openai.com/policies/privacy-policy)
* Groq (`https://api.groq.com/openai/v1`): [Terms of Use](https://groq.com/terms-of-use/) | [Privacy Policy](https://groq.com/privacy-policy/)
* Cerebras (`https://api.cerebras.ai/v1`): [Terms of Service](https://cerebras.ai/terms-of-service) | [Privacy Policy](https://cerebras.ai/privacy-policy)
* Together AI (`https://api.together.xyz/v1`): [Terms of Service](https://www.together.ai/terms-of-service) | [Privacy Policy](https://www.together.ai/privacy)
* OpenRouter (`https://openrouter.ai/api/v1`): [Terms of Service](https://openrouter.ai/terms) | [Privacy Policy](https://openrouter.ai/privacy)
* Custom or self-hosted OpenAI-compatible endpoints (Ollama, LM Studio, vLLM): governed by your own infrastructure policy.

No data is transmitted to any external provider unless you configure an endpoint or key and trigger an AI action. The plugin does not phone home or transmit analytics.

== Changelog ==

= 2.0.0 =
* Initial public release as Juslintek AI Assistant.

== Upgrade Notice ==

= 2.0.0 =
Initial public release as Juslintek AI Assistant.
