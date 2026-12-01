<?php

namespace App\Support;

/** The same choices the apps make about what to show and play. */
class Catalog
{
    /**
     * Home: up to five featured titles for the hero, then rows. The API lists newest first,
     * so "Top 10" is by recency, as in the apps.
     */
    public static function homeSections(array $titles, array $continue): array
    {
        $withBackdrop = array_values(array_filter($titles, fn ($t) => !empty($t['backdrop']) || !empty($t['mobile_backdrop'])));
        $withPoster = array_values(array_filter($titles, fn ($t) => !empty($t['poster'])));
        $featured = array_slice($withBackdrop ?: ($withPoster ?: $titles), 0, 5);

        $rows = [];
        if ($continue) {
            $rows[] = ['type' => 'continue', 'heading' => 'Continue watching', 'items' => $continue];
        }
        if (count($titles) >= 3) {
            $rows[] = ['type' => 'top', 'heading' => 'Top 10 newest titles', 'items' => array_slice($titles, 0, 10)];
        }
        $series = array_values(array_filter($titles, fn ($t) => ($t['kind'] ?? '') === 'series'));
        if ($series) {
            $rows[] = ['type' => 'posters', 'heading' => 'Series to binge', 'items' => $series];
        }
        $films = array_values(array_filter($titles, fn ($t) => ($t['kind'] ?? '') !== 'series'));
        if (count($films) >= 2 && count($films) < count($titles)) {
            $rows[] = ['type' => 'posters', 'heading' => 'Films', 'items' => $films];
        }
        $genres = [];
        foreach ($titles as $t) {
            foreach ($t['genres'] ?? [] as $g) {
                $genres[$g] = ($genres[$g] ?? 0) + 1;
            }
        }
        arsort($genres);
        foreach (array_slice(array_keys($genres), 0, 8) as $genre) {
            $rows[] = ['type' => 'posters', 'heading' => ucfirst($genre),
                'items' => array_values(array_filter($titles, fn ($t) => in_array($genre, $t['genres'] ?? [], true)))];
        }
        return ['featured' => $featured, 'rows' => $rows];
    }

    /** What the big button plays: the episode in progress, else the next unwatched one. */
    public static function nextUp(array $videos): ?array
    {
        foreach ($videos as $v) {
            if (empty($v['completed']) && ($v['resume_position_s'] ?? 0) > 0) {
                return $v;
            }
        }
        foreach ($videos as $v) {
            if (empty($v['completed'])) {
                return $v;
            }
        }
        return $videos[0] ?? null;
    }

    /** Episodes grouped by season, in order; null is "Extras". */
    public static function seasons(array $videos): array
    {
        $seasons = [];
        foreach ($videos as $v) {
            $seasons[$v['season'] ?? 'extras'][] = $v;
        }
        return $seasons;
    }

    public static function credits(array $p): array
    {
        $list = fn ($k, $one, $many) => !empty($p[$k]) ? [count($p[$k]) === 1 ? $one : $many, implode(', ', $p[$k])] : null;
        return array_values(array_filter([
            $list('directors', 'Director', 'Directors'),
            $list('writers', 'Writer', 'Writers'),
            $list('producers', 'Producer', 'Producers'),
            $list('companies', 'Production', 'Production'),
            !empty($p['country']) ? ['Country', $p['country']] : null,
            !empty($p['language']) ? ['Language', $p['language']] : null,
        ]));
    }
}
