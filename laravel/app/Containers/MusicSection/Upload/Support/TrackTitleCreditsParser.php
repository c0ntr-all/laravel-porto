<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Upload\Support;

/**
 * Pulls collaboration/production credits out of a track title.
 *
 * Only a bracket group at the end of the title is considered, then the one before it.
 * A fragment is a credit when it starts with a known lead-in, or when it contains Remix / Rmx.
 * Artistic parentheticals stay in the title: (Acoustic), (Live), (It Happened One Night).
 * Feat/ft names are kept as credit text only — they are not turned into featured artists.
 */
final class TrackTitleCreditsParser
{
    /**
     * Lead-in of a credit fragment (no delimiters). Keep this list tight so song subtitles survive.
     */
    public const LEAD_IN = '(?:feat(?:uring)?|ft|prod(?:uced)?(?:\s+by)?|prod\.?\s*by|mixed\s+by|remixed\s+by|remix\s+by|vs\.?|versus|scratch(?:es)?\s+by|vocals?\s+by|additional\s+vocals?|rap(?:ped)?\s+by|guest(?:ing)?(?:\s+vocals?)?|courtesy\s+of|explicit|clean(?:\s+version)?)';

    public const INNER_PATTERN = '/^'.self::LEAD_IN.'\b.*$/iu';

    public const REMIX_PATTERN = '/\b(?:remix|rmx)\b/iu';

    public function __construct(
        private readonly TrailingBracketReader $trailingBrackets = new TrailingBracketReader(),
    ) {
    }

    /**
     * @return array{name: string, credits: string|null, featured_artists: list<string>}
     */
    public function parse(string $title): array
    {
        $name = trim($title);
        $credits = [];

        while (($trailing = $this->trailingBrackets->match($name)) !== null) {
            $inner = $trailing['inner'];
            if ($inner === '' || !$this->isCredit($inner)) {
                break;
            }

            array_unshift($credits, $inner);
            $name = $trailing['rest'];
        }

        $cleaned = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        if ($cleaned === '') {
            $cleaned = trim($title);
            $credits = [];
        }

        $credits = array_values(array_unique($credits));
        $joined = $credits === [] ? null : implode(' / ', $credits);

        return [
            'name' => $cleaned,
            'credits' => $joined,
            // Feat names in title brackets stay as credit text; linking is left to post-processing.
            'featured_artists' => [],
        ];
    }

    public function isCredit(string $inner): bool
    {
        $inner = trim($inner);

        return preg_match(self::INNER_PATTERN, $inner) === 1
            || preg_match(self::REMIX_PATTERN, $inner) === 1;
    }
}
