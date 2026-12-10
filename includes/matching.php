
<?php

/**
 * Convert text into searchable keywords.
 */
function matching_tokens($text)
{
    $stopWords = [
        'the', 'and', 'for', 'with', 'from', 'that',
        'this', 'are', 'you', 'your', 'our', 'their',
        'have', 'has', 'will', 'can', 'who', 'what',
        'looking', 'work', 'working', 'want', 'need',
        'help', 'about', 'into', 'through', 'they',
        'them', 'its', 'also', 'more', 'than'
    ];

    $text = strtolower((string) $text);

    $words = preg_split('/[^a-z0-9]+/', $text);

    $tokens = [];

    foreach ($words as $word) {

        if (
            strlen($word) > 2 &&
            !in_array($word, $stopWords, true)
        ) {
            $tokens[] = $word;
        }
    }

    return array_values(array_unique($tokens));
}

/**
 * Calculate how well an offering satisfies a requirement.
 */
function matching_overlap_score($requirement, $offering)
{
    $requiredTokens = matching_tokens($requirement);
    $offeredTokens = matching_tokens($offering);

    if (empty($requiredTokens) || empty($offeredTokens)) {
        return 0;
    }

    $matchedTokens = array_intersect(
        $requiredTokens,
        $offeredTokens
    );

    return (
        count($matchedTokens) / count($requiredTokens)
    ) * 100;
}

/**
 * Calculate industry and niche compatibility.
 */
function matching_industry_score($startupIndustry, $creatorIndustry)
{
    $startupTokens = matching_tokens($startupIndustry);
    $creatorTokens = matching_tokens($creatorIndustry);

    if (empty($startupTokens) || empty($creatorTokens)) {
        return 0;
    }

    $matchedTokens = array_intersect(
        $startupTokens,
        $creatorTokens
    );

    $totalTokens = count(array_unique(array_merge(
        $startupTokens,
        $creatorTokens
    )));

    return ($totalTokens > 0)
        ? (count($matchedTokens) / $totalTokens) * 100
        : 0;
}

/**
 * Calculate location compatibility.
 */
function matching_location_score($startupLocation, $creatorLocation)
{
    $startupLocation = strtolower(trim((string) $startupLocation));
    $creatorLocation = strtolower(trim((string) $creatorLocation));

    if (
        $startupLocation === '' ||
        $creatorLocation === ''
    ) {
        return 0;
    }

    return $startupLocation === $creatorLocation ? 100 : 0;
}

/**
 * Calculate overall startup and creator compatibility.
 *
 * Expected arguments are the two user profile records.
 */
function calculate_match_score($startup, $creator)
{
    $needsMatch = matching_overlap_score(
        $startup['seeking'] ?? '',
        $creator['offerings'] ?? ''
    );

    $offeringsMatch = matching_overlap_score(
        $creator['seeking'] ?? '',
        $startup['offerings'] ?? ''
    );

    $industryMatch = matching_industry_score(
        $startup['industry'] ?? '',
        $creator['industry'] ?? ''
    );

    $locationMatch = matching_location_score(
        $startup['location'] ?? '',
        $creator['location'] ?? ''
    );

    $score = (
        ($needsMatch * 0.40) +
        ($offeringsMatch * 0.40) +
        ($industryMatch * 0.15) +
        ($locationMatch * 0.05)
    );

    $score = round(min(100, max(0, $score)), 2);

    $reasons = [];

    if ($needsMatch > 0) {
        $reasons[] = 'The creator offers services relevant to the startup needs.';
    }

    if ($offeringsMatch > 0) {
        $reasons[] = 'The startup offers something relevant to the creator goals.';
    }

    if ($industryMatch > 0) {
        $reasons[] = 'Their industries or niches have overlapping keywords.';
    }

    if ($locationMatch > 0) {
        $reasons[] = 'Both parties are based in the same location.';
    }

    if (empty($reasons)) {
        $reasons[] = 'Both profiles are available for compatibility review.';
    }

    return [
        'score' => $score,
        'reason' => implode(' ', $reasons),
        'breakdown' => [
            'startup_needs' => round($needsMatch, 2),
            'creator_needs' => round($offeringsMatch, 2),
            'industry' => round($industryMatch, 2),
            'location' => round($locationMatch, 2)
        ]
    ];
}
