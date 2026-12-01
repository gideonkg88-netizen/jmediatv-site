<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Services\Jammo;
use App\Support\Catalog;
use Illuminate\Http\Request;

class BrowseController extends Controller
{
    public function __construct(private Jammo $jammo) {}

    public function home()
    {
        $account = $this->account();
        $titles = $this->jammo->get('/titles', ['limit' => 100])['items'] ?? [];
        try {
            $continue = $this->jammo->get('/me/continue-watching', ['limit' => 12]);
        } catch (ApiException) {
            $continue = [];
        }
        return view('browse.home', Catalog::homeSections($titles, $continue) + ['account' => $account]);
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $kind = in_array($request->query('kind'), ['film', 'series'], true) ? $request->query('kind') : null;
        $page = $this->jammo->get('/titles', ['q' => $q, 'kind' => $kind, 'limit' => 60]);
        return view('browse.search', [
            'q' => $q, 'kind' => $kind, 'titles' => $page['items'] ?? [], 'total' => $page['total'] ?? 0,
        ]);
    }

    public function title(string $slug)
    {
        $title = $this->jammo->get('/me/titles/' . rawurlencode($slug));
        $account = $this->account();
        $videos = $title['videos'] ?? [];
        $next = Catalog::nextUp($videos);
        $seasons = Catalog::seasons($videos);
        $season = request('season');
        if ($season === null || !in_array((string) $season, array_map('strval', array_keys($seasons)), true)) {
            $season = null;
            foreach ($seasons as $s => $eps) {
                if ($next && in_array($next, $eps, true)) {
                    $season = $s;
                }
            }
            $season ??= array_key_first($seasons);
        }
        return view('browse.title', [
            'title' => $title, 'next' => $next, 'seasons' => $seasons, 'season' => $season,
            'planActive' => $account['plan_active'] ?? true,
            'credits' => Catalog::credits($title['production'] ?? []),
        ]);
    }

    /** "Play" on the hero: what's next for this viewer, or the details page if they can't play. */
    public function playNext(string $slug)
    {
        $title = $this->jammo->get('/me/titles/' . rawurlencode($slug));
        $next = Catalog::nextUp($title['videos'] ?? []);
        $account = $this->account();
        if ($next && ($account['plan_active'] ?? true)) {
            return redirect()->route('watch', ['video' => $next['id'], 'title' => $title['slug']]);
        }
        return redirect()->route('title', $slug);
    }

    private function account(): ?array
    {
        try {
            $account = $this->jammo->get('/me');
            $this->jammo->remember($account);
            return $account;
        } catch (ApiException) {
            return null;
        }
    }
}
