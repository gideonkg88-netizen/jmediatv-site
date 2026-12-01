<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Services\Jammo;
use App\Support\Device;
use Illuminate\Http\Request;

/**
 * The player page and the three calls its script makes: start a session, heartbeat, stop.
 * The stream itself loads straight from the API (HLS, signed with the playback token).
 */
class PlayerController extends Controller
{
    public function __construct(private Jammo $jammo) {}

    public function show(Request $request, int $video)
    {
        $slug = (string) $request->query('title', '');
        $title = null;
        $current = null;
        $nextVideo = null;
        if ($slug !== '') {
            try {
                $title = $this->jammo->get('/me/titles/' . rawurlencode($slug));
                $videos = $title['videos'] ?? [];
                foreach ($videos as $i => $v) {
                    if ($v['id'] === $video) {
                        $current = $v;
                        $nextVideo = ($title['kind'] ?? '') === 'series' ? ($videos[$i + 1] ?? null) : null;
                    }
                }
            } catch (ApiException) {
                $title = null;
            }
        }
        return view('player.show', [
            'videoId' => $video, 'title' => $title, 'video' => $current, 'nextVideo' => $nextVideo,
        ]);
    }

    public function start(Request $request)
    {
        $data = $request->validate(['video_id' => 'required|integer', 'takeover' => 'boolean']);
        try {
            $s = $this->jammo->post('/playback/sessions', [
                'video_id' => $data['video_id'],
                'device_id' => Device::id(),
                'device_label' => Device::label(),
                'takeover' => (bool) ($data['takeover'] ?? false),
            ]);
        } catch (ApiException $e) {
            return response()->json([
                'code' => $e->errorCode, 'message' => $e->getMessage(),
                'max_streams' => $e->body['max_streams'] ?? null,
                'open_streams' => $e->body['open_streams'] ?? [],
            ], $e->status ?: 503);
        }
        return response()->json([
            'session_id' => $s['session_id'],
            'playback_token' => $s['playback_token'],
            'resume_position_s' => $s['resume_position_s'] ?? 0,
            'heartbeat_interval_s' => $s['heartbeat_interval_s'] ?? 15,
            'hls_url' => Jammo::publicStreamUrl($s['hls_url'] ?? null),
        ]);
    }

    public function heartbeat(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'position_s' => 'required|numeric|min:0', 'playing' => 'boolean']);
        try {
            $r = $this->jammo->playback('/playback/heartbeat', $data['token'], [
                'position_s' => (float) $data['position_s'], 'playing' => (bool) ($data['playing'] ?? true),
            ]);
        } catch (ApiException) {
            return response()->json(['code' => 'unreachable'], 503);
        }
        return response()->json($r->json() ?? [], $r->status());
    }

    /** Also sent with navigator.sendBeacon when the tab closes, so it reads a form body. */
    public function stop(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'position_s' => 'nullable|numeric|min:0']);
        try {
            if (isset($data['position_s'])) {
                $this->jammo->playback('/playback/heartbeat', $data['token'], ['position_s' => (float) $data['position_s'], 'playing' => false]);
            }
            $this->jammo->playback('/playback/stop', $data['token']);
        } catch (ApiException) {
            // The session goes stale on its own after 90 s.
        }
        return response()->noContent();
    }
}
