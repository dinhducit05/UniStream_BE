<?php

namespace Tests\Unit;

use App\Services\YoutubeLiveService;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use ReflectionProperty;
use Tests\TestCase;

class YoutubeLiveServiceTest extends TestCase
{
    public function test_created_broadcast_can_be_embedded_and_starts_when_obs_connects(): void
    {
        $requests = [];
        $handler = HandlerStack::create(new MockHandler([
            new Response(200, [], json_encode(['id' => 'broadcast-id'])),
            new Response(200, [], json_encode([
                'id' => 'stream-id',
                'cdn' => ['ingestionInfo' => [
                    'ingestionAddress' => 'rtmp://example.test/live',
                    'streamName' => 'test-stream-key',
                ]],
            ])),
            new Response(200, [], json_encode(['id' => 'broadcast-id'])),
        ]));
        $handler->push(Middleware::history($requests));

        $service = new YoutubeLiveService();
        $client = (new ReflectionProperty($service, 'client'))->getValue($service);
        $client->setHttpClient(new Client(['handler' => $handler]));

        $result = $service->createLiveStream('Test live', [
            'access_token' => 'test-token',
            'created' => time(),
            'expires_in' => 3600,
        ]);

        $this->assertCount(3, $requests);
        $broadcastRequest = $requests[0]['request'];
        parse_str($broadcastRequest->getUri()->getQuery(), $query);
        $this->assertContains('contentDetails', explode(',', $query['part']));
        $body = json_decode((string) $broadcastRequest->getBody(), true);
        $this->assertTrue($body['contentDetails']['enableEmbed']);
        $this->assertTrue($body['contentDetails']['enableAutoStart']);

        $binding = $requests[2]['request'];
        parse_str($binding->getUri()->getQuery(), $bindingQuery);
        $this->assertSame('broadcast-id', $bindingQuery['id']);
        $this->assertSame('stream-id', $bindingQuery['streamId']);
        $this->assertSame('https://www.youtube.com/embed/broadcast-id', $result['embed_url']);
        $this->assertSame('https://www.youtube.com/watch?v=broadcast-id', $result['watch_url']);
    }
}
