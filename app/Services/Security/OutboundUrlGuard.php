<?php

namespace App\Services\Security;

use Closure;

/**
 * Validates URLs before the server fetches them (SSRF protection).
 *
 * Rules: https only, no credentials, default port, host must be one of the
 * allowed base domains (or a subdomain of one), and every address the host
 * resolves to must be a public unicast IP.
 */
class OutboundUrlGuard
{
    /**
     * Extra ranges blocked on top of PHP's FILTER_FLAG_NO_PRIV_RANGE/NO_RES_RANGE.
     */
    private const BLOCKED_CIDRS = [
        '0.0.0.0/8',
        '10.0.0.0/8',
        '100.64.0.0/10',
        '127.0.0.0/8',
        '169.254.0.0/16',
        '172.16.0.0/12',
        '192.0.0.0/24',
        '192.168.0.0/16',
        '198.18.0.0/15',
        '224.0.0.0/4',
        '240.0.0.0/4',
        '::/128',
        '::1/128',
        '::ffff:0:0/96',
        '64:ff9b::/96',
        'fc00::/7',
        'fe80::/10',
        'ff00::/8',
    ];

    /** @var Closure(string): array<int, string> */
    private Closure $resolver;

    /**
     * @param  (callable(string): array<int, string>)|null  $resolver  host => list of IPs (injectable for tests)
     */
    public function __construct(?callable $resolver = null)
    {
        $this->resolver = $resolver !== null
            ? Closure::fromCallable($resolver)
            : Closure::fromCallable([self::class, 'resolveHost']);
    }

    /**
     * @param  array<int, string>  $allowedDomains  base domains, subdomains are allowed too
     * @return array{url: string, host: string, ip: string}
     *
     * @throws UnsafeUrlException
     */
    public function check(string $url, array $allowedDomains): array
    {
        $parts = parse_url(trim($url));

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            throw new UnsafeUrlException('URL không hợp lệ.');
        }

        if (strtolower($parts['scheme']) !== 'https') {
            throw new UnsafeUrlException('Chỉ chấp nhận URL https.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new UnsafeUrlException('URL không được chứa thông tin đăng nhập.');
        }

        if (isset($parts['port']) && (int) $parts['port'] !== 443) {
            throw new UnsafeUrlException('Cổng không được phép.');
        }

        $host = rtrim(strtolower($parts['host']), '.');

        if (filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false) {
            throw new UnsafeUrlException('Không chấp nhận địa chỉ IP trực tiếp.');
        }

        if (! $this->hostAllowed($host, $allowedDomains)) {
            throw new UnsafeUrlException('Tên miền không nằm trong danh sách cho phép.');
        }

        $ips = ($this->resolver)($host);

        if ($ips === []) {
            throw new UnsafeUrlException('Không phân giải được tên miền.');
        }

        foreach ($ips as $ip) {
            if (! self::isPublicIp($ip)) {
                throw new UnsafeUrlException('Tên miền trỏ tới địa chỉ nội bộ.');
            }
        }

        $ipv4 = array_values(array_filter($ips, fn ($ip) => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)));

        return ['url' => trim($url), 'host' => $host, 'ip' => $ipv4[0] ?? $ips[0]];
    }

    /**
     * @param  array<int, string>  $allowedDomains
     */
    public function hostAllowed(string $host, array $allowedDomains): bool
    {
        foreach ($allowedDomains as $domain) {
            $domain = strtolower($domain);
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    public static function isPublicIp(string $ip): bool
    {
        $ip = trim($ip, '[]');

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        foreach (self::BLOCKED_CIDRS as $cidr) {
            if (self::inCidr($ip, $cidr)) {
                return false;
            }
        }

        return true;
    }

    private static function inCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = explode('/', $cidr);
        $ipBin = @inet_pton($ip);
        $subnetBin = @inet_pton($subnet);

        if ($ipBin === false || $subnetBin === false || strlen($ipBin) !== strlen($subnetBin)) {
            return false;
        }

        $bits = (int) $bits;
        $bytes = intdiv($bits, 8);
        $rem = $bits % 8;

        if (strncmp($ipBin, $subnetBin, $bytes) !== 0) {
            return false;
        }

        if ($rem === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $rem)) & 0xFF;

        return (ord($ipBin[$bytes]) & $mask) === (ord($subnetBin[$bytes]) & $mask);
    }

    /**
     * @return array<int, string>
     */
    private static function resolveHost(string $host): array
    {
        $ips = gethostbynamel($host) ?: [];

        $aaaa = @dns_get_record($host, DNS_AAAA) ?: [];
        foreach ($aaaa as $record) {
            if (! empty($record['ipv6'])) {
                $ips[] = $record['ipv6'];
            }
        }

        return array_values(array_unique($ips));
    }
}
