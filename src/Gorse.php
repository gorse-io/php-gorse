<?php

namespace Gorse;

use Gorse\Model\Feedback;
use Gorse\Model\Item;
use Gorse\Model\RowAffected;
use Gorse\Model\Score;
use Gorse\Model\User;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Query;
use GuzzleHttp\RequestOptions;
use stdClass;

final class Gorse
{
    private string $endpoint;
    private string $apiKey;
    private Client $client;

    function __construct(string $endpoint, string $apiKey)
    {
        $this->endpoint = $endpoint;
        $this->apiKey = $apiKey;
        $this->client = new Client(['base_uri' => $this->endpoint, RequestOptions::HTTP_ERRORS => false]);
    }

    /**
     * @throws GorseException
     */
    function insertUser(User $user): RowAffected
    {
        return RowAffected::fromJSON($this->request('POST', '/api/user/', $user));
    }

    /**
     * @throws GorseException
     */
    function getUser(string $user_id): User
    {
        return User::fromJSON($this->request('GET', '/api/user/' . urlencode($user_id), null));
    }

    /**
     * @throws GorseException
     */
    function updateUser(string $user_id, User $user, bool $mergeLabels = false): RowAffected
    {
        return RowAffected::fromJSON($this->request('PATCH', '/api/user/' . rawurlencode($user_id), $user, [
            'mergeLabels' => $mergeLabels ? 'true' : 'false',
        ]));
    }

    /**
     * @throws GorseException
     */
    function deleteUser(string $user_id): RowAffected
    {
        return RowAffected::fromJSON($this->request('DELETE', '/api/user/' . urlencode($user_id), null));
    }

    /**
     * @throws GorseException
     */
    function insertItem(Item $item): RowAffected
    {
        return RowAffected::fromJSON($this->request('POST', '/api/item/', $item));
    }

    /**
     * @throws GorseException
     */
    function getItem(string $item_id): Item
    {
        return Item::fromJSON($this->request('GET', '/api/item/' . urlencode($item_id), null));
    }

    /**
     * @return Item[]
     * @throws GorseException
     */
    function searchItems(string $query, int $n = 10): array
    {
        $items = [];
        $response = $this->request('GET', '/api/items', null, ['q' => $query, 'n' => $n]);
        foreach ($response->Items as $item) {
            $items[] = Item::fromJSON($item);
        }
        return $items;
    }

    /**
     * @throws GorseException
     */
    function deleteItem(string $item_id): RowAffected
    {
        return RowAffected::fromJSON($this->request('DELETE', '/api/item/' . urlencode($item_id), null));
    }

    /**
     * @throws GorseException
     */
    function updateItem(string $item_id, Item $item, bool $mergeLabels = false): RowAffected
    {
        return RowAffected::fromJSON($this->request('PATCH', '/api/item/' . rawurlencode($item_id), $item, [
            'mergeLabels' => $mergeLabels ? 'true' : 'false',
        ]));
    }

    /**
     * @throws GorseException
     */
    function insertFeedback(array $feedback): RowAffected
    {
        return RowAffected::fromJSON($this->request('POST', '/api/feedback/', $feedback));
    }

    /**
     * @throws GorseException
     */
    function listFeedback(string $feedback_type, string $user_id, string $item_id): array
    {
        return $this->request('GET', '/api/feedback/' . urlencode($feedback_type) . '/' . urlencode($user_id) . '/' . urlencode($item_id), null);
    }

    /**
     * @throws GorseException
     */
    function getFeedback(string $user_id, string $item_id): array
    {
        return $this->request('GET', '/api/feedback/' . urlencode($user_id) . '/' . urlencode($item_id), null);
    }
    
    /**
     * @throws GorseException
     */
    function getFeedbackByType(string $feedback_type): array
    {
        return $this->request('GET', '/api/feedback/' . urlencode($feedback_type), null);
    }

    /**
     * @throws GorseException
     */
    function deleteFeedback(string $feedback_type, string $user_id, string $item_id): RowAffected
    {
        return RowAffected::fromJSON($this->request('DELETE', '/api/feedback/' . urlencode($feedback_type) . '/' . urlencode($user_id) . '/' . urlencode($item_id), null));
    }

    /**
     * Get recommendation with scores for a user.
     * Uses X-API-Version: 2 header to return scores.
     * @throws GorseException
     */
    function getRecommend(string $user_id, ?string $write_back_type = null, ?string $write_back_delay = null, int $n = 10, int $offset = 0, array $categories = []): array
    {
        $params = ['n' => $n, 'offset' => $offset];
        if ($write_back_type) $params['write-back-type'] = $write_back_type;
        if ($write_back_delay) $params['write-back-delay'] = $write_back_delay;
        if ($categories) $params['category'] = $categories;
        
        $scores = [];
        $response = $this->requestWithHeaders('GET', '/api/recommend/' . urlencode($user_id) . '?' . Query::build($params), null, [], ['X-API-Version' => '2']);
        foreach ($response as $score) {
            $scores[] = Score::fromJSON($score);
        }
        return $scores;
    }
    
    /**
     * @throws GorseException
     */
    function getSessionRecommend(array $feedback, int $n = 10): array
    {
        $scores = [];
        $response = $this->request('POST', '/api/session/recommend?n=' . $n, $feedback);
        foreach ($response as $score) {
            $scores[] = Score::fromJSON($score);
        }
        return $scores;
    }

    /**
     * @throws GorseException
     */
    function getNeighbors(string $item_id, int $n = 10, int $offset = 0): array
    {
         return $this->getItemNeighbors('neighbors', $item_id, $n, $offset);
    }
    
    /**
     * @throws GorseException
     */
    function getItemNeighbors(string $name, string $item_id, int $n = 10, int $offset = 0): array
    {
        $scores = [];
        $response = $this->request('GET', "/api/item-to-item/" . urlencode($name) . "/" . urlencode($item_id), null, ['n' => $n, 'offset' => $offset]);
        foreach ($response as $score) {
            $scores[] = Score::fromJSON($score);
        }
        return $scores;
    }

    /**
     * @throws GorseException
     */
    function getUserNeighbors(string $name, string $user_id, int $n = 10, int $offset = 0): array
    {
        $scores = [];
        $response = $this->request('GET', "/api/user-to-user/" . urlencode($name) . "/" . urlencode($user_id), null, ['n' => $n, 'offset' => $offset]);
        foreach ($response as $score) {
            $scores[] = Score::fromJSON($score);
        }
        return $scores;
    }

    /**
     * @throws GorseException
     */
    function getNonPersonalized(string $name, ?string $user_id = null,  int $n = 10, int $offset = 0): array
    {
        $params = ['n' => $n, 'offset' => $offset];
        if ($user_id) $params['user-id'] = $user_id;

        $scores = [];
        $response = $this->request('GET', "/api/non-personalized/" . urlencode($name), null, $params);
        foreach ($response as $score) {
            $scores[] = Score::fromJSON($score);
        }
        return $scores;
    }

    /**
     * @throws GorseException
     */
    function getLatest(?string $user_id = null, int $n = 10, int $offset = 0): array
    {
        $params = ['n' => $n, 'offset' => $offset];
        if ($user_id) $params['user-id'] = $user_id;

        $scores = [];
        $response = $this->request('GET', '/api/latest', null, $params);
        foreach ($response as $score) {
            $scores[] = Score::fromJSON($score);
        }
        return $scores;
    }

    /**
     * @throws GorseException
     */
    private function request(string $method, string $uri, $body, array $query = [])
    {
        return $this->requestWithHeaders($method, $uri, $body, $query, []);
    }

    /**
     * @throws GorseException
     */
    private function requestWithHeaders(string $method, string $uri, $body, array $query = [], array $headers = [])
    {
        $options = [RequestOptions::HEADERS => array_merge(['X-API-Key' => $this->apiKey], $headers)];
        if ($body != null) {
            $options[RequestOptions::JSON] = $body;
        }
        if (!empty($query)) {
            $options[RequestOptions::QUERY] = $query;
        }
        try {
            $response = $this->client->request($method, $uri, $options);
        } catch (GuzzleException $exception) {
            throw new GorseException(0, $exception->getMessage(), '', $exception);
        }
        if ($response->getStatusCode() >= 400) {
            throw new GorseException(
                $response->getStatusCode(),
                (string) $response->getBody(),
                $response->getHeaderLine('X-Request-ID')
            );
        }
        return json_decode($response->getBody());
    }
}
