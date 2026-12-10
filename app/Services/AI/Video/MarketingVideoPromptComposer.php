<?php

namespace App\Services\AI\Video;

final class MarketingVideoPromptComposer
{
    public function compose(
        string $businessName,
        string $creativeBrief,
        int $duration,
        string $aspectRatio,
        string $resolution,
        array $businessContext,
        array $style,
        string $inputMode,
        array $referenceIds,
        bool $generateAudio,
        bool $hasSourceImage,
        string $safetyInstruction,
    ): string {
        $hookEnd = min(2.0, max(1.0, round($duration * 0.2, 1)));
        $brandStart = max($hookEnd + 0.5, $duration - min(2.0, max(1.0, round($duration * 0.2, 1))));
        $productRule = $hasSourceImage
            ? 'The supplied first/reference image is the canonical product appearance. Preserve its exact shape, packaging, materials, colours, labels and proportions; keep that product clearly visible for most of the film.'
            : 'Select the single product or service that best matches the brief from ACTIVE_PRODUCTS_SERVICES. Make it the unmistakable hero throughout; do not replace it with unrelated lifestyle footage or an invented product.';
        $audioRule = $generateAudio
            ? 'Create synchronized commercial audio: realistic scene sound effects plus subtle, original, brand-safe instrumental music with a clean rise into the final brand beat. No copyrighted melody, vocals or overpowering mix.'
            : 'Do not create dialogue or copyrighted music; the delivery pipeline may add a subtle original brand-safe music bed.';

        return implode("\n", [
            "Create one coherent {$duration}-second {$aspectRatio} {$resolution} premium paid-media marketing film for {$businessName}.",
            "SUBMITTED CREATIVE BRIEF: {$creativeBrief}",
            'VERIFIED BUSINESS, PRODUCT AND BRAND DATA: '.json_encode($businessContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            "CAMPAIGN STYLE: {$style['style']}. {$style['style_directive']}",
            "CINEMATOGRAPHY: {$style['cinematography_profile']}. {$style['cinematography_directive']}",
            'MARKETING OBJECTIVE: This must read immediately as a persuasive advertisement, not a generic cinematic montage. Establish one audience need, demonstrate the verified product/service as the solution, communicate one clear benefit without inventing claims, then close with confident brand recall.',
            "MANDATORY TIMELINE — 0.0-{$hookEnd}s HOOK: open on a product-led marketing moment that instantly communicates the customer need or benefit. Show meaningful campaign content in the first frame; no empty establishing shot, random scenery, slow logo-only intro or unrelated people.",
            "MANDATORY TIMELINE — {$hookEnd}-{$brandStart}s PRODUCT STORY: the verified product/service is the primary subject and remains recognizable, unobstructed and materially consistent. Show a believable use, transformation, craftsmanship detail or benefit-led action. {$productRule}",
            "MANDATORY TIMELINE — {$brandStart}-{$duration}s BRAND END FRAME: simplify motion and hold a clean campaign composition for the final 1-2 seconds. Keep generous safe space for the exact business logo and brand promotion overlay applied by the delivery pipeline. End on {$businessName} and use a CTA only when it is explicitly verified in the brief/context.",
            'PRODUCT CONTINUITY IS NON-NEGOTIABLE: no cut may omit, replace, morph, recolour or redesign the hero product. Maintain packaging, label placement, proportions, reflections and contact shadows across every shot.',
            'BRAND CONTINUITY IS NON-NEGOTIABLE: use only verified brand colours and business identity. Do not draw, imitate, spell or hallucinate a logo inside the generated scene; reserve a clean high-contrast safe area for the exact supplied logo overlay.',
            'PACING: use a maximum of three purposeful shots with motivated transitions—hook, product proof, brand close. Every frame must advance the same marketing idea; avoid generic stock staging and decorative filler.',
            'MOTION MODE: '.$inputMode.'. Reference order: '.json_encode($referenceIds, JSON_UNESCAPED_SLASHES).'.',
            'REALISM: natural anatomy and performance, exact product geometry, physically plausible movement, stable lighting, temporal coherence, realistic motion blur, premium material detail, controlled highlights and rich shadow detail.',
            "AUDIO: {$audioRule}",
            'Avoid face or product morphing, duplicate limbs/objects, sliding, teleporting, flicker, background warping, unexpected cuts, unstable camera, warped logos, illegible text, fake prices, fake discounts and unsupported claims.',
            $safetyInstruction,
        ]);
    }
}
