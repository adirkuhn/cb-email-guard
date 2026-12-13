<?php

namespace CbEmailGuard\Domain;

/**
 * Suggests a well-known domain for a mistyped one ("gamil.com" → "gmail.com").
 * A domain is only corrected when it is not known itself and is one or two
 * edits (Damerau–Levenshtein) away from a known domain, or uses another
 * ending of a provider that has a single domain ("gmail.nl" → "gmail.com").
 */
final class TypoSuggester
{
    public const COMMON = [
        'gmail.com', 'hotmail.com', 'outlook.com', 'live.nl', 'yahoo.com.br', 'icloud.com', 'yahoo.com', 'hotmail.nl',
        'live.com', 'msn.com', 'kpnmail.nl', 'ziggo.nl', 'googlemail.com', 'hotmail.co.uk', 'hotmail.be', 'hotmail.fr',
        'hotmail.de', 'hotmail.es', 'hotmail.it', 'hotmail.com.br', 'outlook.com.br', 'outlook.be', 'outlook.de', 'live.be',
        'live.co.uk', 'yahoo.nl', 'yahoo.co.uk', 'ymail.com', 'me.com', 'mac.com', 'kpnplanet.nl', 'planet.nl', 'home.nl',
        'chello.nl', 'xs4all.nl', 'hetnet.nl', 'casema.nl', 'upcmail.nl', 'telfort.nl', 'tele2.nl', 'online.nl', 'quicknet.nl',
        'zeelandnet.nl', 'solcon.nl', 'caiway.nl', 'proton.me', 'protonmail.com', 'gmx.com', 'gmx.net', 'gmx.de', 'web.de',
        'aol.com', 'uol.com.br', 'bol.com.br', 'terra.com.br', 'ig.com.br', 'globo.com', 'globomail.com', 'r7.com',
        'skynet.be', 'telenet.be', 'mail.com', 'email.com', 'protonmail.ch', 'pm.me',
        // Country domains of providers with many, so one is never "corrected" into another.
        'outlook.fr', 'outlook.es', 'outlook.it', 'outlook.pt', 'outlook.ie', 'outlook.at', 'outlook.dk', 'outlook.cz',
        'outlook.sk', 'outlook.hu', 'outlook.jp', 'outlook.in', 'outlook.cl', 'outlook.com.ar', 'outlook.com.au',
        'outlook.co.il', 'outlook.com.tr', 'outlook.com.gr', 'outlook.sa', 'outlook.ph', 'outlook.sg', 'outlook.kr',
        'hotmail.ch', 'hotmail.se', 'hotmail.no', 'hotmail.dk', 'hotmail.fi', 'hotmail.gr', 'hotmail.co.jp',
        'hotmail.com.ar', 'hotmail.com.tr', 'hotmail.co.za', 'live.fr', 'live.de', 'live.it', 'live.se', 'live.no', 'live.dk',
        'live.ie', 'live.at', 'live.ca', 'live.cl', 'live.jp', 'live.com.au', 'live.com.mx', 'live.com.pt', 'live.com.ar',
        'yahoo.fr', 'yahoo.de', 'yahoo.es', 'yahoo.it', 'yahoo.ca', 'yahoo.ie', 'yahoo.se', 'yahoo.gr', 'yahoo.com.ar',
        'yahoo.com.mx', 'yahoo.com.au', 'yahoo.co.in', 'yahoo.co.jp', 'gmx.at', 'gmx.ch', 'gmx.fr', 'gmx.es', 'gmx.co.uk',
    ];

    /** @var string[] */
    private readonly array $known;
    /** @var array<string,string> name before the first dot => the provider's only domain */
    private readonly array $single;

    /** @param string[] $extra */
    public function __construct(array $extra = [])
    {
        $this->known = array_values(array_unique(array_merge(self::COMMON, array_map('strtolower', $extra))));
        $byName = [];
        foreach ($this->known as $domain) {
            $byName[strstr($domain, '.', true) ?: $domain][] = $domain;
        }
        $single = [];
        foreach ($byName as $name => $domains) {
            if (count($domains) === 1 && strlen($name) >= 5) {
                $single[$name] = $domains[0];
            }
        }
        $this->single = $single;
    }

    public function suggest(string $domain): ?string
    {
        $domain = strtolower($domain);
        if (in_array($domain, $this->known, true)) {
            return null;
        }
        // "yahoo.br" → "yahoo.com.br": the ".com" before a country ending was left out.
        $dot = strrpos($domain, '.');
        if ($dot !== false) {
            $withCom = substr($domain, 0, $dot) . '.com' . substr($domain, $dot);
            if (in_array($withCom, $this->known, true)) {
                return $withCom;
            }
        }
        $limit = strlen($domain) <= 9 ? 1 : 2;
        $best = null;
        $bestDistance = PHP_INT_MAX;
        foreach ($this->known as $candidate) {
            $distance = self::distance($domain, $candidate);
            if ($distance <= $limit && $distance < $bestDistance) {
                [$best, $bestDistance] = [$candidate, $distance];
            }
        }
        if ($best !== null) {
            return $best;
        }
        $name = strstr($domain, '.', true);

        return $name !== false ? ($this->single[$name] ?? null) : null;
    }

    /** Optimal string alignment distance: insert, delete, replace, swap neighbours. */
    private static function distance(string $a, string $b): int
    {
        $la = strlen($a);
        $lb = strlen($b);
        if (abs($la - $lb) > 2) {
            return 3;
        }
        $d = [];
        for ($i = 0; $i <= $la; $i++) {
            $d[$i][0] = $i;
        }
        for ($j = 0; $j <= $lb; $j++) {
            $d[0][$j] = $j;
        }
        for ($i = 1; $i <= $la; $i++) {
            for ($j = 1; $j <= $lb; $j++) {
                $cost = $a[$i - 1] === $b[$j - 1] ? 0 : 1;
                $d[$i][$j] = min($d[$i - 1][$j] + 1, $d[$i][$j - 1] + 1, $d[$i - 1][$j - 1] + $cost);
                if ($i > 1 && $j > 1 && $a[$i - 1] === $b[$j - 2] && $a[$i - 2] === $b[$j - 1]) {
                    $d[$i][$j] = min($d[$i][$j], $d[$i - 2][$j - 2] + 1);
                }
            }
        }
        return $d[$la][$lb];
    }
}
