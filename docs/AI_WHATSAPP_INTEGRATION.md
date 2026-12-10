# AI Training and WhatsApp Integration

## Providers

The application uses one internal contract with adapters for OpenAI Responses API, Google Gemini `generateContent`, and Ollama `/api/chat`. Provider credentials are read only from environment variables. Business AI settings select the chat and embedding model per tenant/branch.

## Training lifecycle

1. Start a tenant training session.
2. Save validated answers against active weighted questions.
3. Completion is calculated from required-question completion and category weights.
4. Publishing requires 100% completion and configured AI models.
5. Published answers become an approved knowledge source and document.
6. Content is normalized and split into overlapping tenant-scoped chunks.
7. WhatsApp generation retrieves matching approved chunks and records their IDs in the generation audit.

This is retrieval-augmented generation (RAG), not model fine-tuning. It avoids mixing one business's data into another model and allows an answer to be corrected or unpublished.

## Automatic WhatsApp replies

Evolution `messages.upsert` webhooks are authenticated with `X-Evolution-Webhook-Secret`, deduplicated by provider event ID, and persisted before reply generation. Automatic sending requires:

- conversation `ai_enabled = true`;
- conversation `handling_mode = ai`;
- business `auto_reply_enabled = true`;
- generated confidence at or above `confidence_threshold`.

Below-threshold replies are not sent. When `fallback_to_human` is enabled the conversation switches to human mode.

## Required environment variables

```dotenv
OPENAI_API_KEY=
GEMINI_API_KEY=
OLLAMA_BASE_URL=http://127.0.0.1:11434
EVOLUTION_BASE_URL=
EVOLUTION_API_KEY=
EVOLUTION_WEBHOOK_SECRET=
```

Do not expose Ollama or Evolution directly to the public internet. Put them on a private network or behind TLS, IP filtering, rate limiting, and a reverse proxy. Use separate databases/Redis credentials and rotate API keys.

## Evolution API decision

Evolution can be integrated through the included adapter. Prefer its official WhatsApp Cloud API connection for production business messaging. Its Baileys/WhatsApp Web mode is unofficial and has account/policy/availability risk. The repository's license adds usage-notification and frontend attribution conditions on top of Apache 2.0, so legal review and administrator-visible attribution are required before commercial deployment.