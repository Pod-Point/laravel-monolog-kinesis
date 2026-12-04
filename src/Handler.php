<?php

namespace PodPoint\MonologKinesis;

use Exception;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Logger;
use PodPoint\MonologKinesis\Contracts\Client;

class Handler extends AbstractProcessingHandler
{
    /** @var Kinesis */
    private $client;

    /**
     * Kinesis stream name.
     *
     * @var string
     */
    private $stream;

    public function __construct(
        Client $kinesisClient,
        string $stream,
        $level = Logger::DEBUG,
        bool $bubble = true
    ) {
        $this->client = $kinesisClient;
        $this->stream = $stream;

        parent::__construct($level, $bubble);
    }

    /**
     * Writes the record down to the log of the implementing handler.
     *
     * Untyped so it works with Monolog 2 (array) and Monolog 3 (LogRecord, which can be read like an array).
     *
     * @param  array|\Monolog\LogRecord  $record
     * @return void
     */
    protected function write($record): void
    {
        $content = $record['formatted'];
        $content['StreamName'] = $this->stream;

        try {
            $this->client->putRecord($content);
        } catch (Exception $e) {
            // Fire and forget
        }
    }

    /**
     * Handles a set of records at once.
     *
     * @param  array  $records
     * @return void
     */
    public function handleBatch(array $records): void
    {
        $kinesisParameters = $this->getFormatter()->formatBatch($records);
        $kinesisParameters['StreamName'] = $this->stream;

        try {
            $this->client->putRecords($kinesisParameters);
        } catch (Exception $e) {
            // Fire and forget
        }
    }

    /**
     * Return the configured Client used to write records.
     *
     * @return Kinesis
     */
    public function getClient(): Kinesis
    {
        return $this->client;
    }
}
