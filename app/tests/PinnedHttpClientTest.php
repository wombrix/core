<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use WomBrix\PinnedHttpClient;

final class PinnedHttpClientTest extends TestCase
{
    public function testPinnedTransportEnforcesTlsRedirectsSizeAndTimeout(): void
    {
        $dir = sys_get_temp_dir().'/wombrix-tls-'.bin2hex(random_bytes(8));
        mkdir($dir, 0700);
        $certificate = $dir.'/cert.pem';
        $key = $dir.'/key.pem';
        $server = null;
        $output = null;
        try {
            $command = [
                'openssl', 'req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-days', '1',
                '-subj', '/CN=api.example', '-addext', 'subjectAltName=DNS:api.example',
                '-keyout', $key, '-out', $certificate,
            ];
            $generator = proc_open($command, [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
            self::assertSame(0, proc_close($generator));
            $server = proc_open(
                ['python3', __DIR__.'/fixtures/table_server.py', $certificate, $key],
                [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']],
                $pipes
            );
            $output = $pipes[1];
            stream_set_timeout($output, 5);
            $port = (int) fgets($output);
            self::assertGreaterThan(0, $port);

            $client = new PinnedHttpClient($certificate);
            $base = 'https://api.example:'.$port;
            self::assertSame('[{"Name":"Inbox"}]', $client($base.'/table', '127.0.0.1'));
            self::assertNull($client($base.'/redirect', '127.0.0.1'));
            self::assertNull($client($base.'/oversized', '127.0.0.1'));
            self::assertNull($client($base.'/slow', '127.0.0.1'));
            self::assertNull($client('https://wrong.example:'.$port.'/table', '127.0.0.1'));
            self::assertNull((new PinnedHttpClient())($base.'/table', '127.0.0.1'));
        } finally {
            if (is_resource($server)) {
                fclose($output);
                proc_terminate($server);
                proc_close($server);
            }
            foreach (glob($dir.'/*') as $file) {
                unlink($file);
            }
            rmdir($dir);
        }
    }
}
