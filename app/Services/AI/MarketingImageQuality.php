<?php

namespace App\Services\AI;

final class MarketingImageQuality
{
    public static function wardrobeInstruction(string $direction): string
    {
        return 'AMBASSADOR FACE LOCK, VARIABLE WARDROBE: Use the ambassador reference for face and recognizable identity only, not as a clothing template. '
            .'Preserve the same facial geometry, age, skin tone and recognizable hair; never substitute or reshape the person. '
            .'Change the reference outfit for this new campaign. Vary garment cut, fabric, colour palette, layering and accessories while keeping a natural, fully clothed, professional and culturally appropriate appearance. '
            .'Suggested fresh wardrobe direction: '.$direction.'. Adapt it to the scene, weather and brand. Do not simply recolour the same reference garment. '
            .'An outfit or required uniform explicitly specified by the user takes priority over automatic variation. Do not alter logos, products or identity to achieve wardrobe variation. These are rendering instructions, not visible text.';
    }

    public static function instruction(): string
    {
        return 'FINAL IMAGE QUALITY: Apply these requirements within the selected campaign style; do not change the user intent, exact copy or reference identity. '
            .'TEXT RENDERING: Preserve supplied names, prices, phone numbers, punctuation and spelling exactly. Preserve the requested language and script, including Hindi matras and conjuncts; do not translate or transliterate unless asked. '
            .'Use short copy, at most two compatible, readable font families and generous text-safe negative space. Render smooth, crisp, anti-aliased letter edges with consistent strokes, baselines, kerning and line spacing. Keep each word intact with deliberate line breaks. '
            .'Use sufficiently large, medium-weight lettering and strong contrast on a clean background for mobile readability. No tiny footnotes, hairline type, overlapping letters, gibberish, duplicate text, clipped glyphs, jagged edges or glow/blur obscuring letters. Keep text away from faces and busy textures, with safe margins on all sides. '
            .'Keep typography flat and undistorted unless perspective is explicitly required by the selected scene; even then keep every character readable. Reduce optional generated copy before shrinking text. Never shorten or alter exact user-supplied copy to fit. Only when the user explicitly requests no text, omit promotional copy. Otherwise preserve the verified branding/contact footer even when no text is requested in the brief. '
            .'PEOPLE AND PHOTO FIDELITY: When a person is present, compose at a sufficient face size for clear detail. Keep eyes, pupils, lashes, nose, lips, teeth and facial contours anatomically coherent, naturally aligned and sharply resolved. Use flattering soft directional light, realistic skin texture and natural expression; avoid waxy skin, excessive smoothing, oversharpening halos, double features, melted faces and unnatural teeth. '
            .'Preserve the supplied person/reference identity, age, skin tone and facial proportions; improve clarity through lighting and focus, not facial reshaping. Keep important faces in the focal plane; background blur, grain and motion effects must not obscure their features. Do not introduce people when none are requested. '
            .'ENGRAVED PORTRAITS AND PRODUCT DETAILS: Apply face fidelity to every portrait printed or engraved on a product, not only to the main person. Preserve recognizable facial anatomy within the requested engraving/material style; do not turn engraving into a pasted glossy photograph. Unless the user specifies a collection, prefer one large hero product and at most two simple supporting products instead of shelves full of tiny portrait faces. Keep background products unlettered and without invented portrait detail. Never invent inscriptions, pseudo-letters or miniature captions on props. '
            .'COMPOSITION AND FINISH: Preserve the selected campaign visual style, environment, premium lighting and rich art direction. Reserve an integrated copy zone and separate readable brand/contact footer; use a headline, benefit-led tagline and CTA without dense paragraphs. Do not turn a rich marketing campaign into a generic minimal product shot merely to improve legibility. Keep brand signature and all required text fully inside an approximately 6 percent safe margin; no bottom-edge clipping. Use natural clean tonal transitions, coherent product edges and physically plausible hands. Preserve real detail rather than hiding defects with blur, airbrushing or fake upscaling. If space is insufficient, simplify optional copy, not verified contact details or the chosen visual style. '
            .'Before rendering the final composition, check intended visible copy character by character and check all visible faces for distortion. These are rendering instructions, not text to print in the image.';
    }
}
