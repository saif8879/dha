<?php

namespace App\Services\AI;

use App\AI\AiProviderManager;
use App\AI\Data\ChatRequest;
use App\Models\AiModel;
use App\Models\BusinessAiSetting;
use App\Models\BusinessTrainingAnswer;
use App\Models\BusinessTrainingSession;
use App\Models\TrainingQuestion;
use App\Models\User;
use RuntimeException;

class TrainingAnswerAssessmentService
{
    public function __construct(private readonly AiProviderManager $providers) {}

    public function assess(BusinessTrainingSession $session, TrainingQuestion $question, User $user, string $answer): array
    {
        $answer = trim($answer);
        $requestedLanguage = TrainingLanguagePreference::detect($answer);
        if ($requestedLanguage) {
            return ['relevant' => false, 'conversation_only' => true, 'requested_language' => $requestedLanguage,
                'normalized_answer' => '', 'feedback' => match ($requestedLanguage) {
                    'Hindi' => 'ठीक है, हम हिंदी में आगे बढ़ेंगे। आपका पिछला उत्तर सुरक्षित है।', 'Hinglish' => 'Theek hai, ab Hinglish mein continue karenge. Aapke answers safe hain.', default => 'Sure, we will continue in English. Your answers are preserved.'
                },
                'retry_question' => '', 'language_style' => $requestedLanguage === 'Hindi' ? 'hindi_devanagari' : ($requestedLanguage === 'Hinglish' ? 'hinglish_latin' : 'english'), 'input_tokens' => 0, 'output_tokens' => 0];
        }
        $language = $this->language($answer);
        if (preg_match('/^(ok(?:ay)?|yes|ji|haan|theek hai)[\s.!]*$|\b(?:wait|ruko|bhej raha|bhej raha hu|send .*later|sending .*details)\b|(?:रुको|भेज रहा|इंतजार)/iu', $answer)) {
            $feedback = match ($language) {
                'hindi_devanagari' => 'ठीक है, आप जानकारी भेज दीजिए। मैं इंतज़ार कर रहा हूँ।',
                'hinglish_latin' => 'Theek hai, aap details bhej dijiye. Main wait kar raha hoon.',
                default => 'Of course, send the details when you are ready. I will wait.',
            };

            return ['relevant' => false, 'conversation_only' => true, 'normalized_answer' => '', 'feedback' => $feedback, 'retry_question' => '', 'language_style' => $language, 'input_tokens' => 0, 'output_tokens' => 0];
        }
        if ($this->isObviousNonAnswer($answer)) {
            return $this->rejected($question, $language);
        }

        $history = BusinessTrainingAnswer::query()->with('question')
            ->where('training_session_id', $session->id)->orderBy('id')->get()
            ->map(fn ($item) => "Q: {$item->question->question}\nA: {$item->answer_text}")->implode("\n\n");
        $model = $this->model($session);
        $business = $session->business()->with('category')->firstOrFail();
        $branch = $session->branch;
        $system = 'You validate answers in a guided business-training interview. Decide whether the user message contains a factual answer relevant to the CURRENT QUESTION. Acknowledgements, promises to answer later, requests to wait, language preferences, greetings, complaints, meta-instructions, and unrelated text are NOT answers. A partial but useful factual answer is valid. Preserve facts exactly; never invent or expand them. Detect the user writing style as english, hindi_devanagari, or hinglish_latin. Return JSON only: {"relevant":true|false,"normalized_answer":"...","feedback":"...","retry_question":"...","language_style":"english|hindi_devanagari|hinglish_latin"}. feedback and retry_question must use the detected writing style. If irrelevant, politely explain what information is needed and re-ask the same question; if relevant, feedback may be empty.';
        $messages = [['role' => 'user', 'content' => "BUSINESS: {$business->name}\nCATEGORY: ".($business->category?->name ?: 'Not set')."\nDESCRIPTION: ".($business->description ?: 'Not set')."\nSCOPE: ".($branch ? "Branch {$branch->name}" : 'Whole business')."\n\nPREVIOUS ACCEPTED Q&A:\n".($history ?: 'None')."\n\nCURRENT QUESTION:\n{$question->question}\nHELP:\n{$question->help_text}\n\nCANDIDATE ANSWER:\n{$answer}"]];

        try {
            if (! $this->providers->configured($model->provider->code)) {
                throw new RuntimeException('Training AI provider is not configured.');
            }
            $result = $this->providers->driver($model->provider->code)->chat(new ChatRequest($model->code, $system, $messages, 0.1, AdaptiveTrainingQuestionService::MAX_REPLY_TOKENS));
            $parsed = $this->parse($result->text);
            $parsed['language_style'] = $parsed['language_style'] ?: $language;
            $parsed['input_tokens'] = $result->inputTokens;
            $parsed['output_tokens'] = $result->outputTokens;

            return $parsed;
        } catch (\Throwable $error) {
            report($error);

            return ['relevant' => true, 'normalized_answer' => $answer, 'feedback' => '', 'retry_question' => $question->question, 'language_style' => $language, 'input_tokens' => 0, 'output_tokens' => 0, 'provider_fallback' => true];
        }
    }

    private function model(BusinessTrainingSession $session): AiModel
    {
        $modelId = $session->selected_model_id ?: BusinessAiSetting::query()
            ->where('business_id', $session->business_id)
            ->where(fn ($query) => $query->where('branch_id', $session->branch_id)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')->value('chat_model_id');

        return AiModel::with('provider')->where('model_type', 'chat')
            ->when($modelId, fn ($query) => $query->whereKey($modelId))
            ->when(! $modelId, fn ($query) => $query->whereHas('provider', fn ($provider) => $provider->where('code', 'gemini')))
            ->where('is_active', true)->first()
            ?: AiModel::with('provider')->where('model_type', 'chat')->where('is_active', true)->firstOrFail();
    }

    private function parse(string $text): array
    {
        $clean = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($text)));
        $data = json_decode($clean, true);
        if (! is_array($data) || ! array_key_exists('relevant', $data)) {
            throw new RuntimeException('AI answer assessment returned invalid JSON.');
        }

        return [
            'relevant' => filter_var($data['relevant'], FILTER_VALIDATE_BOOL),
            'normalized_answer' => trim((string) ($data['normalized_answer'] ?? '')),
            'feedback' => trim((string) ($data['feedback'] ?? '')),
            'retry_question' => trim((string) ($data['retry_question'] ?? '')),
            'language_style' => in_array($data['language_style'] ?? null, ['english', 'hindi_devanagari', 'hinglish_latin'], true) ? $data['language_style'] : null,
        ];
    }

    private function isObviousNonAnswer(string $answer): bool
    {
        $normalized = mb_strtolower(preg_replace('/\s+/u', ' ', trim($answer)));
        if (mb_strlen($normalized) < 3 || TrainingService::isGreeting($normalized)) {
            return true;
        }

        if (preg_match('/\\b(?:main|mai)\\s+(?:abhi\\s+)?bhej\\s+raha\\s+(?:hu|hoon)\\b/iu', $normalized)) {
            return true;
        }

        return (bool) preg_match('/^(ok(?:ay)?|haan|ha|yes|ji|theek hai|thik hai|ruko|wait|ruk jao|mai bhej raha hu|main bhej raha hoon|baad me|later)[\s.!]*$/iu', $normalized)
            || (bool) preg_match('/\b(ruko|wait|baad me|later|pehle .* bhej|pahale .* bhej|conversation .* hinglish|hinglish me|language .* change)\b/iu', $normalized);
    }

    private function language(string $text): string
    {
        if (preg_match('/\p{Devanagari}/u', $text)) {
            return 'hindi_devanagari';
        }

        return preg_match('/\b(kya|hai|hain|mera|meri|main|mai|hum|aap|ka|ki|ke|nahi|chahiye|karo|hoga|wala|mein|me|se|ruko|bhej)\b/i', $text)
            ? 'hinglish_latin' : 'english';
    }

    private function rejected(TrainingQuestion $question, string $language): array
    {
        $retry = $question->question;
        $feedback = match ($language) {
            'hindi_devanagari' => 'यह इस प्रश्न का वास्तविक उत्तर नहीं है, इसलिए इसे सेव नहीं किया गया। कृपया अपने व्यवसाय की सही जानकारी दें।',
            'hinglish_latin' => 'Ye is question ka actual answer nahi hai, isliye save nahi hua. Please apne business ki sahi details dein.',
            default => 'That does not answer this question, so it was not saved. Please provide the relevant business details.',
        };

        return ['relevant' => false, 'normalized_answer' => '', 'feedback' => $feedback, 'retry_question' => $retry, 'language_style' => $language, 'input_tokens' => 0, 'output_tokens' => 0];
    }
}
