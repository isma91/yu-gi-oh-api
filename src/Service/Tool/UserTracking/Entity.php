<?php

namespace App\Service\Tool\UserTracking;

use App\Entity\User as UserEntity;
use App\Entity\UserTracking as UserTrackingEntity;
use App\Service\Maxmind as MaxmindService;
use JsonException;
use Symfony\Component\Uid\Uuid;

class Entity
{
    private const IP_KEYS = ["REMOTE_ADDR", "HTTP_X_FORWARDED_FOR", "HTTP_REMOTE_IP"];
    private const INFO_KEYS = [
        ...self::IP_KEYS,
        "HTTP_USER_AGENT",
        "HTTP_ACCEPT_LANGUAGE",
        "HTTP_ACCEPT_ENCODING",
        "HTTP_REFERER",
        "HTTP_X_FORWARDED_PROTO",
    ];

    private MaxmindService $maxmindService;

    public function __construct(MaxmindService $maxmindService)
    {
        $this->maxmindService = $maxmindService;
    }

    /**
     * Same device and network gives the same fingerprint, computed without any geoip lookup
     * @throws JsonException
     */
    public function getFingerprint(): string
    {
        $info = $this->_getServerInfo();
        return hash("sha256", json_encode([
            "ip" => $info["ip"],
            "HTTP_USER_AGENT" => $info["HTTP_USER_AGENT"],
            "HTTP_ACCEPT_LANGUAGE" => $info["HTTP_ACCEPT_LANGUAGE"],
            "HTTP_ACCEPT_ENCODING" => $info["HTTP_ACCEPT_ENCODING"],
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * Geoip lookups are done here only, when the fingerprint of the session changed
     */
    public function createEntity(UserEntity $user, Uuid $sessionUuid, string $fingerprint): UserTrackingEntity
    {
        $info = $this->_getServerInfo();
        foreach (self::IP_KEYS as $key) {
            if ($info[$key] === "") {
                continue;
            }
            foreach ($this->maxmindService->findAll($info[$key]) as $type => $value) {
                $info[$key . "_GEOIP"][$type] = $value;
            }
        }
        return (new UserTrackingEntity())
            ->setUser($user)
            ->setSessionUuid($sessionUuid)
            ->setInfo($info)
            ->setRoute($_SERVER["REQUEST_URI"] ?? NULL)
            ->setFingerprint($fingerprint);
    }

    private function _getServerInfo(): array
    {
        $ips = array_unique(array_filter(array_map(fn(string $key) => $_SERVER[$key] ?? "", self::IP_KEYS)));
        $info = ["ip" => implode("-", $ips)];
        foreach (self::INFO_KEYS as $key) {
            $info[$key] = empty($_SERVER[$key]) === FALSE ? $_SERVER[$key] : "";
        }
        return $info;
    }
}
