<?php

namespace App\Support;

/** Access tokens for LiveKit Cloud (HS256 JWT, no extra package needed). */
class LiveKit
{
    public static function configured(): bool
    {
        return setting('livekit_url') && setting('livekit_key') && setting('livekit_secret');
    }

    public static function token(string $identity, string $name, string $room, bool $canPublish): string
    {
        $now = time();
        $payload = [
            'iss' => (string) setting('livekit_key'),
            'sub' => $identity,
            'name' => $name,
            'nbf' => $now - 10,
            'exp' => $now + 6 * 3600,
            'video' => [
                'room' => $room,
                'roomJoin' => true,
                'canPublish' => $canPublish,
                'canSubscribe' => true,
                'canPublishData' => true,
            ],
        ];
        $b64 = fn (string $d) => rtrim(strtr(base64_encode($d), '+/', '-_'), '=');
        $head = $b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body = $b64(json_encode($payload, JSON_UNESCAPED_SLASHES));

        return "$head.$body.".$b64(hash_hmac('sha256', "$head.$body", (string) setting('livekit_secret'), true));
    }

    /** STUN + optional TURN servers for the free peer-to-peer mode */
    public static function iceServers(): array
    {
        $servers = [['urls' => ['stun:stun.l.google.com:19302', 'stun:stun1.l.google.com:19302']]];
        if (setting('turn_url')) {
            $servers[] = ['urls' => setting('turn_url'), 'username' => (string) setting('turn_username'), 'credential' => (string) setting('turn_credential')];
        }

        return $servers;
    }
}
